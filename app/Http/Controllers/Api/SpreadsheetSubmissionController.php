<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SubmitSpreadsheetRequest;
use App\Http\Resources\SpreadsheetSubmissionResource;
use App\Models\Spreadsheet;
use App\Models\SpreadsheetSubmission;
use App\Services\SpreadsheetSubmissionService;
use Illuminate\Support\Facades\Gate;

class SpreadsheetSubmissionController extends Controller
{
    public function __construct(private readonly SpreadsheetSubmissionService $service) {}

    /**
     * Send the current state of the spreadsheet to the administration.
     */
    public function store(SubmitSpreadsheetRequest $request, Spreadsheet $spreadsheet): SpreadsheetSubmissionResource
    {
        return new SpreadsheetSubmissionResource($this->service->submit($spreadsheet));
    }

    public function show(SpreadsheetSubmission $submission): SpreadsheetSubmissionResource
    {
        Gate::authorize('view', $submission);

        return new SpreadsheetSubmissionResource($submission->load('user:id,name'));
    }
}
