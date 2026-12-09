<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation du formulaire « Informations du profil » (nom et adresse e-mail).
 *
 * @author Hamza SRAIDI
 */
class ProfileUpdateRequest extends FormRequest
{
    /**
     * Règles : nom obligatoire ; e-mail valide, en minuscules et pas déjà utilisé par un autre compte.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique(User::class)->ignore($this->user()->id),
            ],
        ];
    }
}
