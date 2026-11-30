<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Candidat;
use Illuminate\Foundation\Http\FormRequest;

class CreerCandidatRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('parrain_code')) {
            $this->merge(['parrain_code' => Candidat::normaliserCode($this->input('parrain_code')) ?? $this->input('parrain_code')]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            /** Code du parrain (facultatif), ex. TRJ-7K4M-2P. Doit exister. */
            'parrain_code' => ['nullable', 'string', 'max:20', 'exists:candidats,code'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'parrain_code.exists' => 'Code de parrainage inconnu.',
        ];
    }
}
