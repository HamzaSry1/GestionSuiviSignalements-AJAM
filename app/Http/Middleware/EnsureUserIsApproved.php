<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Tient à l'écart de l'application les comptes qu'un administrateur n'a pas encore validés.
 *
 * Après l'inscription, un compte peut se connecter mais ne voit que la page d'attente. L'administrateur
 * le valide depuis la page Utilisateurs. Les administrateurs sont toujours considérés comme validés.
 * Ce middleware porte l'alias « approved » (bootstrap/app.php).
 *
 * @author Hamza SRAIDI
 */
class EnsureUserIsApproved
{
    /**
     * Laisse passer un compte validé ; sinon renvoie vers la page d'attente (ou une erreur 403 pour l'API).
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null && ! $user->isApproved()) {
            abort_if($request->expectsJson(), 403, __('Your account is waiting for an administrator\'s approval.'));

            return redirect()->route('approval.notice');
        }

        return $next($request);
    }
}
