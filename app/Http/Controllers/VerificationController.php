<?php

namespace App\Http\Controllers;

use Illuminate\Auth\Events\Verified;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class VerificationController extends Controller
{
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
