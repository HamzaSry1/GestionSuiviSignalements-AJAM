<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SubmitSpreadsheetRequest;
use App\Http\Resources\SpreadsheetSubmissionResource;
use App\Models\Spreadsheet;
use App\Models\SpreadsheetSubmission;
use App\Services\SpreadsheetSubmissionService;
use Illuminate\Support\Facades\Gate;

/**
 * API de soumission des tableaux à l'administration (bouton « Soumettre » du tableur).
 *
 * Le contrôleur reste mince : la soumission elle-même (copie de la grille, extraction des
 * signalements, notification des administrateurs) est faite par SpreadsheetSubmissionService.
 *
 * @author Hamza SRAIDI
 */
class SpreadsheetSubmissionController extends Controller
{
    public function __construct(private readonly SpreadsheetSubmissionService $service) {}

    /**
     * Envoie l'état actuel du tableau à l'administration, sous forme d'une nouvelle version figée.
     * Le droit de soumettre est vérifié par SubmitSpreadsheetRequest (seul le propriétaire peut).
     */
    public function store(SubmitSpreadsheetRequest $request, Spreadsheet $spreadsheet): SpreadsheetSubmissionResource
    {
        return new SpreadsheetSubmissionResource($this->service->submit($spreadsheet));
    }

    /**
     * Renvoie une version soumise : visible par les administrateurs et par son auteur seulement.
     */
    public function show(SpreadsheetSubmission $submission): SpreadsheetSubmissionResource
    {
        Gate::authorize('view', $submission);

        return new SpreadsheetSubmissionResource($submission->load('user:id,name'));
    }
}
