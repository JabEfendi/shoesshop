<?php
/**
 * File: tests/Feature/AuthHardeningTest.php
 * Ringkasan: File ini menguji penguatan autentikasi: rate limit login, login valid, lupa password, reset password dengan token valid, dan penolakan token reset tidak valid.
 */


namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

/**
 * File ini menguji penguatan autentikasi: rate limit login, login valid, lupa password, reset password dengan token valid, dan penolakan token reset tidak valid.
 */
class AuthHardeningTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Login dibatasi setelah lima kali gagal dan mengembalikan respons 429.
     */
    public function test_login_is_rate_limited_after_five_failures(): void
    {
        $user = User::create(['name' => 'Rate Test', 'email' => 'rate@example.test', 'password' => 'password123']);

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/login', ['email' => $user->email, 'password' => 'wrong-password'])
                ->assertUnprocessable();
        }

        $this->postJson('/login', ['email' => $user->email, 'password' => 'wrong-password'])
            ->assertTooManyRequests()
            ->assertJsonPath('message', 'Terlalu banyak percobaan. Coba lagi dalam 1 menit.');
    }

    /**
     * Login valid mengembalikan JSON ok dan redirect ke dashboard order.
     */
    public function test_valid_login_returns_json_redirect(): void
    {
        $user = User::create(['name' => 'Login Test', 'email' => 'login@example.test', 'password' => 'password123']);

        $this->postJson('/login', ['email' => $user->email, 'password' => 'password123'])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('redirect', route('sketch.orders'));

        $this->assertAuthenticatedAs($user);
    }

    /**
     * Permintaan lupa password mengirim notifikasi reset ke email terdaftar.
     */
    public function test_forgot_password_sends_reset_notification(): void
    {
        Notification::fake();

        $user = User::create(['name' => 'Reset Test', 'email' => 'reset@example.test', 'password' => 'password123']);

        $this->postJson('/forgot-password', ['email' => $user->email])
            ->assertOk()
            ->assertJsonPath('ok', true);

        Notification::assertSentTo($user, ResetPassword::class);
    }

    /**
     * Reset password dengan token valid mengganti password dan menghapus token reset.
     */
    public function test_user_can_reset_password_with_valid_token(): void
    {
        $user = User::create(['name' => 'Reset Test', 'email' => 'reset2@example.test', 'password' => 'old-password']);
        $token = Password::createToken($user);

        $this->postJson('/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'new-password123',
            'password_confirmation' => 'new-password123',
        ])->assertOk()->assertJsonPath('ok', true);

        $this->assertTrue(Hash::check('new-password123', $user->refresh()->password));
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);
    }

    /**
     * Reset password dengan token tidak valid ditolak dan password lama tetap berlaku.
     */
    public function test_reset_password_rejects_invalid_token(): void
    {
        $user = User::create(['name' => 'Reset Test', 'email' => 'reset3@example.test', 'password' => 'old-password']);

        $this->postJson('/reset-password', [
            'token' => 'invalid-token',
            'email' => $user->email,
            'password' => 'new-password123',
            'password_confirmation' => 'new-password123',
        ])->assertUnprocessable();

        $this->assertTrue(Hash::check('old-password', $user->refresh()->password));
    }
}
