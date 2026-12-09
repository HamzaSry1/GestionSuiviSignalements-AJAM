<?php

namespace App\Http\Requests;

use App\Models\SpreadsheetSubmission;
use App\Services\SpreadsheetSubmissionService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Contrôles faits avant de soumettre un tableau à l'administration.
 *
 * @author Hamza SRAIDI
 */
class SubmitSpreadsheetRequest extends FormRequest
{
    /**
     * Seul le propriétaire du tableau peut le soumettre (SpreadsheetSubmissionPolicy::create).
     */
    public function authorize(): bool
    {
        return $this->user()->can('create', [SpreadsheetSubmission::class, $this->route('spreadsheet')]);
    }

    /**
     * Aucun champ à valider : la soumission envoie la grille déjà enregistrée.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }

    /**
     * Contrôle supplémentaire : on ne peut pas envoyer un tableau vide à l'administration.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if (! SpreadsheetSubmissionService::hasContent($this->route('spreadsheet')->cells)) {
                    $validator->errors()->add('cells', __('The spreadsheet is empty: fill it in before submitting it.'));
                }
            },
        ];
    }
}
