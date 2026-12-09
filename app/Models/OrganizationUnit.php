<?php

namespace App\Models;

use App\Enums\OrganizationUnitType;
use Database\Factories\OrganizationUnitFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

/**
 * Une cour régionale des comptes ou une chambre de la Cour des comptes.
 *
 * Chaque utilisateur (hors administrateurs) est rattaché à une unité ; les statistiques sont
 * regroupées par unité. La liste est remplie par OrganizationUnitSeeder, avec un nom en français
 * et en arabe et une position qui fixe l'ordre d'affichage.
 *
 * @property int $id
 * @property OrganizationUnitType $type
 * @property string $code Code court et stable de l'unité.
 * @property string $name_fr
 * @property string $name_ar
 * @property int $position Ordre d'affichage dans son groupe.
 * @property-read string $name Nom dans la langue de l'interface.
 *
 * @author Hamza SRAIDI
 */
class OrganizationUnit extends Model
{
    /** @use HasFactory<OrganizationUnitFactory> */
    use HasFactory;

    /** Colonnes qu'on peut remplir en masse. */
    protected $fillable = ['type', 'code', 'name_fr', 'name_ar', 'position'];

    /**
     * Conversions automatiques : type en énumération, position en entier.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => OrganizationUnitType::class,
            'position' => 'integer',
        ];
    }

    /**
     * Attribut calculé « name » : le nom dans la langue courante (arabe ou français).
     *
     * @return Attribute<string, never>
     */
    protected function name(): Attribute
    {
        return Attribute::get(fn (): string => app()->getLocale() === 'ar' ? $this->name_ar : $this->name_fr);
    }

    /**
     * Tri standard : les cours régionales d'abord, puis les chambres, chacune dans son ordre fixé.
     *
     * @param  Builder<OrganizationUnit>  $query
     */
    public function scopeOrdered(Builder $query): void
    {
        $query->orderByRaw('case when type = ? then 0 else 1 end', [OrganizationUnitType::RegionalCourt->value])
            ->orderBy('position');
    }

    /**
     * Les utilisateurs rattachés à cette unité.
     *
     * @return HasMany<User, $this>
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * Les tableaux de ses utilisateurs (en passant par la table des utilisateurs).
     *
     * @return HasManyThrough<Spreadsheet, User, $this>
     */
    public function spreadsheets(): HasManyThrough
    {
        return $this->hasManyThrough(Spreadsheet::class, User::class);
    }

    /**
     * Les soumissions envoyées depuis cette unité.
     *
     * @return HasMany<SpreadsheetSubmission, $this>
     */
    public function submissions(): HasMany
    {
        return $this->hasMany(SpreadsheetSubmission::class);
    }

    /**
     * Les signalements soumis depuis cette unité.
     *
     * @return HasManyThrough<Report, SpreadsheetSubmission, $this>
     */
    public function reports(): HasManyThrough
    {
        return $this->hasManyThrough(Report::class, SpreadsheetSubmission::class);
    }
}
