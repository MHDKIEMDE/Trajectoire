<?php

namespace App\Http\Requests\Api\V1;

use App\Services\CorrectionService;
use App\Services\MiniTestService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EnvoyerMiniTestRequest extends FormRequest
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
            /** Identifiant aléatoire (UUID) créé une fois par le téléphone : il donne toujours le même numéro. */
            'visiteur_uuid' => ['required', 'uuid'],
            /** Identifiant (UUID) de cet essai : le renvoyer ne crée pas de doublon. */
            'client_uuid' => ['required', 'uuid'],
            'reponses' => ['required', 'array', 'list', 'size:'.MiniTestService::NOMBRE_QUESTIONS],
            'reponses.*' => ['array'],
            /** Identifiant stable de la question, ex. Q-000123. */
            'reponses.*.question_id' => ['required', 'string', 'max:20', 'distinct'],
            /** Lettres cochées (tableau vide = temps écoulé). */
            'reponses.*.cochees' => ['present', 'array', 'list', 'max:4'],
            'reponses.*.cochees.*' => ['string', Rule::in(CorrectionService::LETTRES)],
        ];
    }
}
