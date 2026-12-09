<?php

namespace App\Http\Resources;

use App\Models\SpreadsheetSubmission;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Format JSON d'une version soumise d'un tableau, renvoyé par l'API après une soumission
 * ou quand on consulte une soumission.
 *
 * @mixin SpreadsheetSubmission
 *
 * @author Hamza SRAIDI
 */
class SpreadsheetSubmissionResource extends JsonResource
{
    /**
     * Champs exposés ; l'auteur n'est ajouté que s'il a été chargé (nom seulement, jamais l'e-mail).
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'spreadsheet_id' => $this->spreadsheet_id,
            'year' => $this->year,
            'title' => $this->title,
            'cells' => $this->cells,
            'formatting' => $this->formatting,
            'submitted_at' => $this->submitted_at->toIso8601String(),
            'user' => $this->whenLoaded('user', fn () => ['id' => $this->user->id, 'name' => $this->user->name]),
        ];
    }
}
