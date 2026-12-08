<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSpreadsheetRequest;
use App\Http\Requests\UpdateSpreadsheetRequest;
use App\Http\Resources\SpreadsheetResource;
use App\Models\Spreadsheet;
use App\Services\SpreadsheetService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class SpreadsheetController extends Controller
{
    public function __construct(private readonly SpreadsheetService $service) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Spreadsheet::class);

        return SpreadsheetResource::collection($this->service->listFor($request->user()));
    }

    public function store(StoreSpreadsheetRequest $request): SpreadsheetResource
    {
        $spreadsheet = $this->service->createForYear(
            $request->user(),
            $request->integer('year'),
            $request->validated('title'),
        );

        return new SpreadsheetResource($spreadsheet);
    }

    public function show(Spreadsheet $spreadsheet): SpreadsheetResource
    {
        Gate::authorize('view', $spreadsheet);

        return new SpreadsheetResource($spreadsheet);
    }

    public function update(UpdateSpreadsheetRequest $request, Spreadsheet $spreadsheet): SpreadsheetResource
    {
        return new SpreadsheetResource($this->service->update($spreadsheet, $request->validated()));
    }

    public function destroy(Spreadsheet $spreadsheet): Response
    {
        Gate::authorize('delete', $spreadsheet);

        $this->service->delete($spreadsheet);

        return response()->noContent();
    }
}
