<?php

use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;
use Symfony\Component\Mailer\Transport\Smtp\Stream\SocketStream;

test('brevo builds an authenticated transport requiring TLS without sending mail', function () {
    config([
        'mail.mailers.brevo.username' => 'example@smtp-brevo.com',
        'mail.mailers.brevo.password' => 'test-only:key@with/special#characters',
    ]);

    $transport = Mail::mailer('brevo')->getSymfonyTransport();

    expect($transport)->toBeInstanceOf(EsmtpTransport::class)
        ->and($transport->getUsername())->toBe('example@smtp-brevo.com')
        ->and($transport->getPassword())->toBe('test-only:key@with/special#characters')
        ->and($transport->isAutoTls())->toBeTrue()
        ->and($transport->isTlsRequired())->toBeTrue();

    $stream = $transport->getStream();

    expect($stream)->toBeInstanceOf(SocketStream::class)
        ->and($stream->getHost())->toBe('smtp-relay.brevo.com')
        ->and($stream->getPort())->toBe(587)
        ->and($stream->getTimeout())->toBe(15.0);
});
