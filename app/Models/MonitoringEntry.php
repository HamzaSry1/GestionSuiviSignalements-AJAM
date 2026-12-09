<?php

namespace App\Models;

use App\Enums\MonitoringEntryType;
use Database\Factories\MonitoringEntryFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Un événement du journal de monitoring : une page servie, une requête SQL lente, une erreur, une connexion...
 *
 * Les lignes sont écrites par MonitoringRecorder et lues par MonitoringDashboard. Elles sont supprimées
 * automatiquement après la durée de conservation choisie (commande model:prune planifiée chaque jour).
 *
 * @property int $id
 * @property MonitoringEntryType $type
 * @property int|null $user_id
 * @property string|null $label Route, requête SQL, classe de l'erreur ou adresse e-mail, selon le type.
 * @property int|null $status Code HTTP d'une requête.
 * @property int|null $duration_ms Durée en millisecondes.
 * @property string|null $ip
 * @property array<string, mixed>|null $details Informations complémentaires (message d'erreur, fichier...).
 * @property Carbon $created_at
 *
 * @author Hamza SRAIDI
 */
class MonitoringEntry extends Model
{
    /** @use HasFactory<MonitoringEntryFactory> */
    use HasFactory, MassPrunable;

    /** Un événement n'est jamais modifié : pas de colonne updated_at. */
    public const UPDATED_AT = null;

    /** Colonnes qu'on peut remplir en masse. */
    protected $fillable = ['type', 'user_id', 'label', 'status', 'duration_ms', 'ip', 'details', 'created_at'];

    /**
     * Conversions automatiques : type en énumération, détails en tableau PHP, date en Carbon.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => MonitoringEntryType::class,
            'details' => 'array',
            'created_at' => 'datetime',
        ];
    }

    /**
     * Les événements plus anciens que la durée de conservation choisie dans les réglages
     * (supprimés par « php artisan model:prune »).
     *
     * @return Builder<self>
     */
    public function prunable(): Builder
    {
        return self::query()->where('created_at', '<', now()->subDays(MonitoringSetting::current()->retention_days));
    }

    /**
     * Filtre les événements d'un type donné.
     *
     * @param  Builder<self>  $query
     */
    public function scopeOfType(Builder $query, MonitoringEntryType $type): void
    {
        $query->where('type', $type->value);
    }

    /**
     * L'utilisateur concerné, s'il était connecté.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
