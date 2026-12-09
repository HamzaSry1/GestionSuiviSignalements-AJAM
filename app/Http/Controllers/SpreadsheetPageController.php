<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSpreadsheetRequest;
use App\Http\Requests\UpdateSpreadsheetRequest;
use App\Models\Report;
use App\Models\Spreadsheet;
use App\Models\SpreadsheetSubmission;
use App\Models\User;
use App\Services\SpreadsheetService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Pages HTML des tableaux annuels de l'utilisateur : tableau de bord, ouverture, création, renommage, suppression.
 *
 * Ces pages sont rendues par le serveur (Blade). La grille elle-même est chargée et enregistrée
 * par le tableur JavaScript via l'API JSON (Api\SpreadsheetController).
 *
 * @author Hamza SRAIDI
 */
class SpreadsheetPageController extends Controller
{
    public function __construct(private readonly SpreadsheetService $service) {}

    /**
     * Tableau de bord : les tableaux de l'utilisateur, un par année, avec l'année proposée pour le
     * prochain. Les administrateurs voient à la place leur page d'accueil.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        if ($user->can('access-admin')) {
            return $this->adminHome($user);
        }

        $spreadsheets = $this->service->listFor($user);

        return view('spreadsheets.index', [
            'spreadsheets' => $spreadsheets,
            'suggestedYear' => $this->firstFreeYear($spreadsheets->pluck('year')->all()),
        ]);
    }

    /**
     * Crée le tableau d'une année puis l'ouvre.
     */
    public function store(StoreSpreadsheetRequest $request): RedirectResponse
    {
        $spreadsheet = $this->service->createForYear(
            $request->user(),
            $request->integer('year'),
            $request->validated('title'),
        );

        return redirect()->route('spreadsheets.show', $spreadsheet->year);
    }

    /**
     * Ouvre le tableur sur le tableau de l'année demandée (404 si l'utilisateur n'en a pas).
     * La recherche se fait parmi ses propres tableaux : impossible d'ouvrir celui d'un autre.
     */
    public function show(Request $request, int $year): View
    {
        $spreadsheet = $this->service->findForYear($request->user(), $year);

        abort_if($spreadsheet === null, 404);

        return view('spreadsheets.show', ['spreadsheet' => $spreadsheet]);
    }

    /**
     * Renomme un tableau (la grille, elle, est enregistrée par l'API).
     */
    public function update(UpdateSpreadsheetRequest $request, Spreadsheet $spreadsheet): RedirectResponse
    {
        $this->service->update($spreadsheet, $request->safe()->only('title'));

        return redirect()->route('dashboard')->with('status', __('Spreadsheet renamed.'));
    }

    /**
     * Supprime un tableau de l'utilisateur, puis revient au tableau de bord.
     */
    public function destroy(Spreadsheet $spreadsheet): RedirectResponse
    {
        Gate::authorize('delete', $spreadsheet);

        $this->service->delete($spreadsheet);

        return redirect()->route('dashboard')->with('status', __('Spreadsheet deleted.'));
    }

    /**
     * Page d'accueil des administrateurs, avec un chiffre sur chaque carte d'accès rapide
     * (soumissions non lues, soumissions, utilisateurs, signalements).
     */
    private function adminHome(User $user): View
    {
        return view('admin.home', [
            'user' => $user,
            'unread' => $user->unreadNotifications()->count(),
            'submissions' => SpreadsheetSubmission::query()->count(),
            'users' => User::query()->count(),
            'reports' => Report::query()->current()->count(),
        ]);
    }

    /**
     * La première année, à partir de l'année en cours, qui n'a pas encore de tableau
     * (proposée par défaut dans le formulaire de création).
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
