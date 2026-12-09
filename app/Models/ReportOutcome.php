<?php

namespace App\Models;

use Database\Factories\ReportOutcomeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * An outcome proposed for reports (« المآل المقترح تخصيصه للشكاية »), stored once.
 *
 * @property int $id
 * @property string $label
 */
class ReportOutcome extends Model
{
    /** @use HasFactory<ReportOutcomeFactory> */
    use HasFactory;

    protected $fillable = ['label'];

    /** @return HasMany<Report, $this> */
    public function reports(): HasMany
    {
        return $this->hasMany(Report::class);
    }
}
