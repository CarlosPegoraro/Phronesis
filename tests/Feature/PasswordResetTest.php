<?php

use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();
});

test('emailed recovery link renders the credentials and persists a usable new password', function () {
    Notification::fake();
    Event::fake([PasswordReset::class]);
    $user = User::factory()->create(['password' => 'OriginalPass123']);
    $oldHash = $user->password;
    $oldRememberToken = $user->remember_token;
    DB::table('sessions')->insert(['id' => 'old-login', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()]);

    $this->post('/recuperar-senha', ['email' => $user->email])->assertSessionHas('status');
    $notification = Notification::sent($user, ResetPassword::class)->sole();
    $link = $notification->toMail($user)->actionUrl;
    $this->get($link)->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Auth')->where('mode', 'reset')->where('email', $user->email)->where('token', $notification->token));

    $credentials = ['email' => $user->email, 'token' => $notification->token, 'password' => 'ChangedPass123', 'password_confirmation' => 'ChangedPass123'];
    $this->post('/redefinir-senha', $credentials)->assertRedirect('/entrar')->assertSessionHas('success', 'Senha redefinida.');
    $user->refresh();
    expect($user->password)->not->toBe($oldHash)
        ->and(Hash::check('ChangedPass123', $user->password))->toBeTrue()
        ->and(Hash::check('OriginalPass123', $user->password))->toBeFalse()
        ->and($user->remember_token)->not->toBe($oldRememberToken);
    $this->assertDatabaseMissing('sessions', ['id' => 'old-login']);
    $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);
    Event::assertDispatched(PasswordReset::class);
    $this->post('/redefinir-senha', $credentials)->assertSessionHasErrors('email');
    $this->post('/entrar', ['email' => $user->email, 'password' => 'OriginalPass123'])->assertSessionHasErrors('email');
    $this->assertGuest();
    $this->post('/entrar', ['email' => $user->email, 'password' => 'ChangedPass123'])->assertRedirect('/agora');
    $this->assertAuthenticatedAs($user);
});

test('recovery works when the email link opens in an authenticated browser', function () {
    $user = User::factory()->create();
    $token = Password::createToken($user);
    $this->actingAs($user)->get(route('password.reset', ['token' => $token, 'email' => $user->email]))
        ->assertOk()->assertInertia(fn (Assert $page) => $page->component('Auth')->where('mode', 'reset')->where('token', $token));
    $this->post('/redefinir-senha', ['email' => $user->email, 'token' => $token, 'password' => 'ChangedPass123', 'password_confirmation' => 'ChangedPass123'])
        ->assertRedirect('/entrar');
    expect(Hash::check('ChangedPass123', $user->fresh()->password))->toBeTrue();
    $this->assertGuest();
});

test('invalid expired or mismatched recovery credentials never change a password', function (string $failure) {
    $user = User::factory()->create();
    $other = User::factory()->create();
    $oldHash = $user->password;
    $token = Password::createToken($user);
    if ($failure === 'expired') {
        DB::table('password_reset_tokens')->where('email', $user->email)->update(['created_at' => now()->subMinutes(61)]);
    }
    $credentials = ['email' => $failure === 'email' ? $other->email : $user->email, 'token' => $failure === 'token' ? 'invalid' : $token,
        'password' => 'ChangedPass123', 'password_confirmation' => $failure === 'confirmation' ? 'Mismatch123' : 'ChangedPass123'];
    $this->post('/redefinir-senha', $credentials)->assertSessionHasErrors($failure === 'confirmation' ? 'password' : 'email');
    expect($user->fresh()->password)->toBe($oldHash);
    $this->assertDatabaseHas('password_reset_tokens', ['email' => $user->email]);
})->with(['token', 'expired', 'email', 'confirmation']);

test('a failure during reset rolls back the password and session revocation', function () {
    $user = User::factory()->create();
    $oldHash = $user->password;
    $token = Password::createToken($user);
    DB::table('sessions')->insert(['id' => 'preserved-login', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()]);
    Event::listen(PasswordReset::class, function () {
        throw new RuntimeException('Simulated reset failure');
    });
    $this->withoutExceptionHandling();

    expect(fn () => $this->post('/redefinir-senha', ['email' => $user->email, 'token' => $token, 'password' => 'ChangedPass123', 'password_confirmation' => 'ChangedPass123']))
        ->toThrow(RuntimeException::class, 'Simulated reset failure');
    expect($user->fresh()->password)->toBe($oldHash)
        ->and(Password::tokenExists($user, $token))->toBeTrue();
    $this->assertDatabaseHas('sessions', ['id' => 'preserved-login']);
});
