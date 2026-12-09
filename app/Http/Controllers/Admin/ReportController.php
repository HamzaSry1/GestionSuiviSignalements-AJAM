<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ReportFilterRequest;
use App\Models\ReportSetting;
use App\Services\ReportStatisticsService;
use Illuminate\View\View;

/**
 * Page « Statistiques » des signalements soumis, par chambre et par cour régionale, et son export PDF.
 *
 * Les chiffres sont calculés par ReportStatisticsService ; l'apparence (palette, types de graphiques,
 * blocs exportés) vient des réglages de la page Paramétrage. Routes réservées aux administrateurs.
 *
 * @author Hamza SRAIDI
 */
class ReportController extends Controller
{
    /**
     * Page des statistiques, avec ses graphiques et le filtre par année.
     */
    public function index(ReportFilterRequest $request, ReportStatisticsService $reports): View
    {
        return view('admin.reports', $this->data($request, $reports));
    }

    /**
     * Version imprimable mise en page pour « Enregistrer au format PDF » du navigateur (format A4),
     * selon les réglages du Paramétrage. Avec ?autoprint=1, la fenêtre d'impression s'ouvre toute seule.
     */
    public function print(ReportFilterRequest $request, ReportStatisticsService $reports): View
    {
        return view('admin.reports-print', $this->data($request, $reports));
    }

    /**
     * Données communes aux deux pages : statistiques de l'année choisie et réglages d'affichage.
     *
     * @return array{report: array<string, mixed>, year: ?int, settings: ReportSetting}
     */
    private function data(ReportFilterRequest $request, ReportStatisticsService $reports): array
    {
        $year = $request->year();

        return [
            'report' => $reports->report($year),
            'year' => $year,
            'settings' => ReportSetting::current(),
        ];
    }
}
