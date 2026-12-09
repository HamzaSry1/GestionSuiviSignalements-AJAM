<?php

namespace App\Http\Requests;

use App\Models\SpreadsheetSubmission;
use App\Services\SpreadsheetSubmissionService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class SubmitSpreadsheetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', [SpreadsheetSubmission::class, $this->route('spreadsheet')]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }

    /**
     * An empty sheet cannot be sent to the administration.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if (! SpreadsheetSubmissionService::hasContent($this->route('spreadsheet')->cells)) {
                    $validator->errors()->add('cells', __('The spreadsheet is empty: fill it in before submitting it.'));
                }
            },
        ];
    }
}
