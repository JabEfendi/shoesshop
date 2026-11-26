<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Inertia\Inertia;
use Inertia\Response;

class AuthController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('Auth/Login');
    }

    public function store(Request $request)
    {
        $request->merge(['email' => Str::lower((string) $request->input('email'))]);

        $credentials = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string']]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            $message = 'Email atau kata sandi tidak sesuai.';

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $message,
                    'errors' => ['email' => [$message]],
                ], 422);
            }

            return back()->withErrors(['email' => $message])->onlyInput('email');
        }

        $request->session()->regenerate();
        $redirect = $this->redirectAfterAuth($request->user());

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'redirect' => $redirect]);
        }

        return redirect()->intended($redirect);
    }

    public function register(): Response
    {
        return Inertia::render('Auth/Register');
    }

    public function registerStore(Request $request)
    {
        $request->merge(['email' => Str::lower((string) $request->input('email'))]);

        // Jangan pakai `unique:users,email`: pesan validasinya membocorkan
        // email mana yang sudah terdaftar (account enumeration).
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)],
        ]);

        $user = User::query()->where('email', $data['email'])->first();

        if (! $user) {
            $user = User::create($data);

            if (config('shop.require_email_verification', false)) {
                $user->sendEmailVerificationNotification();
            }
        }

        // Respons selalu sama untuk email baru maupun yang sudah terdaftar,
        // dan tidak auto-login, supaya status autentikasi tidak bisa dipakai
        // menebak apakah sebuah email sudah punya akun.
        $message = 'Pendaftaran diproses. Jika email belum terdaftar, akun sudah dibuat — silakan masuk.';

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => $message, 'redirect' => route('login')]);
        }

        return redirect()->route('login')->with('success', $message);
    }

    private function redirectAfterAuth(User $user): string
    {
        if (config('shop.require_email_verification', false) && ! $user->hasVerifiedEmail()) {
            return route('verification.notice');
        }

        return route('sketch.orders');
    }

    public function showForgotPassword(): Response
    {
        return Inertia::render('Auth/ForgotPassword');
    }

    public function sendResetLink(Request $request)
    {
        $request->merge(['email' => Str::lower((string) $request->input('email'))]);

        $request->validate(['email' => ['required', 'email']]);

        Password::sendResetLink($request->only('email'));

        // Selalu jawab dengan pesan yang sama agar penyerang tidak bisa
        // menebak email mana yang terdaftar (account enumeration).
        $message = 'Jika email terdaftar, tautan reset kata sandi sudah dikirim.';

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => $message]);
        }

        return back()->with('success', $message);
    }

    public function showResetPassword(Request $request, string $token): Response
    {
        return Inertia::render('Auth/ResetPassword', [
            'token' => $token,
            'email' => $request->query('email', ''),
        ]);
    }

    public function resetPassword(Request $request)
    {
        $request->merge(['email' => Str::lower((string) $request->input('email'))]);

        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)],
        ]);

        $status = Password::reset($data, function (User $user, string $password) {
            $user->forceFill([
                'password' => $password,
                'remember_token' => Str::random(60),
            ])->save();
        });

        $message = $status === Password::PASSWORD_RESET
            ? 'Kata sandi berhasil diperbarui. Silakan masuk.'
            : 'Tautan reset tidak valid atau sudah kedaluwarsa.';

        if ($request->expectsJson()) {
            return $status === Password::PASSWORD_RESET
                ? response()->json(['ok' => true, 'message' => $message, 'redirect' => route('login')])
                : response()->json(['message' => $message, 'errors' => ['email' => [$message]]], 422);
        }

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('success', $message)
            : back()->withErrors(['email' => $message])->with('error', $message);
    }

    public function destroy(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('sketch.home');
    }
}
