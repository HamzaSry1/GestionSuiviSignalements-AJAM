<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Page d'attente affichée à un nouveau compte tant qu'un administrateur ne l'a pas validé.
 *
 * Le middleware EnsureUserIsApproved renvoie ici tout compte non validé. Dès que le compte est
 * validé, cette même adresse redirige vers le tableau de bord : l'utilisateur n'a qu'à recharger.
 *
 * @author Hamza SRAIDI
 */
class ApprovalNoticeController extends Controller
{
    /**
     * Tableau de bord si le compte est validé, sinon la page d'attente.
     */
    public function __invoke(Request $request): RedirectResponse|View
    {
        return $request->user()->isApproved()
            ? redirect()->route('dashboard')
            : view('auth.pending-approval');
    }
}
