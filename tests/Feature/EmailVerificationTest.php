<?php
/**
 * File: tests/Feature/EmailVerificationTest.php
 * Ringkasan: File ini menguji verifikasi email: pembatasan checkout bagi akun belum verifikasi, akses setelah verifikasi, kirim ulang email, tautan bertanda tangan, dan penolakan tanda tangan tidak valid.
 */


namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/**
 * File ini menguji verifikasi email: pembatasan checkout bagi akun belum verifikasi, akses setelah verifikasi, kirim ulang email, tautan bertanda tangan, dan penolakan tanda tangan tidak valid.
 */
class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('shop.require_email_verification', true);
    }

    /**
     * Customer yang belum verifikasi email diblokir dari checkout dan dashboard order.
     */
    public function test_unverified_customer_is_blocked_from_checkout(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user)->postJson('/checkout', [])
            ->assertForbidden()
            ->assertJsonPath('redirect', route('verification.notice'));

        $this->actingAs($user)->get('/sketch/account/orders')
            ->assertRedirect(route('verification.notice'));
    }

    /**
     * Customer yang sudah verifikasi email dapat mengakses dashboard order.
     */
    public function test_verified_customer_can_access_orders(): void
    {
        $user = $this->makeUser();
        $user->forceFill(['email_verified_at' => now()])->save();

        $this->actingAs($user)->get('/sketch/account/orders')->assertOk();
    }

    /**
     * Customer dapat meminta pengiriman ulang email verifikasi.
     */
    public function test_customer_can_resend_verification_email(): void
    {
        Notification::fake();
        $user = $this->makeUser();

        $this->actingAs($user)->postJson('/email/verification-notification')
            ->assertOk()
            ->assertJsonPath('ok', true);

        Notification::assertSentTo($user, VerifyEmail::class);
    }

    /**
     * Tautan verifikasi bertanda tangan memverifikasi email dan mengarahkan ke halaman order.
     */
    public function test_signed_link_verifies_email(): void
    {
        $user = $this->makeUser();

        $url = URL::temporarySignedRoute('verification.verify', now()->addHour(), [
            'id' => $user->id,
            'hash' => sha1($user->email),
        ]);

        $this->actingAs($user)->get($url)->assertRedirect(route('sketch.orders'));

        $this->assertNotNull($user->refresh()->email_verified_at);
    }

    /**
     * Tautan verifikasi tanpa tanda tangan valid ditolak (403).
     */
    public function test_invalid_signature_is_rejected(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user)->get("/email/verify/{$user->id}/".sha1($user->email))
            ->assertForbidden();

        $this->assertNull($user->refresh()->email_verified_at);
    }

    /**
     * Registrasi mengirim email verifikasi saat fitur diaktifkan.
     */
    public function test_registration_sends_verification_when_enabled(): void
    {
        Notification::fake();

        // Registrasi tidak auto-login (anti account enumeration): user diarahkan
        // ke halaman login, tetapi email verifikasi tetap dikirim.
        $this->postJson('/register', [
            'name' => 'Baru Verifikasi',
            'email' => 'verify@example.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertOk()->assertJsonPath('redirect', route('login'));

        $user = User::where('email', 'verify@example.test')->first();
        $this->assertNull($user->email_verified_at);
        Notification::assertSentTo($user, VerifyEmail::class);
    }

    /**
     * Verifikasi email tidak diwajibkan saat fitur dimatikan.
     */
    public function test_verification_not_required_when_disabled(): void
    {
        config()->set('shop.require_email_verification', false);
        $user = $this->makeUser();

        $this->actingAs($user)->get('/sketch/account/orders')->assertOk();
    }

    private function makeUser(array $overrides = []): User
    {
        return User::create([
            'name' => 'Verify User',
            'email' => 'verify'.uniqid().'@example.test',
            'password' => 'password123',
            ...$overrides,
        ]);
    }
}
