<?php

/**
 * app/Http/Controllers/VerificationController.php
 *
 * Menangani verifikasi email pengguna: menampilkan pemberitahuan, mengirim
 * ulang tautan verifikasi, dan memproses tautan verifikasi dari email.
 */

namespace App\Http\Controllers;

use Illuminate\Auth\Events\Verified;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Mengelola alur verifikasi alamat email pengguna.
 */
class VerificationController extends Controller
{
    /**
     * Menampilkan halaman pemberitahuan verifikasi email, atau langsung
     * mengarahkan ke pesanan bila email sudah terverifikasi.
     *
     * @param  Request  $request  Permintaan pengguna terautentikasi.
     * @return Response|JsonResponse|\Illuminate\Http\RedirectResponse
     */
    public function notice(Request $request): Response|JsonResponse|\Illuminate\Http\RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            if ($request->wantsJson()) {
                return response()->json(['verified' => true, 'redirect' => route('sketch.orders')]);
            }

            return redirect()->route('sketch.orders');
        }

        $payload = [
            'email' => $request->user()->email,
            'verification_required' => (bool) config('shop.require_email_verification', false),
            'status' => $request->session()->get('status'),
        ];

        if ($request->wantsJson()) {
            return response()->json($payload);
        }

        return Inertia::render('Auth/VerifyEmail', $payload);
    }

    /**
     * Mengirim ulang tautan verifikasi email ke alamat pengguna.
     * Bila sudah terverifikasi, langsung dialihkan ke halaman pesanan.
     *
     * @param  Request  $request  Permintaan pengguna terautentikasi.
     * @return JsonResponse|\Illuminate\Http\RedirectResponse
     */
    public function send(Request $request): JsonResponse|\Illuminate\Http\RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            if ($request->wantsJson()) {
                return response()->json(['ok' => true, 'verified' => true, 'redirect' => route('sketch.orders')]);
            }

            return redirect()->route('sketch.orders');
        }

        $request->user()->sendEmailVerificationNotification();

        if ($request->wantsJson()) {
            return response()->json(['ok' => true, 'message' => 'Tautan verifikasi baru sudah dikirim ke emailmu.']);
        }

        return back()->with('status', 'verification-link-sent');
    }

    /**
     * Memproses tautan verifikasi email: memvalidasi id dan hash pengguna,
     * menandai email terverifikasi, lalu memicu event Verified.
     *
     * @param  Request  $request  Permintaan pembawa user.
     * @param  string  $id  ID pengguna dari tautan.
     * @param  string  $hash  SHA1 email pengguna dari tautan.
     * @return \Illuminate\Http\RedirectResponse
     */
    public function verify(Request $request, string $id, string $hash): \Illuminate\Http\RedirectResponse
    {
        $user = $request->user();

        abort_unless((string) $user->getKey() === $id, 403);
        abort_unless(hash_equals(sha1($user->getEmailForVerification()), $hash), 403);

        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
            event(new Verified($user));
        }

        return redirect()->route('sketch.orders')->with('success', 'Email berhasil diverifikasi.');
    }
}
