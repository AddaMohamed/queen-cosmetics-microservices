<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

// EXEMPLE — à supprimer après la copie.
class ExempleRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'nom' => ['required', 'string', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'nom.required' => 'Le nom est obligatoire.',
        ];
    }
}
