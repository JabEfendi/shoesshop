<?php

namespace App\Http\Controllers;

use App\Models\NewsletterSubscriber;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class NewsletterController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        // Honeypot: bot mengisi field tersembunyi, manusia tidak.
        if (filled($request->input('website'))) {
            return response()->json(['ok' => true, 'message' => 'Terima kasih sudah berlangganan.']);
        }

        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'source' => ['nullable', 'string', 'max:60'],
        ]);

        $email = Str::lower($data['email']);
        $existing = NewsletterSubscriber::query()->where('email', $email)->first();

        if ($existing) {
            return response()->json(['ok' => true, 'message' => 'Email ini sudah terdaftar.']);
        }

        NewsletterSubscriber::create([
            'email' => $email,
            'source' => $data['source'] ?? 'homepage',
            'ip_address' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 500),
            'confirmed_at' => now(),
        ]);

        return response()->json(['ok' => true, 'message' => 'Berhasil berlangganan. Sampai jumpa di inbox.']);
    }
}
