<?php

// H-nexolinks-04 (2026-11-24): "Profile" treated a Nexo ID account as a local
// one — "Current password" for a password the person never had, an email that
// could drift from Nexo ID's, a deletion gated on that password, and no way to
// the Nexo ID account. A linked account now sees its data read-only with a link
// to "Your Nexo ID account", deletes by typing its page's address, and gets its
// name and email refreshed from Nexo ID on every sign-in.

use App\Models\Page;
use App\Models\User;
use App\Services\NexoSso\NexoSsoUserResolver;

beforeEach(function (): void {
    config([
        'nexo-sso.enabled' => true,
        'nexo-sso.issuer' => 'https://nexoid.test',
        'nexo-sso.client_id' => '11111111-2222-3333-4444-555555555555',
    ]);
});

function linkedAccount(string $username = 'linked-page'): User
{
    $user = User::factory()->create(['name' => 'Cuenta Unida', 'email' => 'linked@example.com']);
    $user->forceFill(['nexo_id_sub' => 'sub-linked'])->save();
    Page::factory()->create(['user_id' => $user->id, 'username' => $username]);

    return $user->fresh();
}

test('a Nexo ID account sees no password fields and a link to its Nexo ID account', function () {
    $user = linkedAccount();

    $this->actingAs($user)->get('/profile')
        ->assertOk()
        ->assertSee('data-nexo-id-account', false)
        ->assertSee('Your Nexo ID account')
        ->assertSee('href="https://nexoid.test/profile"', false)
        ->assertSee('Cuenta Unida')
        ->assertSee('linked@example.com')
        ->assertDontSee('Current Password')
        ->assertDontSee('name="current_password"', false)
        ->assertDontSee('name="password"', false)
        ->assertDontSee(route('password.update'))
        // Read-only: no profile form either.
        ->assertDontSee('name="email"', false)
        ->assertDontSee('name="name"', false)
        // Deletion is confirmed with the page's address.
        ->assertSee('name="confirmation"', false)
        ->assertSee('linked-page');
});

test('a local account keeps its password and profile forms', function () {
    $user = User::factory()->create();
    Page::factory()->create(['user_id' => $user->id]);

    $this->actingAs($user)->get('/profile')
        ->assertOk()
        ->assertSee('name="current_password"', false)
        ->assertSee('name="email"', false)
        ->assertSee('name="password"', false)
        ->assertDontSee('data-nexo-id-account', false);
});

test('a linked account on an instance without SSO manages itself locally', function () {
    config(['nexo-sso.enabled' => false]);
    $user = linkedAccount();

    // Standalone: there is no Nexo ID to send the person to.
    $this->actingAs($user)->get('/profile')
        ->assertOk()
        ->assertSee('name="current_password"', false)
        ->assertDontSee('data-nexo-id-account', false);
});

test('a Nexo ID account cannot change its name, email or password here', function () {
    $user = linkedAccount();

    $this->actingAs($user)
        ->patch('/profile', ['name' => 'Otro', 'email' => 'other@example.com'])
        ->assertForbidden();

    $this->actingAs($user)
        ->put('/password', ['current_password' => 'password', 'password' => 'new-password-123', 'password_confirmation' => 'new-password-123'])
        ->assertForbidden();

    $fresh = $user->fresh();
    expect($fresh->name)->toBe('Cuenta Unida')
        ->and($fresh->email)->toBe('linked@example.com');
});

test('a Nexo ID account deletes itself by typing its page address', function () {
    $user = linkedAccount('my-handle');

    $this->actingAs($user)
        ->from('/profile')
        ->delete('/profile', ['confirmation' => 'not-it'])
        ->assertSessionHasErrorsIn('userDeletion', 'confirmation')
        ->assertRedirect('/profile');
    expect($user->fresh())->not->toBeNull();

    $this->actingAs($user)
        ->delete('/profile', ['confirmation' => ' My-Handle '])
        ->assertSessionHasNoErrors()
        ->assertRedirect('/');

    $this->assertGuest();
    expect($user->fresh())->toBeNull()
        ->and(Page::query()->where('username', 'my-handle')->exists())->toBeFalse();
});

test('a local account still confirms the deletion with its password', function () {
    $user = User::factory()->create();
    Page::factory()->create(['user_id' => $user->id, 'username' => 'local-one']);

    $this->actingAs($user)
        ->from('/profile')
        ->delete('/profile', ['confirmation' => 'local-one'])
        ->assertSessionHasErrorsIn('userDeletion', 'password');

    expect($user->fresh())->not->toBeNull();
});

test('signing in with Nexo ID brings back the name and email from Nexo ID', function () {
    $user = linkedAccount();

    app(NexoSsoUserResolver::class)->resolve([
        'sub' => 'sub-linked', 'email' => 'renamed@example.com', 'email_verified' => true, 'name' => 'Nombre Nuevo',
    ]);

    $fresh = $user->fresh();
    expect($fresh->name)->toBe('Nombre Nuevo')
        ->and($fresh->email)->toBe('renamed@example.com')
        ->and($fresh->email_verified_at)->not->toBeNull();
});

test('the email only follows Nexo ID when it is verified and nobody else here has it', function () {
    $user = linkedAccount();
    User::factory()->create(['email' => 'taken@example.com']);
    $resolver = app(NexoSsoUserResolver::class);

    $resolver->resolve(['sub' => 'sub-linked', 'email' => 'unverified@example.com', 'email_verified' => false, 'name' => 'Cuenta Unida']);
    expect($user->fresh()->email)->toBe('linked@example.com');

    $resolver->resolve(['sub' => 'sub-linked', 'email' => 'taken@example.com', 'email_verified' => true, 'name' => 'Cuenta Unida']);
    expect($user->fresh()->email)->toBe('linked@example.com');

    // A missing name claim does not blank the local one.
    $resolver->resolve(['sub' => 'sub-linked', 'email' => 'linked@example.com', 'email_verified' => true]);
    expect($user->fresh()->name)->toBe('Cuenta Unida');
});

test('the profile copy uses the same tuteo as the rest of the panel', function () {
    $user = User::factory()->create();
    Page::factory()->create(['user_id' => $user->id]);

    $html = $this->actingAs($user)->get('/profile?lang=es')
        ->assertOk()
        ->assertSee('Información del perfil')
        ->assertSee('Actualiza el nombre y el correo de tu cuenta.')
        ->getContent();

    // laravel-lang ships these in usted ("Actualice", "Asegúrese", "su cuenta").
    expect($html)->not->toMatch('/\b(Actualice|Asegúrese|Haga clic|descargue|desee|su cuenta|Su dirección)\b/u');
});
