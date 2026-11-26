<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use App\Services\NexoSso\NexoAuthMode;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ];
    }

    /**
     * Attempt to authenticate the request's credentials.
     *
     * @throws ValidationException
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        // This tool's own "remember me" is a credential Nexo ID can't revoke:
        // honoured in local mode only (nexo-sso-client, NEXO_AUTH_MODE). The
        // login view hides the checkbox with the same question; this is the guard.
        $remember = $this->boolean('remember') && NexoAuthMode::allowsRemember();

        // Transition: an account already linked to Nexo ID signs in there. The
        // callback only runs once the password matched, so the answer reveals
        // nothing to someone who doesn't know it.
        $linked = false;
        $signedIn = Auth::attemptWhen($this->only('email', 'password'), function (Authenticatable $user) use (&$linked): bool {
            $linked = $user instanceof User && NexoAuthMode::refusesPasswordFor($user->nexo_id_sub);

            return ! $linked;
        }, $remember);

        if ($linked) {
            throw ValidationException::withMessages([
                'email' => __('This account already signs in with Nexo ID.'),
            ]);
        }

        if (! $signedIn) {
            RateLimiter::hit($this->throttleKey());

            throw ValidationException::withMessages([
                'email' => trans('auth.failed'),
            ]);
        }

        RateLimiter::clear($this->throttleKey());
    }

    /**
     * Ensure the login request is not rate limited.
     *
     * @throws ValidationException
     */
    public function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        event(new Lockout($this));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'email' => trans('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    /**
     * Get the rate limiting throttle key for the request.
     */
    public function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->string('email')).'|'.$this->ip());
    }
}
