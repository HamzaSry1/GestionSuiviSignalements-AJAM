<?php

namespace App\Http\Requests;

use App\Models\Spreadsheet;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation de la création d'un tableau annuel (bouton « Nouveau tableau » du tableau de bord).
 *
 * @author Hamza SRAIDI
 */
class StoreSpreadsheetRequest extends FormRequest
{
    /**
     * Le droit de créer un tableau est décidé par SpreadsheetPolicy::create.
     */
    public function authorize(): bool
    {
        return $this->user()->can('create', Spreadsheet::class);
    }

    /**
     * Une année entre 1900 et 2100, une seule fois par utilisateur ; titre facultatif.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'year' => [
                'required', 'integer', 'between:1900,2100',
                Rule::unique('spreadsheets', 'year')->where('user_id', $this->user()->id),
            ],
            'title' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * Message clair quand l'utilisateur a déjà un tableau pour cette année.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'year.unique' => __('You already have a spreadsheet for this year.'),
        ];
    }
}
