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
 * Copie figée (lecture seule) d'un tableau, tel que l'utilisateur l'a envoyé à l'administration.
 *
 * Chaque clic sur « Soumettre » crée une nouvelle version : l'historique est gardé, et seule la
 * dernière version de chaque tableau compte dans les statistiques. L'unité de l'utilisateur au moment
 * de l'envoi est recopiée, pour que les statistiques ne changent pas s'il change d'unité ensuite.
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
 *
 * @author Hamza SRAIDI
 */
class SpreadsheetSubmission extends Model
{
    /** @use HasFactory<SpreadsheetSubmissionFactory> */
    use HasFactory;

    /** Colonnes qu'on peut remplir en masse. */
    protected $fillable = ['year', 'title', 'cells', 'formatting', 'submitted_at'];

    /**
     * Conversions automatiques : grille et mise en forme en tableaux PHP, date d'envoi en Carbon.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'cells' => 'array',
            'formatting' => 'array',
            'submitted_at' => 'datetime',
        ];
    }

    /**
     * Le tableau dont cette version est une copie.
     *
     * @return BelongsTo<Spreadsheet, $this>
     */
    public function spreadsheet(): BelongsTo
    {
        return $this->belongsTo(Spreadsheet::class);
    }

    /**
     * L'unité à laquelle appartenait l'utilisateur au moment de l'envoi.
     *
     * @return BelongsTo<OrganizationUnit, $this>
     */
    public function organizationUnit(): BelongsTo
    {
        return $this->belongsTo(OrganizationUnit::class);
    }

    /**
     * L'utilisateur qui a soumis cette version.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Les signalements (lignes remplies) extraits de cette version, dans l'ordre des lignes.
     *
     * @return HasMany<Report, $this>
     */
    public function reports(): HasMany
    {
        return $this->hasMany(Report::class)->orderBy('row_number');
    }

    /**
     * Sous-requête des identifiants de la dernière version de chaque tableau : la version qui compte
     * dans les statistiques. Utilisée par Report::scopeCurrent et SpreadsheetStatisticsService.
     *
     * @return Builder<SpreadsheetSubmission>
     */
    public static function latestIds(): Builder
    {
        return static::query()->selectRaw('max(id)')->groupBy('spreadsheet_id');
    }
}
