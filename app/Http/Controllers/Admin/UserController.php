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
 * Lets administrators see users and assign each one to a regional court or
 * a chamber (routes guarded by can:access-admin).
 */
class UserController extends Controller
{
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
     * Approve a new account, which may then use the application with the unit it chose.
     */
    public function approve(User $user): RedirectResponse
    {
        if (! $user->isApproved()) {
            $user->forceFill(['approved_at' => now()])->save();
        }

        return back()->with('status', __(':name can now use the application.', ['name' => $user->name]));
    }

    public function update(UpdateUserOrganizationUnitRequest $request, User $user): RedirectResponse
    {
        $user->forceFill(['organization_unit_id' => $request->integer('organization_unit_id')])->save();

        return back()->with('status', __(':name now belongs to :unit.', [
            'name' => $user->name,
            'unit' => $user->organizationUnit->name,
        ]));
    }
}
