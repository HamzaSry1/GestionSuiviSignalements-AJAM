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
 * Un signalement : une ligne remplie d'un tableau soumis.
 *
 * Les signalements sont extraits des cellules à chaque soumission (ReportExtractor) et rangés dans
 * leur propre table, ce qui rend les statistiques rapides. Leur utilisateur, leur unité et leur année
 * sont ceux de la soumission dont ils viennent.
 *
 * @property int $id
 * @property int $spreadsheet_submission_id
 * @property int $row_number Numéro de la ligne dans la grille.
 * @property int|null $report_outcome_id Aboutissement proposé.
 * @property string|null $reference Numéro ou référence du signalement.
 * @property Carbon|null $received_on Date de réception.
 * @property string|null $subject Objet du signalement.
 * @property string|null $concerned_body Organisme concerné.
 * @property array<string, scalar|null> $values Toutes les cellules de la ligne, par colonne.
 *
 * @author Hamza SRAIDI
 */
class Report extends Model
{
    /** @use HasFactory<ReportFactory> */
    use HasFactory;

    /** Colonnes qu'on peut remplir en masse. */
    protected $fillable = ['row_number', 'report_outcome_id', 'reference', 'received_on', 'subject', 'concerned_body', 'values'];

    /**
     * Conversions automatiques : date de réception en Carbon, cellules de la ligne en tableau PHP.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'row_number' => 'integer',
            'received_on' => 'date',
            'values' => 'array',
        ];
    }

    /**
     * La soumission dont vient ce signalement.
     *
     * @return BelongsTo<SpreadsheetSubmission, $this>
     */
    public function submission(): BelongsTo
    {
        return $this->belongsTo(SpreadsheetSubmission::class, 'spreadsheet_submission_id');
    }

    /**
     * L'aboutissement proposé pour ce signalement.
     *
     * @return BelongsTo<ReportOutcome, $this>
     */
    public function outcome(): BelongsTo
    {
        return $this->belongsTo(ReportOutcome::class, 'report_outcome_id');
    }

    /**
     * L'utilisateur qui a soumis le signalement (en passant par la soumission).
     *
     * @return HasOneThrough<User, SpreadsheetSubmission, $this>
     */
    public function user(): HasOneThrough
    {
        return $this->hasOneThrough(User::class, SpreadsheetSubmission::class, 'id', 'id', 'spreadsheet_submission_id', 'user_id');
    }

    /**
     * Ne garde que les signalements de la dernière soumission de chaque tableau : les versions
     * précédentes restent dans l'historique mais ne comptent plus dans les statistiques.
     *
     * @param  Builder<Report>  $query
     */
    public function scopeCurrent(Builder $query): void
    {
        $query->whereIn('spreadsheet_submission_id', SpreadsheetSubmission::latestIds());
    }
}
