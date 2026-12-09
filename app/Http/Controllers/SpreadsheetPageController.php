<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSpreadsheetRequest;
use App\Http\Requests\UpdateSpreadsheetRequest;
use App\Models\Spreadsheet;
use App\Services\SpreadsheetService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Server-rendered pages. The grid itself loads and saves through the JSON API.
 */
class SpreadsheetPageController extends Controller
{
    public function __construct(private readonly SpreadsheetService $service) {}

    /**
     * The user's dashboard: their spreadsheets, one per year.
     */
    public function index(Request $request): View
    {
        $spreadsheets = $this->service->listFor($request->user());

        return view('spreadsheets.index', [
            'spreadsheets' => $spreadsheets,
            'suggestedYear' => $this->firstFreeYear($spreadsheets->pluck('year')->all()),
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

    /**
     * Rename a spreadsheet (the grid is saved through the API).
     */
    public function update(UpdateSpreadsheetRequest $request, Spreadsheet $spreadsheet): RedirectResponse
    {
        $this->service->update($spreadsheet, $request->safe()->only('title'));

        return redirect()->route('dashboard')->with('status', __('Spreadsheet renamed.'));
    }

    public function destroy(Spreadsheet $spreadsheet): RedirectResponse
    {
        Gate::authorize('delete', $spreadsheet);

        $this->service->delete($spreadsheet);

        return redirect()->route('dashboard')->with('status', __('Spreadsheet deleted.'));
    }

    /**
     * The first year from the current one that has no spreadsheet yet.
     *
     * @param  array<int, int>  $usedYears
     */
    private function firstFreeYear(array $usedYears): int
    {
        $year = (int) now()->year;

        while (in_array($year, $usedYears, true)) {
            $year++;
        }

        return $year;
    }
}
