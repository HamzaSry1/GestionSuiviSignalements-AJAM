<?php

namespace App\Http\Requests;

use App\Models\MonitoringSetting;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation du panneau « Contrôle » de la page Monitoring : marche/arrêt, sections, rafraîchissement,
 * durée de conservation et seuils de lenteur.
 *
 * @author Hamza SRAIDI
 */
class UpdateMonitoringSettingRequest extends FormRequest
{
    /**
     * La route est déjà réservée aux administrateurs (can:access-admin).
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Valeurs acceptées : sections connues, intervalle parmi les choix proposés, conservation de 1 à 365 jours,
     * seuils de lenteur dans des bornes raisonnables.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'enabled' => ['boolean'],
            'sections' => ['nullable', 'array'],
            'sections.*' => [Rule::in(MonitoringSetting::SECTIONS)],
            'refresh_seconds' => ['required', 'integer', Rule::in(MonitoringSetting::REFRESH_CHOICES)],
            'retention_days' => ['required', 'integer', 'between:1,365'],
            'slow_request_ms' => ['required', 'integer', 'between:50,60000'],
            'slow_query_ms' => ['required', 'integer', 'between:5,60000'],
        ];
    }

    /**
     * Les réglages prêts à enregistrer. Les cases cochées arrivent sous forme de liste ; on les transforme
     * en tableau « section => activée ou non » qui contient toujours les cinq sections.
     *
     * @return array{enabled: bool, sections: array<string, bool>, refresh_seconds: int, retention_days: int, slow_request_ms: int, slow_query_ms: int}
     */
    public function settings(): array
    {
        $shown = $this->validated('sections') ?? [];

        return [
            'enabled' => $this->boolean('enabled'),
            'sections' => array_combine(MonitoringSetting::SECTIONS, array_map(
                fn (string $section): bool => in_array($section, $shown, true),
                MonitoringSetting::SECTIONS,
            )),
            'refresh_seconds' => (int) $this->validated('refresh_seconds'),
            'retention_days' => (int) $this->validated('retention_days'),
            'slow_request_ms' => (int) $this->validated('slow_request_ms'),
            'slow_query_ms' => (int) $this->validated('slow_query_ms'),
        ];
    }
}
