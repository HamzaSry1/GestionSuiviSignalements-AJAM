<?php

namespace App\Models;

use Database\Factories\ReportSettingFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * How the report statistics are displayed and exported to PDF (a single row).
 *
 * @property int $id
 * @property string $palette
 * @property string $outcome_color Colour of the columns of the outcome totals charts.
 * @property string|null $title
 * @property string|null $description
 * @property array<string, bool> $sections
 * @property array<string, string> $chart_types
 * @property array<string, array<string, string|null>>|null $chart_titles Custom chart titles per block and locale.
 * @property int|null $updated_by
 */
class ReportSetting extends Model
{
    /** @use HasFactory<ReportSettingFactory> */
    use HasFactory;

    /** Blocks of the statistics page: key => kind of chart it holds (null: no chart). */
    public const SECTIONS = [
        'kpis' => null,
        'share-chamber' => 'share',
        'share-regional_court' => 'share',
        'outcomes-chamber' => 'grouped',
        'outcomes-regional_court' => 'grouped',
    ];

    /** Chart types offered for each kind of chart; the first one is the default. */
    public const CHART_TYPES = [
        'share' => ['pie', 'donut', 'bar', 'hbar'],
        'grouped' => ['totals', 'grouped', 'stacked', 'hstacked', 'line'],
    ];

    /** Colour palettes of the charts. */
    public const PALETTES = [
        'institutional' => ['#1f5135', '#2563eb', '#d97706', '#dc2626', '#7c3aed', '#0891b2', '#db2777', '#65a30d', '#ea580c', '#4f46e5', '#0d9488', '#a16207', '#64748b', '#be123c', '#15803d', '#9333ea'],
        'vivid' => ['#4e79a7', '#f28e2b', '#e15759', '#76b7b2', '#59a14f', '#edc948', '#b07aa1', '#ff9da7', '#9c755f', '#bab0ac', '#1f77b4', '#ff7f0e', '#2ca02c', '#d62728', '#9467bd', '#8c564b'],
        'accessible' => ['#0072b2', '#e69f00', '#009e73', '#d55e00', '#cc79a7', '#56b4e9', '#f0e442', '#000000', '#999999', '#882255', '#44aa99', '#117733', '#332288', '#aa4499', '#ddcc77', '#88ccee'],
        'pastel' => ['#8dd3c7', '#bebada', '#fb8072', '#80b1d3', '#fdb462', '#b3de69', '#fccde5', '#bc80bd', '#ccebc5', '#ffed6f', '#a6cee3', '#fdbf6f', '#cab2d6', '#b2df8a', '#fb9a99', '#d9d9d9'],
        'earth' => ['#7f2704', '#d94801', '#fd8d3c', '#8c510a', '#bf812d', '#dfc27d', '#543005', '#b35806', '#e08214', '#fdb863', '#c51b7d', '#de77ae', '#7b3294', '#a63603', '#f16913', '#fdae6b'],
        'greens' => ['#0b2e1c', '#1f5135', '#357f55', '#56a978', '#83c99e', '#b7e2c6', '#14402a', '#2a6a46', '#439566', '#6bbb8b', '#9dd6b2', '#cfeddb', '#0f3d26', '#4a8d62', '#a3cfb3', '#e1f4e8'],
    ];

    protected $fillable = ['palette', 'outcome_color', 'title', 'description', 'sections', 'chart_types', 'chart_titles', 'updated_by'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sections' => 'array',
            'chart_types' => 'array',
            'chart_titles' => 'array',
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
     * @return array{palette: string, outcome_color: string, title: null, description: null, sections: array<string, bool>, chart_types: array<string, string>}
     */
    public static function defaults(): array
    {
        $charts = array_filter(self::SECTIONS);

        return [
            'palette' => 'institutional',
            'outcome_color' => '#9b1c1c',
            'title' => null,
            'description' => null,
            'sections' => array_map(fn (): bool => true, self::SECTIONS),
            'chart_types' => array_map(fn (string $kind): string => self::CHART_TYPES[$kind][0], $charts),
        ];
    }

    /** Whether a block of the statistics page goes into the PDF export. */
    public function exports(string $section): bool
    {
        return (bool) ($this->sections[$section] ?? true);
    }

    /** Chart type of a block, falling back to the default of its kind. */
    public function chartType(string $section): string
    {
        $types = self::CHART_TYPES[self::SECTIONS[$section]];
        $type = $this->chart_types[$section] ?? null;

        return in_array($type, $types, true) ? $type : $types[0];
    }

    /**
     * @return list<string>
     */
    public function colors(): array
    {
        return self::PALETTES[$this->palette] ?? self::PALETTES['institutional'];
    }

    /** Default chart title of each block, as a translation key. */
    public const CHART_TITLES = [
        'share-chamber' => 'Breakdown of the complaints received by the chambers',
        'share-regional_court' => 'Breakdown of the complaints received by the regional courts of accounts',
        'outcomes-chamber' => 'Outcomes of the complaints received by the chambers',
        'outcomes-regional_court' => 'Outcomes of the complaints received by the regional courts of accounts',
    ];

    /** Title shown above the chart of a block: the custom one for the locale, else the default. */
    public function chartTitle(string $section, ?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        return $this->chart_titles[$section][$locale] ?? __(self::CHART_TITLES[$section], [], $locale);
    }

    /** @return BelongsTo<User, $this> */
    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
