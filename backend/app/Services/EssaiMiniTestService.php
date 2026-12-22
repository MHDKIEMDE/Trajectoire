<?php

namespace App\Services;

use App\Models\EssaiMiniTest;
use App\Models\Visiteur;
use Illuminate\Validation\ValidationException;

/**
 * Réception et suivi des essais du mini-test public.
 *
 * Le score est calculé ici, jamais déclaré par le téléphone. Idempotent par (visiteur, client_uuid) :
 * le premier envoi fait foi.
 */
class EssaiMiniTestService
{
    /** Essais lus pour trouver la question la plus ratée. */
    private const ESSAIS_ANALYSES = 1000;

    public function __construct(
        private readonly MiniTestService $miniTest,
        private readonly CorrectionService $correction,
        private readonly SeuilService $seuils,
        private readonly Reglages $reglages,
    ) {}

    /**
     * Bonnes réponses nécessaires : même seuil que le badge d'une série.
     */
    public function bonnesReponsesRequises(): int
    {
        return $this->seuils->bonnesReponsesRequises(MiniTestService::NOMBRE_QUESTIONS, $this->reglages->seuilBadgeSerie());
    }

    /**
     * @param  list<array{question_id: string, cochees: list<string>}>  $reponses
     *
     * @throws ValidationException si les questions ne sont pas celles du mini-test actuel
     */
    public function enregistrer(string $visiteurUuid, string $clientUuid, array $reponses): EssaiMiniTest
    {
        $cles = ['client_uuid' => strtolower($clientUuid)];
        $visiteurUuid = strtolower($visiteurUuid);

        // Un renvoi reste accepté même si le mini-test a changé depuis.
        $existant = EssaiMiniTest::query()
            ->where($cles)
            ->whereHas('visiteur', fn ($q) => $q->where('uuid', $visiteurUuid))
            ->first();

        if ($existant !== null) {
            return $existant;
        }

        // Limité aux 10 questions publiques : la route ne doit pas aider à deviner d'autres corrigés.
        $corriges = $this->miniTest->questions()->pluck('corrige', 'reference')->all();
        $recues = array_column($reponses, 'question_id');

        if ($corriges === [] || array_diff(array_keys($corriges), $recues) !== [] || count($recues) !== count($corriges)) {
            throw ValidationException::withMessages([
                'reponses' => 'Ces questions ne sont pas celles du mini-test actuel : rechargez le mini-test.',
            ]);
        }

        $corrigees = array_map(fn (array $reponse): array => [
            'question_id' => $reponse['question_id'],
            'cochees' => $reponse['cochees'],
            'juste' => $this->correction->estJuste($reponse['cochees'], $corriges[$reponse['question_id']]),
        ], $reponses);

        $score = count(array_filter($corrigees, fn (array $r): bool => $r['juste']));

        return Visiteur::firstOrCreate(['uuid' => $visiteurUuid])->essais()->firstOrCreate($cles, [
            'score' => $score,
            'total' => count($corrigees),
            'reussi' => $score >= $this->bonnesReponsesRequises(),
            'reponses' => $corrigees,
        ]);
    }

    /**
     * Chiffres de suivi pour l'admin.
     *
     * @return array{utilisateurs: int, essais: int, reussis: int, score_moyen: float|null, plus_ratee: string|null, fois_ratee: int}
     */
    public function statistiques(): array
    {
        $ratees = [];
        foreach (EssaiMiniTest::query()->latest('id')->limit(self::ESSAIS_ANALYSES)->get(['id', 'reponses']) as $essai) {
            foreach ($essai->questionsRatees() as $reference) {
                $ratees[$reference] = ($ratees[$reference] ?? 0) + 1;
            }
        }
        arsort($ratees);

        $moyenne = EssaiMiniTest::query()->avg('score');

        return [
            'utilisateurs' => Visiteur::query()->count(),
            'essais' => EssaiMiniTest::query()->count(),
            'reussis' => EssaiMiniTest::query()->where('reussi', true)->count(),
            'score_moyen' => $moyenne === null ? null : round((float) $moyenne, 1),
            'plus_ratee' => array_key_first($ratees),
            'fois_ratee' => $ratees === [] ? 0 : (int) reset($ratees),
        ];
    }
}
