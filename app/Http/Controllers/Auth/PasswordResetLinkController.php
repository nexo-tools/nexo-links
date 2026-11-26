<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\NexoSso\NexoAuthMode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PasswordResetLinkController extends Controller
{
    /**
     * Display the password reset link request view.
     */
    public function create(): View
    {
        return view('auth.forgot-password');
    }

    /**
     * Handle an incoming password reset link request.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        // Transition (NEXO_AUTH_MODE): an account already linked to Nexo ID
        // recovers its access there, so no local reset link goes out — and the
        // answer is the one a sent link gets, so the form still tells nobody
        // which accounts are linked.
        if (NexoAuthMode::refusesPasswordFor($this->linkedSub((string) $request->input('email')))) {
            return back()->with('status', __(Password::RESET_LINK_SENT));
        }

        // We will send the password reset link to this user. Once we have attempted
        // to send the link, we will examine the response then see the message we
        // need to show to the user. Finally, we'll send out a proper response.
        $status = Password::sendResetLink(
            $request->only('email')
        );

        return $status == Password::RESET_LINK_SENT
                    ? back()->with('status', __($status))
                    : back()->withInput($request->only('email'))
                        ->withErrors(['email' => __($status)]);
    }

    /** The Nexo ID an account with this email is linked to, if any. */
    private function linkedSub(string $email): ?string
    {
        $sub = User::query()->where('email', $email)->value('nexo_id_sub');

        return is_string($sub) ? $sub : null;
    }
}
