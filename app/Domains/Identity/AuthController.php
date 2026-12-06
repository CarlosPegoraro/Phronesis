<?php

namespace App\Domains\Identity;

use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterRequest;
use App\Models\LegalDocument;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\Registered;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class AuthController extends Controller
{
    public function page(Request $r)
    {
        return Inertia::render('Auth', ['mode' => $r->route()->defaults['mode'] ?? 'login', 'token' => $r->route('token'), 'email' => $r->query('email', ''), 'status' => session('status')]);
    }

    public function register(RegisterRequest $r)
    {
        $user = DB::transaction(function () use ($r) {
            $user = User::create($r->safe()->only(['name', 'username', 'email', 'password']));
            foreach (LegalDocument::whereIn('slug', ['termos', 'privacidade'])->get() as $doc) {
                DB::table('legal_acceptances')->insert(['user_id' => $user->id, 'legal_document_id' => $doc->id, 'version' => $doc->version, 'accepted_at' => now()]);
            }

return $user;
        });
        event(new Registered($user));
        Auth::login($user);
        $r->session()->regenerate();

        return redirect('/onboarding');
    }

    public function login(Request $r)
    {
        $data = $r->validate(['email' => 'required|email', 'password' => 'required|string', 'remember' => 'boolean']);
        if (! Auth::attempt(['email' => $data['email'], 'password' => $data['password'], 'disabled' => false], $data['remember'] ?? false)) {
            throw ValidationException::withMessages(['email' => 'Credenciais inválidas.']);
        }
        $r->session()->regenerate();

        return redirect()->intended('/agora');
    }

    public function logout(Request $r)
    {
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();

        return redirect('/');
    }

    public function verify(EmailVerificationRequest $r)
    {
        $r->fulfill();

        return redirect('/agora')->with('success', 'E-mail verificado.');
    }

    public function resend(Request $r)
    {
        if (! $r->user()->hasVerifiedEmail()) {
            $r->user()->sendEmailVerificationNotification();
        }

return back()->with('success', 'Enviamos o link de verificação.');
    }

    public function forgot(Request $r)
    {
        $r->validate(['email' => 'required|email']);
        Password::sendResetLink($r->only('email'));

        return back()->with('status', 'Se a conta existir, você receberá um link de recuperação.');
    }

    public function reset(Request $r)
    {
        $r->validate(['token' => 'required', 'email' => 'required|email', 'password' => ['required', 'confirmed', \Illuminate\Validation\Rules\Password::min(10)->letters()->numbers()]]);
        $status = Password::reset($r->only('email', 'password', 'password_confirmation', 'token'), function (User $user, string $password) {
            $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
            DB::table('sessions')->where('user_id', $user->id)->delete();
            event(new PasswordReset($user));
        });
        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => 'O link é inválido ou expirou.']);
        }

        return redirect('/entrar')->with('success','Senha redefinida.');
    }
}
