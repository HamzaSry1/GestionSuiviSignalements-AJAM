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
 * A regional court of accounts or a chamber; every regular user belongs to one.
 *
 * @property int $id
 * @property OrganizationUnitType $type
 * @property string $code
 * @property string $name_fr
 * @property string $name_ar
 * @property int $position
 * @property-read string $name
 */
class OrganizationUnit extends Model
{
    /** @use HasFactory<OrganizationUnitFactory> */
    use HasFactory;

    protected $fillable = ['type', 'code', 'name_fr', 'name_ar', 'position'];

    protected function casts(): array
    {
        return [
            'type' => OrganizationUnitType::class,
            'position' => 'integer',
        ];
    }

    /**
     * The name in the current language.
     *
     * @return Attribute<string, never>
     */
    protected function name(): Attribute
    {
        return Attribute::get(fn (): string => app()->getLocale() === 'ar' ? $this->name_ar : $this->name_fr);
    }

    /**
     * Regional courts first, then chambers, each in their set order.
     *
     * @param  Builder<OrganizationUnit>  $query
     */
    public function scopeOrdered(Builder $query): void
    {
        $query->orderByRaw('case when type = ? then 0 else 1 end', [OrganizationUnitType::RegionalCourt->value])
            ->orderBy('position');
    }

    /** @return HasMany<User, $this> */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /** @return HasManyThrough<Spreadsheet, User, $this> */
    public function spreadsheets(): HasManyThrough
    {
        return $this->hasManyThrough(Spreadsheet::class, User::class);
    }

    /** @return HasMany<SpreadsheetSubmission, $this> */
    public function submissions(): HasMany
    {
        return $this->hasMany(SpreadsheetSubmission::class);
    }

    /**
     * Reports submitted from this unit.
     *
     * @return HasManyThrough<Report, SpreadsheetSubmission, $this>
     */
    public function reports(): HasManyThrough
    {
        return $this->hasManyThrough(Report::class, SpreadsheetSubmission::class);
    }
}
