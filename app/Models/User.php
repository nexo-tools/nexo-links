<?php

namespace App\Models;

use App\Notifications\ResetPasswordQueued;
use App\Notifications\VerifyEmailQueued;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Whether Nexo ID owns this account's identity: it is linked (`nexo_id_sub`)
     * and this instance signs in through Nexo ID. Name, email and password then
     * live there — this tool shows them, it does not edit them. A standalone
     * install (SSO off) has no Nexo ID to send anybody to, so the local account
     * management stays.
     */
    public function managedByNexoId(): bool
    {
        return $this->nexo_id_sub !== null && (bool) config('nexo-sso.enabled');
    }

    /**
     * @return HasOne<Page, $this>
     */
    public function page(): HasOne
    {
        return $this->hasOne(Page::class);
    }

    /**
     * Both auth mails go out queued, in this product's template, with the
     * locale pinned at dispatch (family rules C2 and C3): the queue worker has
     * no request to read a language from.
     */
    public function sendPasswordResetNotification($token): void
    {
        $this->notify((new ResetPasswordQueued($token))->locale(app()->getLocale()));
    }

    public function sendEmailVerificationNotification(): void
    {
        $this->notify((new VerifyEmailQueued)->locale(app()->getLocale()));
    }
}
