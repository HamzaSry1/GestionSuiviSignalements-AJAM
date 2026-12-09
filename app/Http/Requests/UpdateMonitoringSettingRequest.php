<?php

namespace App\Http\Requests;

use App\Models\MonitoringSetting;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMonitoringSettingRequest extends FormRequest
{
    /**
     * The route is already guarded by can:access-admin.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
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
