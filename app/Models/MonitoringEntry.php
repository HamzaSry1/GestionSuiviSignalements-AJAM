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
 * One event of the monitoring log: a page served, a slow query, an error, a sign-in...
 *
 * @property int $id
 * @property MonitoringEntryType $type
 * @property int|null $user_id
 * @property string|null $label Route, SQL query, exception class or e-mail address, depending on the type.
 * @property int|null $status HTTP status of a request.
 * @property int|null $duration_ms
 * @property string|null $ip
 * @property array<string, mixed>|null $details
 * @property Carbon $created_at
 *
 * @author Hamza SRAIDI
 */
class MonitoringEntry extends Model
{
    /** @use HasFactory<MonitoringEntryFactory> */
    use HasFactory, MassPrunable;

    public const UPDATED_AT = null;

    protected $fillable = ['type', 'user_id', 'label', 'status', 'duration_ms', 'ip', 'details', 'created_at'];

    /**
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
     * Entries older than the retention period chosen in the monitoring settings (php artisan model:prune).
     *
     * @return Builder<self>
     */
    public function prunable(): Builder
    {
        return self::query()->where('created_at', '<', now()->subDays(MonitoringSetting::current()->retention_days));
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeOfType(Builder $query, MonitoringEntryType $type): void
    {
        $query->where('type', $type->value);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
