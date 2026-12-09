<?php

namespace App\Models;

use Database\Factories\MonitoringSettingFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * How the monitoring module records and displays its data (a single row, edited by the administrators).
 *
 * @property int $id
 * @property bool $enabled Master switch: nothing is recorded while it is off.
 * @property array<string, bool> $sections Dashboard sections that are shown and recorded.
 * @property int $refresh_seconds Automatic refresh of the dashboard (0: off).
 * @property int $retention_days Entries older than this are deleted.
 * @property int $slow_request_ms A page slower than this is counted as slow.
 * @property int $slow_query_ms A SQL query slower than this is recorded.
 * @property int|null $updated_by
 *
 * @author Hamza SRAIDI
 */
class MonitoringSetting extends Model
{
    /** @use HasFactory<MonitoringSettingFactory> */
    use HasFactory;

    /** Sections of the dashboard, in display order. */
    public const SECTIONS = ['activity', 'performance', 'errors', 'security', 'server'];

    /** Choices offered for the automatic refresh, in seconds (0: off). */
    public const REFRESH_CHOICES = [0, 10, 30, 60, 300];

    protected $fillable = ['enabled', 'sections', 'refresh_seconds', 'retention_days', 'slow_request_ms', 'slow_query_ms', 'updated_by'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'enabled' => 'boolean',
            'sections' => 'array',
            'refresh_seconds' => 'integer',
            'retention_days' => 'integer',
            'slow_request_ms' => 'integer',
            'slow_query_ms' => 'integer',
        ];
    }

    /**
     * The saved settings, or the defaults when none were saved yet.
     */
    public static function current(): self
    {
        return self::query()->first() ?? new self(self::defaults());
    }

    /**
     * @return array{enabled: bool, sections: array<string, bool>, refresh_seconds: int, retention_days: int, slow_request_ms: int, slow_query_ms: int}
     */
    public static function defaults(): array
    {
        return [
            'enabled' => true,
            'sections' => array_fill_keys(self::SECTIONS, true),
            'refresh_seconds' => 30,
            'retention_days' => 14,
            'slow_request_ms' => 1000,
            'slow_query_ms' => 100,
        ];
    }

    /** Whether a section is shown on the dashboard and its data recorded. */
    public function shows(string $section): bool
    {
        return (bool) ($this->sections[$section] ?? true);
    }

    /** Whether entries of a section are recorded right now. */
    public function records(string $section): bool
    {
        return $this->enabled && $this->shows($section);
    }
}
