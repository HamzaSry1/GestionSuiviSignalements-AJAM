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
 * Page « Utilisateurs » de l'administration : liste des comptes et rattachement de chacun à une cour régionale ou à une chambre. Routes réservées aux administrateurs.
 *
 * @author Hamza SRAIDI
 */
class UserController extends Controller
{
    /**
     * Liste paginée des comptes (25 par page), avec filtres : par unité ou sans unité.
     */
    public function index(Request $request): View
    {
        $unitId = $request->integer('unit') ?: null;

        $users = User::query()
            ->with('organizationUnit')
            ->withCount('spreadsheets')
            ->when($unitId, fn ($query) => $query->where('organization_unit_id', $unitId))
            ->when($request->boolean('unassigned'), fn ($query) => $query->whereNull('organization_unit_id'))
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'units' => OrganizationUnit::query()->ordered()->get(),
            'unitId' => $unitId,
            'unassignedCount' => User::query()->where('is_admin', false)->whereNull('organization_unit_id')->count(),
        ]);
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
