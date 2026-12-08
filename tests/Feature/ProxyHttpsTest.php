<?php

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\URL;

beforeEach(function () {
    $this->withoutVite();
    config(['trustedproxy.proxies' => ['192.0.2.10']]);
    $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.10']);
    $this->withHeaders([
        'X-Forwarded-Proto' => 'https', 'X-Forwarded-For' => '198.51.100.20',
        'X-Forwarded-Host' => 'untrusted.example', 'X-Forwarded-Port' => '80',
    ]);
});

test('password recovery behind a TLS proxy sends HTTPS links and redirects to HTTPS login', function () {
    Notification::fake();
    $user = User::factory()->create();
    $this->from('https://localhost/recuperar-senha')->post('http://localhost/recuperar-senha', ['email' => $user->email])
        ->assertRedirect('https://localhost/recuperar-senha');
    $notification = Notification::sent($user, ResetPassword::class)->sole();
    expect($notification->toMail($user)->actionUrl)->toStartWith('https://localhost/redefinir-senha/');

    $this->withHeaders(['X-Inertia' => 'true'])->post('http://localhost/redefinir-senha', [
        'email' => $user->email, 'token' => $notification->token,
        'password' => 'ChangedPass123', 'password_confirmation' => 'ChangedPass123',
    ])->assertRedirect('https://localhost/entrar');
    expect(Hash::check('ChangedPass123', $user->fresh()->password))->toBeTrue();
});

test('untrusted clients cannot change the request scheme with forwarding headers', function () {
    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.10']);
    $user = User::factory()->create();
    $token = Password::createToken($user);
    $this->post('http://localhost/redefinir-senha', [
        'email' => $user->email, 'token' => $token,
        'password' => 'ChangedPass123', 'password_confirmation' => 'ChangedPass123',
    ])->assertRedirect('http://localhost/entrar');
});

test('signed verification links remain valid behind the trusted TLS proxy', function () {
    $user = User::factory()->unverified()->create();
    $this->get('http://localhost/entrar')->assertOk();
    $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(10), [
        'id' => $user->id, 'hash' => sha1($user->email),
    ]);
    expect($url)->toStartWith('https://localhost/email/verificar/');
    $this->actingAs($user)->get(str_replace('https://', 'http://', $url))->assertRedirect('https://localhost/agora');
    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
});
