<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Period of the report statistics: a spreadsheet year and/or a range of reception dates.
 */
class ReportFilterRequest extends FormRequest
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
            'year' => ['nullable', 'integer', 'between:2000,2100'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ];
    }

    /**
     * @return array{year: ?int, from: ?string, to: ?string}
     */
    public function filters(): array
    {
        return [
            'year' => $this->integer('year') ?: null,
            'from' => $this->validated('from'),
            'to' => $this->validated('to'),
        ];
    }
}
