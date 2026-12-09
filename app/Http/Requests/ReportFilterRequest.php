<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Filtre des statistiques et de l'export PDF : l'année choisie (toutes les années si vide).
 *
 * @author Hamza SRAIDI
 */
class ReportFilterRequest extends FormRequest
{
    /**
     * La route est déjà réservée aux administrateurs (can:access-admin).
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * L'année est facultative ; si elle est donnée, elle doit être entre 2000 et 2100.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'year' => ['nullable', 'integer', 'between:2000,2100'],
        ];
    }

    /**
     * L'année validée, ou null pour « toutes les années ».
     */
    public function year(): ?int
    {
        return $this->integer('year') ?: null;
    }
}
