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

/**
 * API REST des tableaux (/api/v1/spreadsheets), appelée par le tableur JavaScript.
 *
 * C'est elle qui reçoit l'enregistrement automatique de la grille. Chaque action vérifie que
 * l'utilisateur est bien le propriétaire du tableau (SpreadsheetPolicy) ; le travail réel est
 * délégué à SpreadsheetService.
 *
 * @author Hamza SRAIDI
 */
class SpreadsheetController extends Controller
{
    public function __construct(private readonly SpreadsheetService $service) {}

    /**
     * Liste des tableaux de l'utilisateur connecté (sans le contenu des grilles).
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Spreadsheet::class);

        return SpreadsheetResource::collection($this->service->listFor($request->user()));
    }

    /**
     * Crée le tableau d'une année, avec la grille vide du modèle.
     */
    public function store(StoreSpreadsheetRequest $request): SpreadsheetResource
    {
        $spreadsheet = $this->service->createForYear(
            $request->user(),
            $request->integer('year'),
            $request->validated('title'),
        );

        return new SpreadsheetResource($spreadsheet);
    }

    /**
     * Renvoie un tableau avec sa grille et sa mise en forme.
     */
    public function show(Spreadsheet $spreadsheet): SpreadsheetResource
    {
        Gate::authorize('view', $spreadsheet);

        return new SpreadsheetResource($spreadsheet);
    }

    /**
     * Enregistre les modifications de la grille (appelée par l'enregistrement automatique).
     */
    public function update(UpdateSpreadsheetRequest $request, Spreadsheet $spreadsheet): SpreadsheetResource
    {
        return new SpreadsheetResource($this->service->update($spreadsheet, $request->validated()));
    }

    /**
     * Supprime un tableau ; répond « 204 No Content ».
     */
    public function destroy(Spreadsheet $spreadsheet): Response
    {
        Gate::authorize('delete', $spreadsheet);

        $this->service->delete($spreadsheet);

        return response()->noContent();
    }
}
