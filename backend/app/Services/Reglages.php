<?php

namespace App\Services;

use App\Enums\CleReglage;
use App\Models\Reglage;
use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Réglages globaux typés (cahier des charges v2.1, §8.2).
 *
 * - Lecture : valeur en base si présente, sinon défaut défini dans CleReglage.
 * - Cache : toutes les lignes en une seule entrée (clé CLE_CACHE), oubliée à chaque écriture.
 * - Écriture : validée (seuils dans [0 ; 100], chronos 5 à 60 s, examen final ≥ 1 question…),
 *   ValidationException sinon ; tout ou rien en cas d'écriture multiple.
 */
class Reglages
{
    public const CLE_CACHE = 'reglages.valeurs';

    public function __construct(private readonly Cache $cache) {}

    public function valeur(CleReglage $cle): int|float|bool|string
    {
        $brut = $this->valeursBrutes()[$cle->value] ?? null;

        if ($brut === null) {
            return $cle->defaut();
        }

        $valeur = $cle->type()->lire($brut);

        // Valeur d'énumération devenue invalide (édition manuelle en base) : on retombe sur le défaut.
        if ($cle->options() !== [] && ! array_key_exists((string) $valeur, $cle->options())) {
            return $cle->defaut();
        }

        return $valeur;
    }

    /**
     * Toutes les valeurs typées, indexées par clé (snake_case).
     *
     * @return array<string, int|float|bool|string>
     */
    public function tous(): array
    {
        $valeurs = [];

        foreach (CleReglage::cases() as $cle) {
            $valeurs[$cle->value] = $this->valeur($cle);
        }

        return $valeurs;
    }

    public function chronoApprendre(): int
    {
        return (int) $this->valeur(CleReglage::ChronoApprendre);
    }

    public function chronoExamen(): int
    {
        return (int) $this->valeur(CleReglage::ChronoExamen);
    }

    public function seuilBadgeSerie(): float
    {
        return (float) $this->valeur(CleReglage::SeuilBadgeSerie);
    }

    public function seuilExamenFinal(): float
    {
        return (float) $this->valeur(CleReglage::SeuilExamenFinal);
    }

    /**
     * « ceil » ou « round » (constantes de SeuilService).
     */
    public function modeArrondi(): string
    {
        return (string) $this->valeur(CleReglage::ModeArrondi);
    }

    public function examenFinalQuestions(): int
    {
        return (int) $this->valeur(CleReglage::ExamenFinalQuestions);
    }

    public function seriesGratuites(): int
    {
        return (int) $this->valeur(CleReglage::SeriesGratuites);
    }

    public function messageMiniTest(): string
    {
        return (string) $this->valeur(CleReglage::MessageMiniTest);
    }

    /**
     * @throws ValidationException
     */
    public function definir(CleReglage $cle, mixed $valeur): void
    {
        $this->definirPlusieurs([$cle->value => $valeur]);
    }

    /**
     * Écrit plusieurs réglages d'un coup (tout ou rien). Clés inconnues refusées.
     *
     * @param  array<string, mixed>  $valeurs  clé (CleReglage::value) => valeur
     *
     * @throws ValidationException
     */
    public function definirPlusieurs(array $valeurs): void
    {
        $inconnues = array_diff(array_keys($valeurs), array_column(CleReglage::cases(), 'value'));

        if ($inconnues !== []) {
            throw ValidationException::withMessages(array_fill_keys($inconnues, 'Réglage inconnu.'));
        }

        $cles = array_map(fn (string $cle): CleReglage => CleReglage::from($cle), array_keys($valeurs));

        $regles = [];
        $attributs = [];
        foreach ($cles as $cle) {
            $regles[$cle->value] = $cle->regles();
            $attributs[$cle->value] = mb_strtolower($cle->libelle());
        }

        Validator::make($valeurs, $regles, self::messages(), $attributs)->validate();

        DB::transaction(function () use ($cles, $valeurs): void {
            foreach ($cles as $cle) {
                Reglage::query()->updateOrCreate(
                    ['cle' => $cle->value],
                    ['type' => $cle->type(), 'valeur' => $cle->type()->ecrire($valeurs[$cle->value])],
                );
            }
        });

        $this->oublierCache();
    }

    /**
     * Supprime la valeur en base : le réglage revient à son défaut.
     */
    public function reinitialiser(CleReglage $cle): void
    {
        Reglage::query()->where('cle', $cle->value)->delete();
        $this->oublierCache();
    }

    public function oublierCache(): void
    {
        $this->cache->forget(self::CLE_CACHE);
    }

    /**
     * @return array<string, string>
     */
    private function valeursBrutes(): array
    {
        /** @var array<string, string> */
        return $this->cache->rememberForever(
            self::CLE_CACHE,
            fn (): array => Reglage::query()->pluck('valeur', 'cle')->all(),
        );
    }

    /**
     * Messages en français (le projet n'a pas de fichiers lang/fr).
     *
     * @return array<string, string>
     */
    private static function messages(): array
    {
        return [
            'required' => 'Le champ :attribute est obligatoire.',
            'integer' => 'Le champ :attribute doit être un nombre entier.',
            'numeric' => 'Le champ :attribute doit être un nombre.',
            'string' => 'Le champ :attribute doit être un texte.',
            'between' => 'Le champ :attribute doit être compris entre :min et :max.',
            'max' => 'Le champ :attribute ne doit pas dépasser :max caractères.',
            'decimal' => 'Le champ :attribute accepte au plus 2 décimales.',
            'in' => 'La valeur du champ :attribute est invalide.',
        ];
    }
}
