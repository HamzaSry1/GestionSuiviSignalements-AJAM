<?php

namespace App\Http\Resources;

use App\Models\Spreadsheet;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Spreadsheet */
class SpreadsheetResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'year' => $this->year,
            'title' => $this->title,
            // Only present when the grid was loaded (not on the index listing).
            'cells' => $this->when(array_key_exists('cells', $this->resource->getAttributes()), fn () => $this->cells),
            'formatting' => $this->when(array_key_exists('cells', $this->resource->getAttributes()), fn () => $this->formatting),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
