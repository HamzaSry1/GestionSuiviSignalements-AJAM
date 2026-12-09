<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps accounts that an administrator has not approved yet away from the application.
 */
class EnsureUserIsApproved
{
    /**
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
