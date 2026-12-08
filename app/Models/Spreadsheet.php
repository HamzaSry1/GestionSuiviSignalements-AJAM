<?php

namespace App\Models;

use Database\Factories\SpreadsheetFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A user's Handsontable grid for one year.
 *
 * @property int $id
 * @property int $user_id
 * @property int $year
 * @property string $title
 * @property array<int, array<int, scalar|null>> $cells
 */
class Spreadsheet extends Model
{
    /** @use HasFactory<SpreadsheetFactory> */
    use HasFactory;

    /** Default grid size for a freshly created sheet. */
    public const DEFAULT_ROWS = 50;

    public const DEFAULT_COLS = 26;

    /** Hard limits accepted by the API. */
    public const MAX_ROWS = 2000;

    public const MAX_COLS = 200;

    protected $fillable = ['year', 'title', 'cells'];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'cells' => 'array',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return array<int, array<int, null>> */
    public static function emptyGrid(int $rows = self::DEFAULT_ROWS, int $cols = self::DEFAULT_COLS): array
    {
        return array_fill(0, $rows, array_fill(0, $cols, null));
    }
}
