<?php

namespace App\Modules\Auth\Http\Controllers;

use App\Models\User;
use App\Modules\Workspace\Services\UserService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Date;
use Illuminate\View\View;

/** Users delete their own account, after a fresh confirmation. */
class DeleteAccountController
{
    public function show(Request $request, UserService $users): View
    {
        return view('account.delete', ['user' => $request->user(), 'canDelete' => $users->canDelete($request->user())]);
    }

    public function destroy(Request $request, UserService $users): RedirectResponse
    {
        $confirmedAt = (int) $request->session()->get('auth.password_confirmed_at', 0);
        if (Date::now()->unix() - $confirmedAt > (int) config('auth.password_timeout')) {
            return redirect()->route('account.delete');
        }

        $user = User::query()->findOrFail($request->user()->id);
        if (! $users->canDelete($user)) {
            return redirect()->route('account.delete');
        }

        $users->delete($user);

        // Not Auth::logout(): it would save a new remember token for the deleted user.
        Auth::guard('web')->logoutCurrentDevice();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', __('Your account has been deleted.'));
    }
}
