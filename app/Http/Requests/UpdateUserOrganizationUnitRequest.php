<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validation du rattachement d'un utilisateur à une chambre ou une cour (page Utilisateurs).
 *
 * @author Hamza SRAIDI
 */
class UpdateUserOrganizationUnitRequest extends FormRequest
{
    /**
     * Seul un administrateur peut changer le rattachement d'un compte.
     */
    public function authorize(): bool
    {
        return $this->user()->can('access-admin');
    }

    /**
     * L'unité choisie doit exister dans la table organization_units.
     *
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'organization_unit_id' => ['required', 'integer', 'exists:organization_units,id'],
        ];
    }
}
