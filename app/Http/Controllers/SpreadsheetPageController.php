<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSpreadsheetRequest;
use App\Services\SpreadsheetService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Server-rendered pages. The grid itself loads and saves through the JSON API.
 */
class SpreadsheetPageController extends Controller
{
    public function __construct(private readonly SpreadsheetService $service) {}

    public function index(Request $request): View
    {
        return view('spreadsheets.index', [
            'spreadsheets' => $this->service->listFor($request->user()),
            'suggestedYear' => (int) now()->year,
        ]);
    }

    public function store(StoreSpreadsheetRequest $request): RedirectResponse
    {
        $spreadsheet = $this->service->createForYear(
            $request->user(),
            $request->integer('year'),
            $request->validated('title'),
        );

        return redirect()->route('spreadsheets.show', $spreadsheet->year);
    }

    public function show(Request $request, int $year): View
    {
        $spreadsheet = $this->service->findForYear($request->user(), $year);

        abort_if($spreadsheet === null, 404);

        return view('spreadsheets.show', ['spreadsheet' => $spreadsheet]);
    }
}
