<?php

namespace App\Models;

use Database\Factories\ReportFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;
use Illuminate\Support\Carbon;

/**
 * One report (signalement): a filled row of a submitted spreadsheet. Its user,
 * unit and year are those of the submission it belongs to.
 *
 * @property int $id
 * @property int $spreadsheet_submission_id
 * @property int $row_number
 * @property int|null $report_outcome_id
 * @property string|null $reference
 * @property Carbon|null $received_on
 * @property string|null $subject
 * @property string|null $concerned_body
 * @property array<string, scalar|null> $values
 */
class Report extends Model
{
    /** @use HasFactory<ReportFactory> */
    use HasFactory;

    protected $fillable = ['row_number', 'report_outcome_id', 'reference', 'received_on', 'subject', 'concerned_body', 'values'];

    protected function casts(): array
    {
        return [
            'row_number' => 'integer',
            'received_on' => 'date',
            'values' => 'array',
        ];
    }

    /** @return BelongsTo<SpreadsheetSubmission, $this> */
    public function submission(): BelongsTo
    {
        return $this->belongsTo(SpreadsheetSubmission::class, 'spreadsheet_submission_id');
    }

    /** @return BelongsTo<ReportOutcome, $this> */
    public function outcome(): BelongsTo
    {
        return $this->belongsTo(ReportOutcome::class, 'report_outcome_id');
    }

    /**
     * The user who submitted the report.
     *
     * @return HasOneThrough<User, SpreadsheetSubmission, $this>
     */
    public function user(): HasOneThrough
    {
        return $this->hasOneThrough(User::class, SpreadsheetSubmission::class, 'id', 'id', 'spreadsheet_submission_id', 'user_id');
    }

    /**
     * Only the reports of the latest submission of each spreadsheet: older
     * submissions are kept as history but no longer count.
     *
     * @param  Builder<Report>  $query
     */
    public function scopeCurrent(Builder $query): void
    {
        $query->whereIn('spreadsheet_submission_id', SpreadsheetSubmission::query()->selectRaw('max(id)')->groupBy('spreadsheet_id'));
    }
}
