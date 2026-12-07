<?php

/**
 * app/Http/Controllers/AuthController.php
 *
 * Menangani seluruh alur autentikasi pengguna: login, registrasi, reset kata
 * sandi, verifikasi, dan logout. Mendukung respons JSON (SPA) maupun redirect
 * Inertia. Dirancang untuk mencegah account enumeration.
 */

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Mengelola login, registrasi, reset kata sandi, dan logout.
 */
class AuthController extends Controller
{
    /**
     * Menampilkan form login.
     *
     * @return Response Halaman Inertia Auth/Login.
     */
    public function create(): Response
    {
        return Inertia::render('Auth/Login');
    }

    /**
     * Memproses percobaan login dengan kredensial email dan kata sandi.
     * Mengembalikan JSON untuk SPA atau redirect ke halaman tujuan setelah login.
     *
     * @param  Request  $request  Permintaan berisi email, password, dan opsi remember.
     * @return \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
     */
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

    /**
     * Menampilkan form registrasi akun baru.
     *
     * @return Response Halaman Inertia Auth/Register.
     */
    public function register(): Response
    {
        return Inertia::render('Auth/Register');
    }

    /**
     * Memproses pendaftaran akun baru tanpa membocorkan status email terdaftar.
     * Selalu memberi respons seragam dan tidak melakukan auto-login.
     *
     * @param  Request  $request  Data nama, email, dan password (confirmed).
     * @return \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
     */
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

    /**
     * Menentukan URL tujuan setelah autentikasi berhasil.
     * Mengarahkan ke halaman verifikasi bila email belum terverifikasi.
     *
     * @param  User  $user  Pengguna yang baru berhasil login.
     * @return string URL tujuan.
     */
    private function redirectAfterAuth(User $user): string
    {
        if (config('shop.require_email_verification', false) && ! $user->hasVerifiedEmail()) {
            return route('verification.notice');
        }

        return route('sketch.orders');
    }

    /**
     * Menampilkan form lupa kata sandi.
     *
     * @return Response Halaman Inertia Auth/ForgotPassword.
     */
    public function showForgotPassword(): Response
    {
        return Inertia::render('Auth/ForgotPassword');
    }

    /**
     * Mengirim tautan reset kata sandi ke email pengguna.
     * Selalu membalas dengan pesan sama agar status email tak terdeteksi.
     *
     * @param  Request  $request  Berisi email tujuan reset.
     * @return \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
     */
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

    /**
     * Menampilkan form reset kata sandi beserta token dan email dari tautan.
     *
     * @param  Request  $request  Permintaan pembawa email di query string.
     * @param  string  $token  Token reset dari tautan email.
     * @return Response Halaman Inertia Auth/ResetPassword.
     */
    public function showResetPassword(Request $request, string $token): Response
    {
        return Inertia::render('Auth/ResetPassword', [
            'token' => $token,
            'email' => $request->query('email', ''),
        ]);
    }

    /**
     * Memvalidasi token lalu menyimpan kata sandi baru pengguna.
     * Memberi respons JSON atau redirect sesuai status reset.
     *
     * @param  Request  $request  Berisi token, email, dan password baru.
     * @return \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
     */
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

    /**
     * Mengeluarkan pengguna: logout, membatalkan sesi, dan memperbarui token CSRF.
     *
     * @param  Request  $request  Permintaan logout.
     * @return \Illuminate\Http\RedirectResponse Redirect ke halaman utama.
     */
    public function destroy(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('sketch.home');
    }
}
