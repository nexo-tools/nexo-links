<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Mail\EmailChanged;
use App\Models\User;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        $user = $request->user();

        return view('profile.edit', [
            'user' => $user,
            'managedByNexoId' => $user->managedByNexoId(),
            'nexoIdAccountUrl' => config('nexo-sso.issuer').'/profile',
            'deletionPhrase' => $this->deletionPhrase($user),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $previousEmail = $request->user()->email;

        $request->user()->fill($request->validated());
        $emailChanged = $request->user()->isDirty('email');

        if ($emailChanged) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        if ($emailChanged) {
            // Two mails, on purpose. The new address gets the verification link
            // automatically: leaving the person to discover a "resend" button
            // while locked out of the dashboard was the old behaviour.
            $request->user()->sendEmailVerificationNotification();

            // And the OLD address hears about it, because changing the email is
            // how an account is stolen for good and its owner is the only one
            // who can notice — from the inbox that just stopped receiving.
            Mail::to($previousEmail)
                ->locale(app()->getLocale())
                ->queue(new EmailChanged($previousEmail, $request->user()->email));
        }

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->managedByNexoId()) {
            // There is no password here to type: the person confirms by writing
            // their page's address, which is deliberate and cannot be done by
            // accident (H-nexolinks-04).
            $phrase = $this->deletionPhrase($user);

            $request->validateWithBag('userDeletion', [
                'confirmation' => ['required', 'string', function (string $attribute, mixed $value, Closure $fail) use ($phrase): void {
                    if (! is_string($value) || mb_strtolower(trim($value)) !== $phrase) {
                        $fail('Type :phrase to confirm.')->translate(['phrase' => $phrase]);
                    }
                }],
            ]);
        } else {
            $request->validateWithBag('userDeletion', [
                'password' => ['required', 'current_password'],
            ]);
        }

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }

    /**
     * What a Nexo ID account types to confirm the deletion: its page's handle
     * (every account has one), or the email as a fallback.
     */
    private function deletionPhrase(User $user): string
    {
        return mb_strtolower($user->page->username ?? $user->email);
    }
}
