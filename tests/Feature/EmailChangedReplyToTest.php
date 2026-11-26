<?php

declare(strict_types=1);

use App\Mail\EmailChanged;

// «If it was not you, write to us now»: this mail goes to the address that just
// lost the account, and the From is this tool's sending mailbox, which nobody
// may read, so a reply has to reach the support address.
it('a reply to «The email of your account was changed» goes to the support email', function (string $support) {
    config(['nexo.support_email' => $support]);

    $mail = new EmailChanged('ana@old.test', 'ana@new.test');

    expect($mail->hasReplyTo($support))->toBeTrue()
        ->and($mail->envelope()->replyTo)->toHaveCount(1);
})->with([
    'this instance' => ['help@alvarocdev.com'],
    'a self-hosted instance' => ['soporte@otra-instancia.org'],
]);

it('without a real support email the mail sets no Reply-To', function (?string $email) {
    config(['nexo.support_email' => $email]);

    expect((new EmailChanged('ana@old.test', 'ana@new.test'))->envelope()->replyTo)->toBe([]);
})->with([
    'unset' => [null],
    'empty' => [''],
    'placeholder' => ['hola@example.com'],
    'not an email' => ['hola'],
]);
