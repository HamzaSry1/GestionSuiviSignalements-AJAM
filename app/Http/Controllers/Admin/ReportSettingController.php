<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateReportSettingRequest;
use App\Models\ReportSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Page « Paramétrage » : apparence des statistiques et contenu de leur export PDF.
 *
 * Les réglages (palette, couleur des aboutissements, titre et description du PDF, blocs exportés,
 * type et titre de chaque graphique) tiennent sur une seule ligne de la table report_settings.
 * Routes réservées aux administrateurs (can:access-admin).
 *
 * @author Hamza SRAIDI
 */
class ReportSettingController extends Controller
{
    /**
     * Affiche le formulaire, rempli avec les réglages enregistrés (ou les valeurs par défaut).
     */
    public function edit(): View
    {
        return view('admin.report-settings', ['settings' => ReportSetting::current()]);
    }

    /**
     * Enregistre les réglages validés par UpdateReportSettingRequest et note qui les a modifiés.
     * La ligne est créée au premier enregistrement, puis mise à jour les fois suivantes.
     */
    public function update(UpdateReportSettingRequest $request): RedirectResponse
    {
        $settings = ReportSetting::query()->first() ?? new ReportSetting;
        $settings->fill([...$request->settings(), 'updated_by' => $request->user()->id])->save();

        return to_route('admin.settings.edit')->with('status', 'report-settings-saved');
    }
}
