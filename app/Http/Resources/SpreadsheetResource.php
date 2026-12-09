<?php

namespace App\Http\Resources;

use App\Models\Spreadsheet;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Format JSON d'un tableau renvoyé par l'API (/api/v1/spreadsheets), lu par le tableur JavaScript.
 *
 * @mixin Spreadsheet
 *
 * @author Hamza SRAIDI
 */
class SpreadsheetResource extends JsonResource
{
    /**
     * Champs exposés au navigateur. Les dates sont au format ISO 8601.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'year' => $this->year,
            'title' => $this->title,
            // Présents seulement quand la grille a été chargée (pas dans la liste des tableaux, pour rester léger).
            'cells' => $this->when(array_key_exists('cells', $this->resource->getAttributes()), fn () => $this->cells),
            'formatting' => $this->when(array_key_exists('cells', $this->resource->getAttributes()), fn () => $this->formatting),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
