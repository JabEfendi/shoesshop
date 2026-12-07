<?php
/**
 * File: tests/Feature/ProfileTest.php
 * Ringkasan: File ini menguji pengelolaan profil customer: melihat dan memperbarui data diri, mengganti password, mengelola alamat default, prefill checkout, ukuran kaki, dan avatar.
 */


namespace Tests\Feature;

use App\Models\Address;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * File ini menguji pengelolaan profil customer: melihat dan memperbarui data diri, mengganti password, mengelola alamat default, prefill checkout, ukuran kaki, dan avatar.
 */
class ProfileTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Tamu diarahkan ke halaman login saat membuka profil.
     */
    public function test_guest_cannot_open_profile(): void
    {
        $this->get('/sketch/account/profile')->assertRedirect('/login');
    }

    /**
     * Customer dapat melihat dan memperbarui nama, email, dan telepon.
     */
    public function test_customer_can_view_and_update_profile(): void
    {
        $user = $this->makeUser('profile');

        $this->actingAs($user)->getJson('/sketch/account/profile')
            ->assertOk()
            ->assertJsonPath('user.email', $user->email);

        $this->actingAs($user)->putJson('/account/profile', [
            'name' => 'Nama Baru',
            'email' => 'baru@example.test',
            'phone' => '081298765432',
        ])->assertOk()->assertJsonPath('ok', true);

        $user->refresh();
        $this->assertSame('Nama Baru', $user->name);
        $this->assertSame('baru@example.test', $user->email);
        $this->assertSame('081298765432', $user->phone);
    }

    /**
     * Customer dapat mengganti password dengan menyertakan password lama yang benar.
     */
    public function test_customer_can_change_password_with_current_password(): void
    {
        $user = $this->makeUser('pass');

        $this->actingAs($user)->putJson('/account/password', [
            'current_password' => 'password123',
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ])->assertOk()->assertJsonPath('ok', true);

        $this->assertTrue(password_verify('newpassword123', $user->refresh()->password));
    }

    /**
     * Penggantian password ditolak jika password lama salah.
     */
    public function test_password_change_rejects_wrong_current_password(): void
    {
        $user = $this->makeUser('wrongpass');

        $this->actingAs($user)->putJson('/account/password', [
            'current_password' => 'salah',
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ])->assertUnprocessable()->assertJsonValidationErrors('current_password');
    }

    /**
     * Customer mengelola alamat: alamat pertama menjadi default, set default, dan hapus dengan fallback default.
     */
    public function test_customer_can_manage_default_address(): void
    {
        $user = $this->makeUser('addr');
        $payload = [
            'label' => 'Rumah',
            'recipient_name' => 'Penerima',
            'phone' => '081234567890',
            'address' => 'Jl. Alamat No. 1',
            'city' => 'Depok',
            'postal_code' => '16411',
        ];

        $first = $this->actingAs($user)->postJson('/account/addresses', $payload)
            ->assertOk()
            ->json('address');

        $this->assertTrue($first['is_default']);

        $second = $this->actingAs($user)->postJson('/account/addresses', [...$payload, 'label' => 'Kantor'])
            ->assertOk()
            ->json('address');

        $this->assertFalse($second['is_default']);

        $this->actingAs($user)->postJson("/account/addresses/{$second['id']}/default")
            ->assertOk();

        $this->assertFalse(Address::find($first['id'])->is_default);
        $this->assertTrue(Address::find($second['id'])->is_default);

        $this->actingAs($user)->deleteJson("/account/addresses/{$second['id']}")->assertOk();
        $this->assertTrue(Address::find($first['id'])->is_default);
    }

    /**
     * Customer tidak boleh mengubah alamat milik customer lain.
     */
    public function test_customer_cannot_edit_other_customers_address(): void
    {
        $owner = $this->makeUser('owner');
        $other = $this->makeUser('intruder');
        $address = $owner->addresses()->create([
            'recipient_name' => 'Owner',
            'phone' => '081234567890',
            'address' => 'Jl. Owner',
            'city' => 'Depok',
            'postal_code' => '16411',
            'is_default' => true,
        ]);

        $this->actingAs($other)->deleteJson("/account/addresses/{$address->id}")->assertForbidden();
    }

    /**
     * Checkout mengisi otomatis alamat default user.
     */
    public function test_checkout_prefills_default_address(): void
    {
        $user = $this->makeUser('prefill');
        $user->addresses()->create([
            'recipient_name' => 'Penerima Default',
            'phone' => '081200000000',
            'address' => 'Jl. Default',
            'city' => 'Bandung',
            'postal_code' => '40111',
            'is_default' => true,
        ]);

        $this->actingAs($user)->post('/cart', [
            'type' => 'preset',
            'model_slug' => 'boots',
            'size' => 42,
        ]);

        $this->actingAs($user)->getJson('/checkout')
            ->assertOk()
            ->assertJsonPath('alamat_default.penerima', 'Penerima Default')
            ->assertJsonPath('alamat_default.kota', 'Bandung');
    }

    /**
     * Customer menyimpan biodata dan ukuran kaki, lalu terbaca kembali di profil.
     */
    public function test_customer_can_save_biodata_and_foot_measurements(): void
    {
        $user = $this->makeUser('feet');

        $this->actingAs($user)->putJson('/account/measurements', [
            'birth_date' => '2000-05-17',
            'gender' => 'male',
            'height_cm' => 172,
            'weight_kg' => 68,
            'foot_length_left_cm' => 26.4,
            'foot_length_right_cm' => 26.6,
            'foot_width_left_cm' => 10.2,
            'foot_width_right_cm' => 10.3,
            'shoe_size_eu' => 42,
            'foot_arch' => 'normal',
            'foot_notes' => 'Sedikit bunion di kaki kanan.',
        ])->assertOk()->assertJsonPath('ok', true);

        $user->refresh();
        $this->assertSame('2000-05-17', $user->birth_date->format('Y-m-d'));
        $this->assertSame('male', $user->gender);
        $this->assertSame(26.6, (float) $user->foot_length_right_cm);
        $this->assertSame('normal', $user->foot_arch);
        $this->assertSame('Sedikit bunion di kaki kanan.', $user->foot_notes);

        $payload = $this->actingAs($user)->getJson('/sketch/account/profile')->assertOk()->json();
        $this->assertSame(42.0, (float) $payload['user']['shoe_size_eu']);
        $this->assertSame('2000-05-17', $payload['user']['birth_date']);
    }

    /**
     * Validasi ukuran kaki menolak nilai di luar rentang yang wajar.
     */
    public function test_measurements_validation_rejects_out_of_range_values(): void
    {
        $user = $this->makeUser('badfeet');

        $this->actingAs($user)->putJson('/account/measurements', [
            'gender' => 'alien',
            'height_cm' => 400,
            'foot_length_left_cm' => 99,
            'shoe_size_eu' => 90,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['gender', 'height_cm', 'foot_length_left_cm', 'shoe_size_eu']);
    }

    /**
     * Pembaruan ukuran parsial diterima dan field yang dikosongkan menjadi null.
     */
    public function test_measurements_accept_partial_update_and_blank_becomes_null(): void
    {
        $user = $this->makeUser('partial');

        $this->actingAs($user)->putJson('/account/measurements', [
            'shoe_size_eu' => 43,
        ])->assertOk()->assertJsonPath('ok', true);

        $user->refresh();
        $this->assertSame(43.0, (float) $user->shoe_size_eu);
        $this->assertNull($user->gender);
        $this->assertNull($user->birth_date);
    }

    /**
     * Tamu tidak terautentikasi saat mencoba menyimpan ukuran kaki.
     */
    public function test_guest_cannot_save_measurements(): void
    {
        $this->putJson('/account/measurements', ['shoe_size_eu' => 42])->assertUnauthorized();
    }

    /**
     * Customer dapat mengunggah, mengambil, dan menghapus avatar.
     */
    public function test_customer_can_upload_and_remove_avatar(): void
    {
        Storage::fake('public');
        $user = $this->makeUser('avatar');

        $result = $this->actingAs($user)->postJson('/account/avatar', [
            'avatar' => $this->fakePng(),
        ])->assertOk()->assertJsonPath('ok', true);

        $user->refresh();
        $this->assertNotNull($user->avatar_path);
        Storage::disk('public')->assertExists($user->avatar_path);
        $this->assertStringContainsString('/account/avatar', (string) $result->json('avatar_url'));

        $this->actingAs($user)->get('/account/avatar')->assertOk();

        $this->actingAs($user)->deleteJson('/account/avatar')->assertOk()->assertJsonPath('ok', true);
        Storage::disk('public')->assertMissing($user->avatar_path);
        $this->assertNull($user->refresh()->avatar_path);
    }

    /**
     * Unggah avatar menolak file non-gambar dan pengguna tamu.
     */
    public function test_avatar_upload_rejects_non_image_and_guest(): void
    {
        Storage::fake('public');

        $this->postJson('/account/avatar', [
            'avatar' => UploadedFile::fake()->create('notes.txt', 100, 'text/plain'),
        ])->assertUnauthorized();

        $user = $this->makeUser('badavatar');
        $this->actingAs($user)->postJson('/account/avatar', [
            'avatar' => UploadedFile::fake()->create('notes.txt', 100, 'text/plain'),
        ])->assertUnprocessable()->assertJsonValidationErrors('avatar');
    }

    private function fakePng(): UploadedFile
    {
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');
        $path = tempnam(sys_get_temp_dir(), 'ava').'.png';
        file_put_contents($path, $png);

        return new UploadedFile($path, 'me.png', 'image/png', null, true);
    }

    private function makeUser(string $prefix): User
    {
        return User::create([
            'name' => ucfirst($prefix),
            'email' => $prefix.uniqid().'@example.test',
            'password' => 'password123',
        ]);
    }
}
