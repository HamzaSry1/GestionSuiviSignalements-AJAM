<?php

namespace App\Models;

use Database\Factories\SpreadsheetFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * A user's Handsontable grid for one year.
 *
 * @property int $id
 * @property int $user_id
 * @property int $year
 * @property string $title
 * @property array<int, array<int, scalar|null>> $cells
 * @property array{merges: list<array<string, int>>, classes: list<array<string, int|string>>}|null $formatting
 * @property Carbon|null $edited_at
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

    protected $fillable = ['year', 'title', 'cells', 'formatting', 'edited_at'];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'cells' => 'array',
            'formatting' => 'array',
            'edited_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<SpreadsheetSubmission, $this> */
    public function submissions(): HasMany
    {
        return $this->hasMany(SpreadsheetSubmission::class);
    }

    /** @return HasOne<SpreadsheetSubmission, $this> */
    public function latestSubmission(): HasOne
    {
        return $this->hasOne(SpreadsheetSubmission::class)->latestOfMany('submitted_at');
    }

    /**
     * Whether the cells changed after the last submission (or were never submitted).
     * Expects the latestSubmission relation to be loaded when called in a loop.
     */
    public function hasUnsubmittedChanges(): bool
    {
        $latest = $this->latestSubmission;

        if ($latest === null) {
            return true;
        }

        return $this->edited_at !== null && $this->edited_at->greaterThan($latest->submitted_at);
    }

    /** @return array<int, array<int, null>> */
    public static function emptyGrid(int $rows = self::DEFAULT_ROWS, int $cols = self::DEFAULT_COLS): array
    {
        return array_fill(0, $rows, array_fill(0, $cols, null));
    }
}
