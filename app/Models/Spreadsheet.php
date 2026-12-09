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
 * Le tableau Handsontable d'un utilisateur pour une année (un seul par utilisateur et par année).
 *
 * C'est la version « vivante », modifiable à tout moment et enregistrée automatiquement.
 * Un clic sur « Soumettre » en fait une copie figée (SpreadsheetSubmission) pour l'administration.
 *
 * @property int $id
 * @property int $user_id
 * @property int $year
 * @property string $title
 * @property array<int, array<int, scalar|null>> $cells La grille : liste de lignes, chaque ligne une liste de cellules.
 * @property array{merges: list<array<string, int>>, classes: list<array<string, int|string>>}|null $formatting Cellules fusionnées et styles.
 * @property Carbon|null $edited_at Date de la dernière vraie modification du contenu.
 *
 * @author Hamza SRAIDI
 */
class Spreadsheet extends Model
{
    /** @use HasFactory<SpreadsheetFactory> */
    use HasFactory;

    /** Taille de la grille d'un tableau tout juste créé : nombre de lignes. */
    public const DEFAULT_ROWS = 50;

    /** Taille de la grille d'un tableau tout juste créé : nombre de colonnes. */
    public const DEFAULT_COLS = 26;

    /** Limite maximale de lignes acceptée par l'API. */
    public const MAX_ROWS = 2000;

    /** Limite maximale de colonnes acceptée par l'API. */
    public const MAX_COLS = 200;

    /** Colonnes qu'on peut remplir en masse. */
    protected $fillable = ['year', 'title', 'cells', 'formatting', 'edited_at'];

    /**
     * Conversions automatiques : grille et mise en forme en tableaux PHP, date en Carbon.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'cells' => 'array',
            'formatting' => 'array',
            'edited_at' => 'datetime',
        ];
    }

    /**
     * Le propriétaire du tableau.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Toutes les versions soumises de ce tableau (l'historique).
     *
     * @return HasMany<SpreadsheetSubmission, $this>
     */
    public function submissions(): HasMany
    {
        return $this->hasMany(SpreadsheetSubmission::class);
    }

    /**
     * La dernière version soumise.
     *
     * @return HasOne<SpreadsheetSubmission, $this>
     */
    public function latestSubmission(): HasOne
    {
        return $this->hasOne(SpreadsheetSubmission::class)->latestOfMany('submitted_at');
    }

    /**
     * Vrai si le contenu a changé depuis la dernière soumission (ou n'a jamais été soumis) :
     * sert à afficher « Modifications non soumises » sur le tableau de bord.
     * Charger la relation latestSubmission à l'avance quand on l'appelle dans une boucle.
     */
    public function hasUnsubmittedChanges(): bool
    {
        $latest = $this->latestSubmission;

        if ($latest === null) {
            return true;
        }

        return $this->edited_at !== null && $this->edited_at->greaterThan($latest->submitted_at);
    }

    /**
     * Une grille vide de la taille demandée (toutes les cellules à null).
     *
     * @return array<int, array<int, null>>
     */
    public static function emptyGrid(int $rows = self::DEFAULT_ROWS, int $cols = self::DEFAULT_COLS): array
    {
        return array_fill(0, $rows, array_fill(0, $cols, null));
    }
}
