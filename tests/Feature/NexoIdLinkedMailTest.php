<?php

use App\Mail\NexoIdLinked;
use App\Models\User;
use App\Services\NexoSso\NexoSsoUserResolver;
use Illuminate\Support\Facades\Mail;

/*
 * The «Nexo ID was linked» mail says exactly the reference text of the
 * nexo-sso-client template (README, «The "Nexo ID was linked" mail»), the same
 * words Nexo Short sends. The strings are literal on purpose: a translation that
 * drifts from the reference fails here, not only a missing one.
 *
 * Only in local mode does the password keep working; in transition (Nexo Links
 * in production until 2027-01-31) and sso a linked account signs in with Nexo
 * ID alone, so the mail must never tell its owner to change a password that no
 * longer opens the account.
 */
const NEXO_ID_LINKED_REFERENCE = [
    'en' => [
        'subject' => 'Nexo ID was linked to your account',
        'body.local' => 'From now on you can sign in here with your Nexo ID. Your password keeps working — nothing else changed.',
        'body.nexo' => 'From now on you sign in here with your Nexo ID — nothing else changed.',
        'footer.local.email' => 'If you did not do this, change your password and write to us: Nexo ID confirmed that this email address is yours, so someone with access to it linked the account.',
        'footer.local.explicit' => 'If you did not do this, change your password and write to us: someone who knew your password signed in here and linked the account.',
        'footer.nexo.email' => 'If you did not do this, write to us: Nexo ID confirmed that this email address is yours, so someone with access to it linked the account.',
        'footer.nexo.explicit' => 'If you did not do this, write to us: someone who knew your password signed in here and linked the account.',
    ],
    'es' => [
        'subject' => 'Tu cuenta quedó unida a Nexo ID',
        'body.local' => 'Desde ahora puedes entrar aquí con tu Nexo ID. Tu contraseña sigue funcionando: no cambió nada más.',
        'body.nexo' => 'Desde ahora entras aquí con tu Nexo ID: no cambió nada más.',
        'footer.local.email' => 'Si no fuiste tú, cambia tu contraseña y escríbenos: Nexo ID confirmó que ese correo es tuyo, así que alguien con acceso a él unió la cuenta.',
        'footer.local.explicit' => 'Si no fuiste tú, cambia tu contraseña y escríbenos: alguien que conocía tu contraseña inició sesión aquí y unió la cuenta.',
        'footer.nexo.email' => 'Si no fuiste tú, escríbenos: Nexo ID confirmó que ese correo es tuyo, así que alguien con acceso a él unió la cuenta.',
        'footer.nexo.explicit' => 'Si no fuiste tú, escríbenos: alguien que conocía tu contraseña inició sesión aquí y unió la cuenta.',
    ],
    'pt' => [
        'subject' => 'O Nexo ID foi vinculado à sua conta',
        'body.local' => 'A partir de agora você pode entrar aqui com seu Nexo ID. Sua senha continua funcionando: nada mais mudou.',
        'body.nexo' => 'A partir de agora você entra aqui com seu Nexo ID: nada mais mudou.',
        'footer.local.email' => 'Se não foi você, troque sua senha e nos escreva: o Nexo ID confirmou que esse e-mail é seu, então alguém com acesso a ele vinculou a conta.',
        'footer.local.explicit' => 'Se não foi você, troque sua senha e nos escreva: alguém que sabia sua senha entrou aqui e vinculou a conta.',
        'footer.nexo.email' => 'Se não foi você, escreva para nós: o Nexo ID confirmou que esse e-mail é seu, então alguém com acesso a ele vinculou a conta.',
        'footer.nexo.explicit' => 'Se não foi você, escreva para nós: alguém que conhecia sua senha entrou aqui e vinculou a conta.',
    ],
];

function nexoIdLinkedMode(string $mode): void
{
    config([
        'nexo-sso.enabled' => true,
        'nexo-sso.issuer' => 'https://nexoid.test',
        'nexo-sso.auth_mode' => $mode,
        'nexo-sso.transition_until' => $mode === 'transition' ? now()->addMonth()->format('Y-m-d') : '',
    ]);
}

it('says the reference text in every mode, way and language', function (string $mode, string $how, string $locale) {
    nexoIdLinkedMode($mode);
    $user = User::factory()->create(['email' => 'ana@example.com']);
    $ref = NEXO_ID_LINKED_REFERENCE[$locale];
    $group = $mode === 'local' ? 'local' : 'nexo';
    $way = $how === NexoSsoUserResolver::EXPLICIT ? 'explicit' : 'email';

    $mail = (new NexoIdLinked($user, $how))->locale($locale);
    $html = html_entity_decode($mail->render());

    $mail->assertHasSubject($ref['subject']);
    expect($html)
        ->toContain($ref['subject'])
        ->toContain($ref['body.'.$group])
        ->toContain($ref['footer.'.$group.'.'.$way])
        // The other mode's body and footers never leak in.
        ->not->toContain($ref['body.'.($group === 'local' ? 'nexo' : 'local')])
        ->not->toContain($ref['footer.'.$group.'.'.($way === 'email' ? 'explicit' : 'email')])
        ->not->toContain($ref['footer.'.($group === 'local' ? 'nexo' : 'local').'.'.$way])
        ->not->toMatch('/identity provider|proveedor de identidad|provedor de identidade/i');

    if ($group === 'nexo') {
        // A linked account in transition/sso has no password that opens it.
        expect($html)->not->toMatch('/change your password|cambia tu contraseña|troque sua senha|password keeps working|contraseña sigue|senha continua/i');
    }
    if ($locale === 'es') {
        // «unir», as on every screen («Unir mi cuenta»), never «vincular».
        expect($html)->not->toMatch('/vincul/iu');
    }
})->with(['local', 'transition', 'sso'])
    ->with([NexoSsoUserResolver::BY_EMAIL, NexoSsoUserResolver::EXPLICIT])
    ->with(['es', 'en', 'pt']);

it('in transition, a join by verified email sends the no-password text to the account address', function () {
    nexoIdLinkedMode('transition');
    Mail::fake();
    User::factory()->create(['email' => 'ana@example.com']);

    app(NexoSsoUserResolver::class)->resolve(['sub' => 'sub-1', 'email' => 'ana@example.com', 'email_verified' => true, 'name' => 'Ana']);

    Mail::assertQueued(NexoIdLinked::class, function (NexoIdLinked $mail): bool {
        $html = html_entity_decode($mail->locale('es')->render());

        return $mail->hasTo('ana@example.com')
            && $mail->how === NexoSsoUserResolver::BY_EMAIL
            && str_contains($html, NEXO_ID_LINKED_REFERENCE['es']['footer.nexo.email']);
    });
});
