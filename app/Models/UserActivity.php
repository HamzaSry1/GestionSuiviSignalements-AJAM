<?php

namespace App\Models;

use App\Enums\UserActivityAction;
use Database\Factories\UserActivityFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Une ligne du journal des utilisateurs : qui a fait quoi, quand, et depuis quelle adresse IP.
 *
 * @property int $id
 * @property int|null $user_id
 * @property UserActivityAction $action
 * @property string|null $description
 * @property string|null $ip
 * @property Carbon $created_at
 *
 * @author Hamza SRAIDI
 */
class UserActivity extends Model
{
    /** @use HasFactory<UserActivityFactory> */
    use HasFactory, MassPrunable;

    /** Durée de conservation du journal, en jours. */
    public const RETENTION_DAYS = 365;

    /** Une ligne du journal n'est jamais modifiée : pas de colonne updated_at. */
    public const UPDATED_AT = null;

    /**
     * @var list<string>
     */
    protected $fillable = ['user_id', 'action', 'description', 'ip'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'action' => UserActivityAction::class,
            'created_at' => 'datetime',
        ];
    }

    /**
     * Note une action dans le journal, avec l'adresse IP de la requête en cours.
     */
    public static function record(UserActivityAction $action, ?int $userId, ?string $description = null): self
    {
        return self::query()->create([
            'user_id' => $userId,
            'action' => $action,
            'description' => $description === null ? null : mb_substr($description, 0, 255),
            'ip' => app()->runningInConsole() ? null : request()->ip(),
        ]);
    }

    /**
     * L'utilisateur concerné (vide pour une connexion échouée avec une adresse inconnue).
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Les lignes plus anciennes que la durée de conservation, supprimées chaque jour par model:prune.
     *
     * @return Builder<self>
     */
    public function prunable(): Builder
    {
        return self::query()->where('created_at', '<', now()->subDays(self::RETENTION_DAYS));
    }
}
