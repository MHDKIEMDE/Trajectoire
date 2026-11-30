<?php

namespace App\Services;

use App\Enums\ModeResultat;
use App\Models\Candidat;
use App\Models\Question;
use App\Models\Resultat;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

/**
 * Réception des résultats obtenus hors ligne (S2-3).
 *
 * - Idempotent : (candidat, client_uuid) unique ; un renvoi renvoie « deja_present » (le premier envoi fait foi).
 * - Validation PAR ÉLÉMENT : un élément invalide est rejeté seul, les autres sont enregistrés.
 * - Le score déclaré par le téléphone est conservé (c'est ce que le candidat a vu) ; si les
 *   réponses sont fournies, le serveur recalcule « score_serveur » avec les corrigés actuels.
 */
class ResultatService
{
    public const TAILLE_LOT_MAX = 50;

    public const CREE = 'cree';

    public const DEJA_PRESENT = 'deja_present';

    public const INVALIDE = 'invalide';

    /** Tolérance sur le pourcentage envoyé (arrondis côté téléphone). */
    private const TOLERANCE_POURCENTAGE = 0.01;

    public function __construct(private readonly CorrectionService $correction) {}

    /**
     * @param  list<array<string, mixed>>  $elements
     * @return list<array{index: int, client_uuid: string|null, statut: string, id?: int, score_serveur?: int|null, erreurs?: array<string, list<string>>}>
     */
    public function enregistrerLot(Candidat $candidat, array $elements): array
    {
        $statuts = [];

        foreach ($elements as $index => $element) {
            $statuts[] = ['index' => $index, ...$this->enregistrer($candidat, $element)];
        }

        return $statuts;
    }

    /**
     * @param  array<string, mixed>  $element
     * @return array{client_uuid: string|null, statut: string, id?: int, score_serveur?: int|null, erreurs?: array<string, list<string>>}
     */
    public function enregistrer(Candidat $candidat, array $element): array
    {
        $uuid = isset($element['client_uuid']) && is_string($element['client_uuid'])
            ? strtolower($element['client_uuid'])
            : null;

        $validateur = Validator::make($element, self::regles());
        $validateur->after(function ($v) use ($element): void {
            if ($v->errors()->isNotEmpty()) {
                return;
            }
            $attendu = round(((int) $element['score']) * 100 / ((int) $element['total']), 2);
            if (isset($element['pourcentage']) && abs((float) $element['pourcentage'] - $attendu) > self::TOLERANCE_POURCENTAGE) {
                $v->errors()->add('pourcentage', "Pourcentage incohérent : {$attendu} attendu pour {$element['score']}/{$element['total']}.");
            }
            if (isset($element['reponses']) && is_array($element['reponses']) && $element['reponses'] !== [] && count($element['reponses']) !== (int) $element['total']) {
                $v->errors()->add('reponses', 'Le nombre de réponses doit être égal au total.');
            }
        });

        if ($validateur->fails()) {
            /** @var array<string, list<string>> $erreurs */
            $erreurs = $validateur->errors()->toArray();

            return ['client_uuid' => $uuid, 'statut' => self::INVALIDE, 'erreurs' => $erreurs];
        }

        $existant = Resultat::query()
            ->where('candidat_id', $candidat->id)
            ->where('client_uuid', $uuid)
            ->first();

        if ($existant !== null) {
            return ['client_uuid' => $uuid, 'statut' => self::DEJA_PRESENT, 'id' => $existant->id];
        }

        $score = (int) $element['score'];
        $total = (int) $element['total'];
        $reponses = isset($element['reponses']) && $element['reponses'] !== [] ? $this->normaliserReponses($element['reponses']) : null;

        try {
            $resultat = Resultat::create([
                'candidat_id' => $candidat->id,
                'serie_id' => $element['serie_id'] ?? null,
                'mode' => $element['mode'],
                'score' => $score,
                'total' => $total,
                'pourcentage' => round($score * 100 / $total, 2),
                'score_serveur' => $reponses === null ? null : $this->scoreServeur($reponses),
                'duree_secondes' => (int) $element['duree_secondes'],
                'sorties_app' => (int) ($element['sorties_app'] ?? 0),
                'duree_sorties_secondes' => isset($element['duree_sorties_secondes']) ? (int) $element['duree_sorties_secondes'] : null,
                'reponses' => $reponses,
                'client_uuid' => $uuid,
                'fait_le' => $element['fait_le'],
            ]);
        } catch (UniqueConstraintViolationException) {
            // Deux envois simultanés du même résultat : l'autre requête a gagné.
            $id = (int) Resultat::query()->where('candidat_id', $candidat->id)->where('client_uuid', $uuid)->value('id');

            return ['client_uuid' => $uuid, 'statut' => self::DEJA_PRESENT, 'id' => $id];
        }

        return ['client_uuid' => $uuid, 'statut' => self::CREE, 'id' => $resultat->id, 'score_serveur' => $resultat->score_serveur];
    }

    /**
     * Règles d'un élément du lot.
     *
     * @return array<string, mixed>
     */
    public static function regles(): array
    {
        return [
            'client_uuid' => ['required', 'uuid'],
            'mode' => ['required', Rule::enum(ModeResultat::class)],
            'serie_id' => [
                'nullable', 'integer', 'exists:series,id',
                'required_unless:mode,'.ModeResultat::ExamenFinal->value,
                'prohibited_if:mode,'.ModeResultat::ExamenFinal->value,
            ],
            'score' => ['required', 'integer', 'min:0', 'lte:total'],
            'total' => ['required', 'integer', 'min:1', 'max:500'],
            'pourcentage' => ['nullable', 'numeric', 'between:0,100'],
            'duree_secondes' => ['required', 'integer', 'min:0', 'max:86400'],
            'sorties_app' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'duree_sorties_secondes' => ['nullable', 'integer', 'min:0', 'max:86400'],
            'fait_le' => ['required', 'date'],
            'reponses' => ['nullable', 'array', 'list', 'max:500'],
            'reponses.*' => ['array'],
            'reponses.*.question_id' => ['required', 'string', 'max:20', 'distinct'],
            'reponses.*.cochees' => ['present', 'array', 'max:4'],
            'reponses.*.cochees.*' => ['string', Rule::in(CorrectionService::LETTRES)],
            'reponses.*.temps_secondes' => ['nullable', 'integer', 'min:0', 'max:3600'],
        ];
    }

    /**
     * @param  array<int, mixed>  $reponses
     * @return list<array{question_id: string, cochees: list<string>, temps_secondes?: int|null}>
     */
    private function normaliserReponses(array $reponses): array
    {
        $resultat = [];
        foreach ($reponses as $reponse) {
            $ligne = [
                'question_id' => (string) $reponse['question_id'],
                'cochees' => array_values(array_map('strval', $reponse['cochees'])),
            ];
            if (array_key_exists('temps_secondes', $reponse)) {
                $ligne['temps_secondes'] = $reponse['temps_secondes'] === null ? null : (int) $reponse['temps_secondes'];
            }
            $resultat[] = $ligne;
        }

        return $resultat;
    }

    /**
     * Score recalculé avec les corrigés actuels (questions supprimées comprises).
     * Null si une question est inconnue ou sans corrigé : impossible de vérifier.
     *
     * @param  list<array{question_id: string, cochees: list<string>, temps_secondes?: int|null}>  $reponses
     */
    private function scoreServeur(array $reponses): ?int
    {
        $corriges = Question::withTrashed()
            ->whereIn('reference', array_column($reponses, 'question_id'))
            ->pluck('corrige', 'reference');

        $copie = [];
        foreach ($reponses as $reponse) {
            $corrige = $corriges->get($reponse['question_id']);
            if (! is_array($corrige) || $corrige === []) {
                return null;
            }
            $copie[] = ['cochees' => $reponse['cochees'], 'corrige' => $corrige];
        }

        try {
            return $this->correction->score($copie)['bonnes'];
        } catch (InvalidArgumentException) {
            return null;
        }
    }
}
