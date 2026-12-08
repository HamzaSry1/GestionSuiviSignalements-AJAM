<?php

namespace App\Http\Requests;

use App\Models\Spreadsheet;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSpreadsheetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Spreadsheet::class);
    }

    public function rules(): array
    {
        return [
            'year' => [
                'required', 'integer', 'between:1900,2100',
                Rule::unique('spreadsheets', 'year')->where('user_id', $this->user()->id),
            ],
            'title' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'year.unique' => __('You already have a spreadsheet for this year.'),
        ];
    }
}
