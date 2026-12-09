<?php

namespace App\Models;

use Database\Factories\ReportSettingFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Réglages de la page « Paramétrage » : comment les statistiques des signalements sont affichées
 * et exportées en PDF.
 *
 * Une seule ligne en base ; tant qu'aucun réglage n'a été enregistré, les valeurs par défaut s'appliquent.
 *
 * @property int $id
 * @property string $palette Palette de couleurs des graphiques (clé de PALETTES).
 * @property string $outcome_color Couleur des colonnes des graphiques de totaux des aboutissements.
 * @property string|null $title Titre du rapport PDF.
 * @property string|null $description Texte d'introduction du rapport PDF.
 * @property array<string, bool> $sections Blocs inclus dans l'export PDF.
 * @property array<string, string> $chart_types Type de graphique de chaque bloc.
 * @property array<string, array<string, string|null>>|null $chart_titles Titres personnalisés par bloc et par langue.
 * @property int|null $updated_by Dernier administrateur à avoir modifié les réglages.
 *
 * @author Hamza SRAIDI
 */
class ReportSetting extends Model
{
    /** @use HasFactory<ReportSettingFactory> */
    use HasFactory;

    /** Blocs de la page Statistiques : clé => nature du graphique qu'il contient (null : pas de graphique). */
    public const SECTIONS = [
        'kpis' => null,
        'share-chamber' => 'share',
        'share-regional_court' => 'share',
        'outcomes-chamber' => 'grouped',
        'outcomes-regional_court' => 'grouped',
    ];

    /** Types de graphique proposés pour chaque nature ; le premier est la valeur par défaut. */
    public const CHART_TYPES = [
        'share' => ['pie', 'donut', 'bar', 'hbar'],
        'grouped' => ['totals', 'grouped', 'stacked', 'hstacked', 'line'],
    ];

    /** Palettes de couleurs des graphiques (16 couleurs chacune). */
    public const PALETTES = [
        'institutional' => ['#1f5135', '#2563eb', '#d97706', '#dc2626', '#7c3aed', '#0891b2', '#db2777', '#65a30d', '#ea580c', '#4f46e5', '#0d9488', '#a16207', '#64748b', '#be123c', '#15803d', '#9333ea'],
        'vivid' => ['#4e79a7', '#f28e2b', '#e15759', '#76b7b2', '#59a14f', '#edc948', '#b07aa1', '#ff9da7', '#9c755f', '#bab0ac', '#1f77b4', '#ff7f0e', '#2ca02c', '#d62728', '#9467bd', '#8c564b'],
        'accessible' => ['#0072b2', '#e69f00', '#009e73', '#d55e00', '#cc79a7', '#56b4e9', '#f0e442', '#000000', '#999999', '#882255', '#44aa99', '#117733', '#332288', '#aa4499', '#ddcc77', '#88ccee'],
        'pastel' => ['#8dd3c7', '#bebada', '#fb8072', '#80b1d3', '#fdb462', '#b3de69', '#fccde5', '#bc80bd', '#ccebc5', '#ffed6f', '#a6cee3', '#fdbf6f', '#cab2d6', '#b2df8a', '#fb9a99', '#d9d9d9'],
        'earth' => ['#7f2704', '#d94801', '#fd8d3c', '#8c510a', '#bf812d', '#dfc27d', '#543005', '#b35806', '#e08214', '#fdb863', '#c51b7d', '#de77ae', '#7b3294', '#a63603', '#f16913', '#fdae6b'],
        'greens' => ['#0b2e1c', '#1f5135', '#357f55', '#56a978', '#83c99e', '#b7e2c6', '#14402a', '#2a6a46', '#439566', '#6bbb8b', '#9dd6b2', '#cfeddb', '#0f3d26', '#4a8d62', '#a3cfb3', '#e1f4e8'],
    ];

    /** Colonnes qu'on peut remplir en masse. */
    protected $fillable = ['palette', 'outcome_color', 'title', 'description', 'sections', 'chart_types', 'chart_titles', 'updated_by'];

    /**
     * Les colonnes JSON sont converties en tableaux PHP.
     *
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
     * Les réglages enregistrés, ou les valeurs par défaut s'il n'y en a pas encore.
     */
    public static function current(): self
    {
        return self::query()->first() ?? new self(self::defaults());
    }

    /**
     * Valeurs par défaut : palette institutionnelle, aboutissements en rouge foncé, tous les blocs exportés,
     * premier type de graphique de chaque nature.
     *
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

    /** Vrai si le bloc de la page Statistiques est inclus dans l'export PDF. */
    public function exports(string $section): bool
    {
        return (bool) ($this->sections[$section] ?? true);
    }

    /** Type de graphique d'un bloc ; si la valeur enregistrée n'est plus valable, celui par défaut de sa nature. */
    public function chartType(string $section): string
    {
        $types = self::CHART_TYPES[self::SECTIONS[$section]];
        $type = $this->chart_types[$section] ?? null;

        return in_array($type, $types, true) ? $type : $types[0];
    }

    /**
     * Les couleurs de la palette choisie (palette institutionnelle si la clé est inconnue).
     *
     * @return list<string>
     */
    public function colors(): array
    {
        return self::PALETTES[$this->palette] ?? self::PALETTES['institutional'];
    }

    /** Titre par défaut du graphique de chaque bloc, sous forme de clé de traduction. */
    public const CHART_TITLES = [
        'share-chamber' => 'Breakdown of the complaints received by the chambers',
        'share-regional_court' => 'Breakdown of the complaints received by the regional courts of accounts',
        'outcomes-chamber' => 'Outcomes of the complaints received by the chambers',
        'outcomes-regional_court' => 'Outcomes of the complaints received by the regional courts of accounts',
    ];

    /** Titre affiché au-dessus du graphique d'un bloc : le titre personnalisé de la langue, sinon celui par défaut. */
    public function chartTitle(string $section, ?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        return $this->chart_titles[$section][$locale] ?? __(self::CHART_TITLES[$section], [], $locale);
    }

    /**
     * L'administrateur qui a modifié les réglages en dernier.
     *
     * @return BelongsTo<User, $this>
     */
    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
