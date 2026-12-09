<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

/**
 * Compte utilisateur : un agent d'une chambre ou d'une cour régionale, ou un administrateur.
 *
 * - is_admin : donne accès à toute l'administration (statistiques, soumissions, utilisateurs, monitoring).
 * - approved_at : date de validation par un administrateur ; tant qu'elle est vide, le compte attend.
 * - organization_unit_id : la chambre ou la cour à laquelle l'utilisateur est rattaché.
 * Le mot de passe et le jeton « se souvenir de moi » ne sont jamais renvoyés en JSON (#[Hidden]).
 *
 * @author Hamza SRAIDI
 */
#[Fillable(['name', 'email', 'password', 'organization_unit_id'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * La cour régionale ou la chambre pour laquelle travaille l'utilisateur.
     *
     * @return BelongsTo<OrganizationUnit, $this>
     */
    public function organizationUnit(): BelongsTo
    {
        return $this->belongsTo(OrganizationUnit::class);
    }

    /**
     * Les tableaux annuels de l'utilisateur (un par année).
     *
     * @return HasMany<Spreadsheet, $this>
     */
    public function spreadsheets(): HasMany
    {
        return $this->hasMany(Spreadsheet::class);
    }

    /**
     * Toutes les versions que l'utilisateur a soumises à l'administration.
     *
     * @return HasMany<SpreadsheetSubmission, $this>
     */
    public function submissions(): HasMany
    {
        return $this->hasMany(SpreadsheetSubmission::class);
    }

    /**
     * Les signalements contenus dans ses soumissions (en passant par la table des soumissions).
     *
     * @return HasManyThrough<Report, SpreadsheetSubmission, $this>
     */
    public function reports(): HasManyThrough
    {
        return $this->hasManyThrough(Report::class, SpreadsheetSubmission::class);
    }

    /**
     * Conversion automatique des colonnes : dates en objets Carbon, mot de passe haché à l'enregistrement,
     * is_admin en booléen.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
            'approved_at' => 'datetime',
        ];
    }

    /**
     * Le compte peut-il utiliser l'application ? Toujours pour un administrateur, sinon une fois validé.
     */
    public function isApproved(): bool
    {
        return $this->is_admin || $this->approved_at !== null;
    }
}
