<?php

namespace App\Models;

use Database\Factories\SpreadsheetSubmissionFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Read-only copy of a spreadsheet as the user sent it to the administration.
 *
 * @property int $id
 * @property int $spreadsheet_id
 * @property int $user_id
 * @property int|null $organization_unit_id
 * @property int $year
 * @property string $title
 * @property array<int, array<int, scalar|null>> $cells
 * @property array{merges: list<array<string, int>>, classes: list<array<string, int|string>>}|null $formatting
 * @property Carbon $submitted_at
 */
class SpreadsheetSubmission extends Model
{
    /** @use HasFactory<SpreadsheetSubmissionFactory> */
    use HasFactory;

    protected $fillable = ['year', 'title', 'cells', 'formatting', 'submitted_at'];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'cells' => 'array',
            'formatting' => 'array',
            'submitted_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Spreadsheet, $this> */
    public function spreadsheet(): BelongsTo
    {
        return $this->belongsTo(Spreadsheet::class);
    }

    /**
     * The unit the user belonged to when submitting.
     *
     * @return BelongsTo<OrganizationUnit, $this>
     */
    public function organizationUnit(): BelongsTo
    {
        return $this->belongsTo(OrganizationUnit::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The reports (filled rows) extracted from this submission.
     *
     * @return HasMany<Report, $this>
     */
    public function reports(): HasMany
    {
        return $this->hasMany(Report::class)->orderBy('row_number');
    }

    /**
     * Ids of the latest submission of every spreadsheet: the version that counts in the statistics.
     *
     * @return Builder<SpreadsheetSubmission>
     */
    public static function latestIds(): Builder
    {
        return static::query()->selectRaw('max(id)')->groupBy('spreadsheet_id');
    }
}
