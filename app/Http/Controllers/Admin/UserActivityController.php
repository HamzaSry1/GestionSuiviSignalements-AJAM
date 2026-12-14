<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserActivityAction;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\UserActivity;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Page « Journal des utilisateurs » de l'administration : qui s'est connecté ou déconnecté, qui a créé
 * ou soumis un tableau, et les connexions refusées. Route réservée aux administrateurs.
 *
 * @author Hamza SRAIDI
 */
class UserActivityController extends Controller
{
    /**
     * Journal paginé (50 lignes par page), plus récent en premier, filtrable par utilisateur et par action.
     */
    public function __invoke(Request $request): View
    {
        $userId = $request->integer('user') ?: null;
        $action = UserActivityAction::tryFrom((string) $request->query('action'));

        $activities = UserActivity::query()
            ->with('user.organizationUnit')
            ->when($userId, fn ($query) => $query->where('user_id', $userId))
            ->when($action, fn ($query) => $query->where('action', $action))
            ->latest('created_at')
            ->latest('id')
            ->paginate(50)
            ->withQueryString();

        return view('admin.activity', [
            'activities' => $activities,
            'users' => User::query()->orderBy('name')->get(['id', 'name']),
            'userId' => $userId,
            'action' => $action,
        ]);
    }
}
