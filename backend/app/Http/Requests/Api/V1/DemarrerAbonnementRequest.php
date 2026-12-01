<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DemarrerAbonnementRequest extends FormRequest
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
            /** Code de l'offre, tel que renvoyé par GET /offres (ex. pass_examen). */
            'offre' => ['required', 'string', Rule::exists('offres', 'code')->where('active', true)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['offre.exists' => 'Cette offre n\'existe pas ou n\'est plus proposée.'];
    }
}
