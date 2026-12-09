<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Year of the report statistics (all years when empty).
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
        ];
    }

    public function year(): ?int
    {
        return $this->integer('year') ?: null;
    }
}
