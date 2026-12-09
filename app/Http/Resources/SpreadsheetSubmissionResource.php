<?php

namespace App\Http\Resources;

use App\Models\SpreadsheetSubmission;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin SpreadsheetSubmission */
class SpreadsheetSubmissionResource extends JsonResource
{
    /**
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
