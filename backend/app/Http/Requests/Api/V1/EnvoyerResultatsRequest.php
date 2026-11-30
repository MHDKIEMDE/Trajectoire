<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\ModeResultat;
use App\Services\ResultatService;
use Illuminate\Contracts\Validation\Factory;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Lot de résultats (S2-3).
 *
 * Validation en deux temps :
 *  - ici, seulement l'enveloppe (« resultats » : tableau de 1 à 50 objets) → 422 si elle est invalide ;
 *  - chaque élément est ensuite validé séparément par ResultatService : un élément invalide
 *    est signalé dans la réponse sans bloquer les autres.
 * rules() décrit malgré tout l'élément complet, pour la documentation OpenAPI (Scramble).
 */
class EnvoyerResultatsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            ...self::reglesEnveloppe(),
            /** Identifiant généré par le téléphone (UUID) : clé d'idempotence. */
            'resultats.*.client_uuid' => ['required', 'uuid'],
            'resultats.*.mode' => ['required', Rule::enum(ModeResultat::class)],
            /** Obligatoire sauf pour l'examen final (null). */
            'resultats.*.serie_id' => ['nullable', 'integer'],
            'resultats.*.score' => ['required', 'integer', 'min:0'],
            'resultats.*.total' => ['required', 'integer', 'min:1'],
            /** Facultatif : recalculé (score × 100 / total, 2 décimales) et vérifié s'il est fourni. */
            'resultats.*.pourcentage' => ['nullable', 'numeric', 'between:0,100'],
            'resultats.*.duree_secondes' => ['required', 'integer', 'min:0'],
            'resultats.*.sorties_app' => ['nullable', 'integer', 'min:0'],
            'resultats.*.duree_sorties_secondes' => ['nullable', 'integer', 'min:0'],
            /** Horodatage du téléphone (ISO 8601), conservé tel quel. */
            'resultats.*.fait_le' => ['required', 'date'],
            'resultats.*.reponses' => ['nullable', 'array'],
            /** Identifiant stable de la question, ex. Q-000123. */
            'resultats.*.reponses.*.question_id' => ['required', 'string'],
            /** Lettres cochées (tableau vide = temps écoulé). */
            'resultats.*.reponses.*.cochees' => ['present', 'array'],
            'resultats.*.reponses.*.temps_secondes' => ['nullable', 'integer', 'min:0'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function reglesEnveloppe(): array
    {
        return [
            'resultats' => ['required', 'array', 'list', 'min:1', 'max:'.ResultatService::TAILLE_LOT_MAX],
            'resultats.*' => ['array'],
        ];
    }

    /**
     * Le validateur réel ne contrôle que l'enveloppe (voir la description de la classe).
     */
    public function validator(Factory $factory): Validator
    {
        return $factory->make(
            $this->validationData(),
            self::reglesEnveloppe(),
            $this->messages(),
            $this->attributes(),
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function elements(): array
    {
        /** @var list<array<string, mixed>> $elements */
        $elements = $this->validated('resultats');

        return $elements;
    }
}
