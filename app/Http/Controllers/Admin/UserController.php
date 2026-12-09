<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateUserOrganizationUnitRequest;
use App\Models\OrganizationUnit;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Page « Utilisateurs » de l'administration : liste des comptes, validation des nouveaux comptes
 * et rattachement de chacun à une cour régionale ou à une chambre. Routes réservées aux administrateurs.
 *
 * @author Hamza SRAIDI
 */
class UserController extends Controller
{
    /**
     * Liste paginée des comptes (25 par page), avec filtres : par unité, sans unité, en attente de validation.
     * Les comptes en attente sont affichés en premier pour être traités vite.
     */
    public function index(Request $request): View
    {
        $unitId = $request->integer('unit') ?: null;

        $users = User::query()
            ->with('organizationUnit')
            ->withCount('spreadsheets')
            ->when($unitId, fn ($query) => $query->where('organization_unit_id', $unitId))
            ->when($request->boolean('unassigned'), fn ($query) => $query->whereNull('organization_unit_id'))
            ->when($request->boolean('pending'), fn ($query) => $query->whereNull('approved_at')->where('is_admin', false))
            ->orderByRaw('approved_at is null and is_admin = 0 desc')
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'units' => OrganizationUnit::query()->ordered()->get(),
            'unitId' => $unitId,
            'pendingCount' => User::query()->whereNull('approved_at')->where('is_admin', false)->count(),
            'unassignedCount' => User::query()->where('is_admin', false)->whereNull('organization_unit_id')->count(),
        ]);
    }

    /**
     * Valide un nouveau compte : il peut dès lors utiliser l'application avec l'unité qu'il a choisie.
     */
    public function approve(User $user): RedirectResponse
    {
        if (! $user->isApproved()) {
            $user->forceFill(['approved_at' => now()])->save();
        }

        return back()->with('status', __(':name can now use the application.', ['name' => $user->name]));
    }

    /**
     * Change la chambre ou la cour d'un utilisateur.
     */
    public function update(UpdateUserOrganizationUnitRequest $request, User $user): RedirectResponse
    {
        $user->forceFill(['organization_unit_id' => $request->integer('organization_unit_id')])->save();

        return back()->with('status', __(':name now belongs to :unit.', [
            'name' => $user->name,
            'unit' => $user->organizationUnit->name,
        ]));
    }
}
