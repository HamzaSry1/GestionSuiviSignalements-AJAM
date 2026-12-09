<?php

namespace App\Models;

use Database\Factories\ReportOutcomeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Aboutissement (suite) proposé pour un signalement (« المآل المقترح تخصيصه للشكاية »).
 *
 * Chaque libellé n'est enregistré qu'une fois ; les signalements y font référence. Cela permet de
 * compter facilement les signalements par aboutissement dans les statistiques.
 *
 * @property int $id
 * @property string $label Libellé de l'aboutissement, tel que saisi dans le tableau.
 *
 * @author Hamza SRAIDI
 */
class ReportOutcome extends Model
{
    /** @use HasFactory<ReportOutcomeFactory> */
    use HasFactory;

    /** Colonnes qu'on peut remplir en masse (create / fill). */
    protected $fillable = ['label'];

    /**
     * Signalements auxquels cet aboutissement a été proposé.
     *
     * @return HasMany<Report, $this>
     */
    public function reports(): HasMany
    {
        return $this->hasMany(Report::class);
    }
}
