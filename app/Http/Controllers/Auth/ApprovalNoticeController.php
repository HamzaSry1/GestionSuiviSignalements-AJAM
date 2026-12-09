<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Page shown to a new account until an administrator approves it.
 */
class ApprovalNoticeController extends Controller
{
    public function __invoke(Request $request): RedirectResponse|View
    {
        return $request->user()->isApproved()
            ? redirect()->route('dashboard')
            : view('auth.pending-approval');
    }
}
