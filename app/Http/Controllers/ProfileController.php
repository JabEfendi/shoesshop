<?php

/**
 * app/Http/Controllers/ProfileController.php
 *
 * Mengelola profil pengguna: data akun, kata sandi, foto profil, ukuran kaki,
 * serta daftar alamat pengiriman (tambah, ubah, hapus, dan atur alamat utama).
 */

namespace App\Http\Controllers;

use App\Models\Address;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Mengelola data profil, keamanan akun, ukuran kaki, dan alamat pengguna.
 */
class ProfileController extends Controller
{
    /**
     * Menampilkan halaman profil berisi data user, daftar alamat, dan status verifikasi.
     *
     * @param  Request  $request  Permintaan dari pengguna terautentikasi.
     * @return Response|JsonResponse
     */
    public function show(Request $request): Response|JsonResponse
    {
        $user = $request->user();
        $addresses = $user->addresses()->orderByDesc('is_default')->latest()->get();

        $payload = [
            'user' => $this->userPayload($user),
            'addresses' => $addresses,
            'verification_required' => (bool) config('shop.require_email_verification', false),
            'verification_sent' => $request->session()->get('status') === 'verification-link-sent',
        ];

        if ($request->wantsJson()) {
            return response()->json($payload);
        }

        return Inertia::render('Sketch/Profile', $payload);
    }

    /**
     * Memperbarui data profil (nama, email, telepon).
     * Bila email berubah dan verifikasi diwajibkan, status verifikasi direset
     * dan email verifikasi baru dikirim.
     *
     * @param  Request  $request  Data profil baru.
     * @return JsonResponse|\Illuminate\Http\RedirectResponse
     */
    public function update(Request $request): JsonResponse|\Illuminate\Http\RedirectResponse
    {
        $user = $request->user();

        // Samakan dengan alur register/reset: email selalu huruf kecil supaya
        // login tidak bergantung pada kapitalisasi (penting di Postgres).
        $request->merge(['email' => Str::lower((string) $request->input('email'))]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s()]+$/'],
        ]);

        $emailChanged = $data['email'] !== $user->email;

        if ($emailChanged && config('shop.require_email_verification', false)) {
            $data['email_verified_at'] = null;
        }

        $user->forceFill($data)->save();

        if ($emailChanged && config('shop.require_email_verification', false)) {
            $user->sendEmailVerificationNotification();
        }

        $message = 'Profil berhasil diperbarui.'.($emailChanged && config('shop.require_email_verification', false) ? ' Cek email baru kamu untuk verifikasi.' : '');

        if ($request->wantsJson()) {
            return response()->json(['ok' => true, 'message' => $message]);
        }

        return back()->with('success', $message);
    }

    /**
     * Mengganti kata sandi setelah memverifikasi kata sandi saat ini.
     *
     * @param  Request  $request  Berisi current_password dan password baru.
     * @return JsonResponse|\Illuminate\Http\RedirectResponse
     */
    public function updatePassword(Request $request): JsonResponse|\Illuminate\Http\RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $request->user()->forceFill([
            'password' => Hash::make($data['password']),
        ])->save();

        if ($request->wantsJson()) {
            return response()->json(['ok' => true, 'message' => 'Kata sandi berhasil diganti.']);
        }

        return back()->with('success', 'Kata sandi berhasil diganti.');
    }

    /**
     * Menayangkan file foto profil pengguna dari disk public dengan cache privat.
     *
     * @param  Request  $request  Permintaan pengguna terautentikasi.
     * @return \Symfony\Component\HttpFoundation\BinaryFileResponse Respons gambar.
     */
    public function avatar(Request $request)
    {
        $user = $request->user();
        abort_unless($user && $user->avatar_path, 404);

        $disk = Storage::disk('public');
        abort_unless($disk->exists($user->avatar_path), 404);

        return $disk->response($user->avatar_path, null, [
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }

    /**
     * Mengunggah foto profil baru (maks 2MB) dan menghapus foto lama.
     *
     * @param  Request  $request  Berisi file avatar.
     * @return JsonResponse|\Illuminate\Http\RedirectResponse
     */
    public function updateAvatar(Request $request): JsonResponse|\Illuminate\Http\RedirectResponse
    {
        $request->validate([
            'avatar' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $user = $request->user();
        $old = $user->avatar_path;

        $path = $request->file('avatar')->store('avatars', 'public');

        $user->forceFill(['avatar_path' => $path])->save();

        if ($old && $old !== $path) {
            Storage::disk('public')->delete($old);
        }

        $message = 'Foto profil diperbarui.';
        $url = route('account.avatar', ['v' => optional($user->refresh()->updated_at)->timestamp]);

        if ($request->wantsJson()) {
            return response()->json(['ok' => true, 'message' => $message, 'avatar_url' => $url]);
        }

        return back()->with('success', $message);
    }

    /**
     * Menghapus foto profil pengguna dari disk dan mengosongkan path-nya.
     *
     * @param  Request  $request  Permintaan pengguna terautentikasi.
     * @return JsonResponse|\Illuminate\Http\RedirectResponse
     */
    public function destroyAvatar(Request $request): JsonResponse|\Illuminate\Http\RedirectResponse
    {
        $user = $request->user();

        if ($user->avatar_path) {
            Storage::disk('public')->delete($user->avatar_path);
            $user->forceFill(['avatar_path' => null])->save();
        }

        if ($request->wantsJson()) {
            return response()->json(['ok' => true, 'message' => 'Foto profil dihapus.']);
        }

        return back()->with('success', 'Foto profil dihapus.');
    }

    /**
     * Menyimpan biodata dan ukuran kaki pengguna untuk acuan pembuatan sepatu.
     *
     * @param  Request  $request  Data ukuran tubuh dan kaki.
     * @return JsonResponse|\Illuminate\Http\RedirectResponse
     */
    public function updateMeasurements(Request $request): JsonResponse|\Illuminate\Http\RedirectResponse
    {
        $data = $request->validate([
            'birth_date' => ['nullable', 'date', 'before:today'],
            'gender' => ['nullable', 'in:male,female,other'],
            'height_cm' => ['nullable', 'numeric', 'min:60', 'max:250'],
            'weight_kg' => ['nullable', 'numeric', 'min:20', 'max:300'],
            'foot_length_left_cm' => ['nullable', 'numeric', 'min:10', 'max:40'],
            'foot_length_right_cm' => ['nullable', 'numeric', 'min:10', 'max:40'],
            'foot_width_left_cm' => ['nullable', 'numeric', 'min:5', 'max:25'],
            'foot_width_right_cm' => ['nullable', 'numeric', 'min:5', 'max:25'],
            'shoe_size_eu' => ['nullable', 'numeric', 'min:30', 'max:55'],
            'foot_arch' => ['nullable', 'in:flat,normal,high'],
            'foot_notes' => ['nullable', 'string', 'max:500'],
        ]);

        // Field opsional: string kosong dari form disimpan sebagai NULL.
        $data = array_map(fn ($value) => $value === '' ? null : $value, $data);

        $request->user()->forceFill($data)->save();

        $message = 'Biodata dan ukuran kaki berhasil disimpan.';

        if ($request->wantsJson()) {
            return response()->json(['ok' => true, 'message' => $message]);
        }

        return back()->with('success', $message);
    }

    /**
     * Menambahkan alamat pengiriman baru; menjadi alamat utama bila diminta
     * atau bila belum ada alamat lain.
     *
     * @param  Request  $request  Data alamat baru.
     * @return JsonResponse|\Illuminate\Http\RedirectResponse
     */
    public function storeAddress(Request $request): JsonResponse|\Illuminate\Http\RedirectResponse
    {
        $data = $this->validateAddress($request);
        $user = $request->user();
        $makeDefault = $request->boolean('is_default') || $user->addresses()->count() === 0;

        $address = $user->addresses()->create([...$data, 'is_default' => $makeDefault]);

        if ($makeDefault) {
            $this->clearOtherDefaults($user->id, $address->id);
        }

        return $this->addressResponse($request, 'Alamat berhasil disimpan.', $address);
    }

    /**
     * Memperbarui alamat milik pengguna; set default bila diminta.
     *
     * @param  Request  $request  Data alamat baru.
     * @param  Address  $address  Alamat yang diperbarui.
     * @return JsonResponse|\Illuminate\Http\RedirectResponse
     */
    public function updateAddress(Request $request, Address $address): JsonResponse|\Illuminate\Http\RedirectResponse
    {
        $this->authorizeAddress($request, $address);

        $data = $this->validateAddress($request);
        $makeDefault = $request->boolean('is_default');

        $address->update([...$data, 'is_default' => $makeDefault || $address->is_default]);

        if ($address->is_default) {
            $this->clearOtherDefaults($address->user_id, $address->id);
        }

        return $this->addressResponse($request, 'Alamat berhasil diperbarui.', $address);
    }

    /**
     * Menghapus alamat milik pengguna; bila alamat utama terhapus, alamat
     * terbaru lainnya dijadikan alamat utama.
     *
     * @param  Request  $request  Permintaan pengguna terautentikasi.
     * @param  Address  $address  Alamat yang dihapus.
     * @return JsonResponse|\Illuminate\Http\RedirectResponse
     */
    public function destroyAddress(Request $request, Address $address): JsonResponse|\Illuminate\Http\RedirectResponse
    {
        $this->authorizeAddress($request, $address);

        $wasDefault = $address->is_default;
        $address->delete();

        if ($wasDefault) {
            $next = $request->user()->addresses()->latest()->first();
            $next?->update(['is_default' => true]);
        }

        if ($request->wantsJson()) {
            return response()->json(['ok' => true, 'message' => 'Alamat dihapus.']);
        }

        return back()->with('success', 'Alamat dihapus.');
    }

    /**
     * Menetapkan alamat tertentu sebagai alamat utama pengguna.
     *
     * @param  Request  $request  Permintaan pengguna terautentikasi.
     * @param  Address  $address  Alamat yang dijadikan utama.
     * @return JsonResponse|\Illuminate\Http\RedirectResponse
     */
    public function defaultAddress(Request $request, Address $address): JsonResponse|\Illuminate\Http\RedirectResponse
    {
        $this->authorizeAddress($request, $address);

        $address->update(['is_default' => true]);
        $this->clearOtherDefaults($address->user_id, $address->id);

        if ($request->wantsJson()) {
            return response()->json(['ok' => true, 'message' => 'Alamat utama diperbarui.']);
        }

        return back()->with('success', 'Alamat utama diperbarui.');
    }

    /**
     * Menyusun array ringkasan data user untuk payload Inertia/JSON.
     *
     * @param  \App\Models\User  $user  Pengguna yang datanya diambil.
     * @return array Data profil ringkas.
     */
    private function userPayload(\App\Models\User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'email_verified' => $user->email_verified_at !== null,
            'avatar_url' => $user->avatar_path ? route('account.avatar', ['v' => optional($user->updated_at)->timestamp]) : null,
            'birth_date' => optional($user->birth_date)->format('Y-m-d'),
            'gender' => $user->gender,
            'height_cm' => $user->height_cm,
            'weight_kg' => $user->weight_kg,
            'foot_length_left_cm' => $user->foot_length_left_cm,
            'foot_length_right_cm' => $user->foot_length_right_cm,
            'foot_width_left_cm' => $user->foot_width_left_cm,
            'foot_width_right_cm' => $user->foot_width_right_cm,
            'shoe_size_eu' => $user->shoe_size_eu,
            'foot_arch' => $user->foot_arch,
            'foot_notes' => $user->foot_notes,
        ];
    }

    /**
     * Memvalidasi data alamat yang dikirim pengguna.
     *
     * @param  Request  $request  Permintaan berisi field alamat.
     * @return array Data alamat tervalidasi.
     */
    private function validateAddress(Request $request): array
    {
        return $request->validate([
            'label' => ['nullable', 'string', 'max:40'],
            'recipient_name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:30'],
            'address' => ['required', 'string', 'max:1000'],
            'city' => ['required', 'string', 'max:100'],
            'postal_code' => ['required', 'string', 'regex:/^\d{5}$/'],
        ]);
    }

    /**
     * Memastikan alamat hanya bisa diubah oleh pemiliknya (403 bila bukan).
     *
     * @param  Request  $request  Permintaan pembawa user.
     * @param  Address  $address  Alamat yang diperiksa.
     */
    private function authorizeAddress(Request $request, Address $address): void
    {
        abort_unless($address->user_id === $request->user()->id, 403);
    }

    /**
     * Menghapus status alamat utama dari seluruh alamat lain milik user.
     *
     * @param  int  $userId  ID pemilik alamat.
     * @param  int  $addressId  ID alamat yang dipertahankan sebagai default.
     */
    private function clearOtherDefaults(int $userId, int $addressId): void
    {
        Address::query()
            ->where('user_id', $userId)
            ->whereKeyNot($addressId)
            ->update(['is_default' => false]);
    }

    /**
     * Mengemas respons operasi alamat dalam bentuk JSON atau redirect
     * dengan alamat terbaru.
     *
     * @param  Request  $request  Permintaan asal.
     * @param  string  $message  Pesan yang ditampilkan.
     * @param  Address  $address  Alamat terkait operasi.
     * @return JsonResponse|\Illuminate\Http\RedirectResponse
     */
    private function addressResponse(Request $request, string $message, Address $address): JsonResponse|\Illuminate\Http\RedirectResponse
    {
        if ($request->wantsJson()) {
            return response()->json(['ok' => true, 'message' => $message, 'address' => $address->fresh()]);
        }

        return back()->with('success', $message);
    }
}
