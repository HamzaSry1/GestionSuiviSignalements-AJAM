<?php

namespace App\Http\Requests;

use App\Models\ReportSetting;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation de la page « Paramétrage » : palette, couleur des aboutissements, titre et description
 * du rapport, blocs exportés en PDF, type et titre de chaque graphique.
 *
 * @author Hamza SRAIDI
 */
class UpdateReportSettingRequest extends FormRequest
{
    /**
     * La route est déjà réservée aux administrateurs (can:access-admin).
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Règles : palette connue, couleur au format #rrggbb, sections connues, et pour chaque graphique
     * un type autorisé pour sa nature (part ou aboutissements). Les titres existent en français et en arabe.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = [
            'palette' => ['required', Rule::in(array_keys(ReportSetting::PALETTES))],
            'outcome_color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'title' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'sections' => ['nullable', 'array'],
            'sections.*' => [Rule::in(array_keys(ReportSetting::SECTIONS))],
            'chart_types' => ['required', 'array'],
            'chart_titles' => ['nullable', 'array'],
            'chart_titles.*.fr' => ['nullable', 'string', 'max:255'],
            'chart_titles.*.ar' => ['nullable', 'string', 'max:255'],
        ];
        foreach (array_filter(ReportSetting::SECTIONS) as $section => $kind) {
            $rules["chart_types.$section"] = ['required', Rule::in(ReportSetting::CHART_TYPES[$kind])];
        }

        return $rules;
    }

    /**
     * Les réglages prêts à enregistrer : couleur en minuscules, chaque section présente avec vrai ou faux,
     * types gardés seulement pour les sections qui ont un graphique, titres FR/AR pour chaque graphique.
     *
     * @return array{palette: string, outcome_color: string, title: ?string, description: ?string, sections: array<string, bool>, chart_types: array<string, string>, chart_titles: array<string, array{fr: ?string, ar: ?string}>}
     */
    public function settings(): array
    {
        $exported = $this->validated('sections') ?? [];

        return [
            'palette' => $this->validated('palette'),
            'outcome_color' => strtolower($this->validated('outcome_color')),
            'title' => $this->validated('title'),
            'description' => $this->validated('description'),
            'sections' => array_map(fn (string $section): bool => in_array($section, $exported, true), array_combine(array_keys(ReportSetting::SECTIONS), array_keys(ReportSetting::SECTIONS))),
            'chart_types' => array_intersect_key($this->validated('chart_types'), array_filter(ReportSetting::SECTIONS)),
            'chart_titles' => array_map(
                fn (string $section): array => [
                    'fr' => $this->validated("chart_titles.$section.fr"),
                    'ar' => $this->validated("chart_titles.$section.ar"),
                ],
                array_combine(array_keys(ReportSetting::CHART_TITLES), array_keys(ReportSetting::CHART_TITLES)),
            ),
        ];
    }
}
