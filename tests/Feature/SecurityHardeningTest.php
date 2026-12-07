<?php
/**
 * File: tests/Feature/SecurityHardeningTest.php
 * Ringkasan: File ini menguji penguatan keamanan aplikasi: perlindungan enumerasi email, rate limit per IP, keamanan unggahan, kuota produksi, header keamanan, ekspor CSV, dan proteksi order batal.
 */


namespace Tests\Feature;

use App\Models\NewsletterSubscriber;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * File ini menguji penguatan keamanan aplikasi: perlindungan enumerasi email, rate limit per IP, keamanan unggahan, kuota produksi, header keamanan, ekspor CSV, dan proteksi order batal.
 */
class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Lupa password tidak membocorkan apakah email terdaftar atau tidak.
     */
    public function test_forgot_password_does_not_reveal_missing_email(): void
    {
        $this->postJson('/forgot-password', ['email' => 'tidak-ada@example.test'])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('message', 'Jika email terdaftar, tautan reset kata sandi sudah dikirim.');
    }

    /**
     * Rate limit login berlaku per IP meskipun mencoba banyak email berbeda.
     */
    public function test_auth_is_limited_per_ip_across_many_emails(): void
    {
        for ($i = 0; $i < 20; $i++) {
            $this->postJson('/login', ['email' => "spray{$i}@example.test", 'password' => 'salah-terus'])
                ->assertUnprocessable();
        }

        $this->postJson('/login', ['email' => 'spray-new@example.test', 'password' => 'salah-terus'])
            ->assertTooManyRequests();
    }

    /**
     * Tamu tidak bisa mengunggah foto kaki melalui endpoint cart.
     */
    public function test_guest_cannot_upload_foot_photo(): void
    {
        Storage::fake('local');

        // PNG 1x1 valid, dibuat tanpa ekstensi GD.
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');

        $this->postJson('/cart', [
            'type' => 'custom',
            'model_slug' => 'boots',
            'size' => 42,
            'selection' => ['kulit' => 1],
            'foot_photo' => UploadedFile::fake()->createWithContent('kaki.png', $png),
        ])->assertUnprocessable();

        $this->assertCount(0, Storage::disk('local')->allFiles('foot-measurements'));
    }

    /**
     * Path foto kaki dari client diabaikan untuk mencegah path traversal.
     */
    public function test_client_supplied_foot_photo_path_is_ignored(): void
    {
        $user = User::create(['name' => 'Foto Test', 'email' => 'foto@example.test', 'password' => 'password123']);

        $this->actingAs($user)->postJson('/cart', [
            'type' => 'custom',
            'model_slug' => 'boots',
            'size' => 42,
            'selection' => ['kulit' => 1],
            'fit' => ['foot_photo_path' => '../../.env', 'left_length' => 26.4, 'notes' => 'agak sempit'],
        ])->assertOk();

        $items = $this->getJson('/sketch/cart')->json('items');
        $fit = $items[0]['configuration']['fit'];

        $this->assertArrayNotHasKey('foot_photo_path', $fit);
        $this->assertSame('26.4', (string) $fit['left_length']);
        $this->assertSame('agak sempit', $fit['notes']);
    }

    /**
     * Order yang belum dibayar tidak memakan kuota produksi harian.
     */
    public function test_unpaid_orders_do_not_consume_daily_capacity(): void
    {
        config()->set('shop.max_active_orders_per_user', 0);
        config()->set('shop.daily_production_capacity', 1);

        $user = User::create(['name' => 'Kuota Test', 'email' => 'kuota@example.test', 'password' => 'password123']);

        Order::create($this->orderAttributes($user, 'unpaid', 'pending'));

        $this->actingAs($user)->postJson('/cart', [
            'type' => 'preset',
            'model_slug' => 'boots',
            'size' => 42,
        ])->assertOk();

        $this->actingAs($user)->postJson('/checkout', $this->checkoutPayload())
            ->assertOk();
    }

    /**
     * Order yang sudah dibayar memakan kuota produksi dan menolak checkout baru.
     */
    public function test_paid_orders_consume_daily_capacity(): void
    {
        config()->set('shop.max_active_orders_per_user', 0);
        config()->set('shop.daily_production_capacity', 1);

        $user = User::create(['name' => 'Kuota Test', 'email' => 'kuota2@example.test', 'password' => 'password123']);

        Order::create($this->orderAttributes($user, 'paid', 'dp_paid'));

        $this->actingAs($user)->postJson('/cart', [
            'type' => 'preset',
            'model_slug' => 'boots',
            'size' => 42,
        ])->assertOk();

        $this->actingAs($user)->postJson('/checkout', $this->checkoutPayload())
            ->assertUnprocessable()
            ->assertJsonPath('errors.checkout.0', fn ($message) => str_contains($message, 'Kuota produksi'));
    }

    /**
     * Invoice mengirim header noindex dan Cache-Control no-store/private.
     */
    public function test_invoice_is_not_cacheable(): void
    {
        $user = User::create(['name' => 'Cache Test', 'email' => 'cache@example.test', 'password' => 'password123']);
        $order = Order::create($this->orderAttributes($user, 'cache', 'pending'));

        $this->actingAs($user)
            ->get("/orders/{$order->id}/invoice")
            ->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertHeader('Cache-Control', 'no-store, private');
    }

    /**
     * Registrasi memberi respons identik untuk email baru maupun yang sudah terdaftar.
     */
    public function test_registration_does_not_reveal_existing_email(): void
    {
        User::create(['name' => 'Sudah Ada', 'email' => 'ada@example.test', 'password' => 'password123']);

        $first = $this->postJson('/register', [
            'name' => 'Baru',
            'email' => 'belum-ada@example.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $second = $this->postJson('/register', [
            'name' => 'Baru',
            'email' => 'ada@example.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        // Respons identik: penyerang tidak bisa membedakan email terdaftar.
        $first->assertOk();
        $second->assertOk();
        $this->assertSame($first->json('message'), $second->json('message'));
        $this->assertSame($first->json('redirect'), $second->json('redirect'));
    }

    /**
     * Header keamanan standar (nosniff, frame-options, referrer-policy) tersedia.
     */
    public function test_security_headers_are_present(): void
    {
        $response = $this->get('/sketch/home');

        $response->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    /**
     * Ekspor CSV menetralkan sel yang berisi formula spreadsheet.
     */
    public function test_newsletter_export_neutralises_formula_cells(): void
    {
        NewsletterSubscriber::create([
            'email' => '=1+1@example.test',
            'source' => 'homepage',
            'confirmed_at' => now(),
        ]);

        $admin = User::create(['name' => 'Admin CSV', 'email' => 'admin-csv@example.test', 'password' => 'password123']);
        $admin->forceFill(['is_admin' => true])->save();

        $csv = $this->actingAs($admin)->get('/admin/newsletter/export')->streamedContent();

        $this->assertStringContainsString("'=1+1@example.test", $csv);
        $this->assertStringNotContainsString(',=1+1@example.test', $csv);
    }

    /**
     * Order yang dibatalkan tidak bisa diaktifkan ulang melalui pembaruan stage.
     */
    public function test_cancelled_order_cannot_be_reactivated_by_stage_update(): void
    {
        $admin = User::create(['name' => 'Admin Stage', 'email' => 'admin-stage@example.test', 'password' => 'password123']);
        $admin->forceFill(['is_admin' => true])->save();

        $user = User::create(['name' => 'Batal', 'email' => 'batal@example.test', 'password' => 'password123']);
        $order = Order::create([
            ...$this->orderAttributes($user, 'cancel-stage', 'pending'),
            'status' => 'cancelled',
            'cancelled_at' => now(),
        ]);

        $this->actingAs($admin)
            ->postJson("/admin/orders/{$order->id}/stage", ['stage' => 'stitching'])
            ->assertUnprocessable();

        $order->refresh();
        $this->assertSame('cancelled', $order->status);
        $this->assertSame('queued', $order->production_stage?->value ?? 'queued');
    }

    private function checkoutPayload(): array
    {
        return [
            'recipient_name' => 'Kuota Test',
            'phone' => '081234567890',
            'address' => 'Jl. Kuota No. 1',
            'city' => 'Depok',
            'postal_code' => '16411',
            'shipping_method' => 'jne-regular',
            'payment_method' => 'qris',
            'tos' => true,
        ];
    }

    private function orderAttributes(User $user, string $tag, string $paymentStatus): array
    {
        return [
            'number' => 'INV-'.strtoupper($tag).'-'.strtoupper(uniqid()),
            'user_id' => $user->id,
            'status' => $paymentStatus === 'dp_paid' ? 'production' : 'awaiting_payment',
            'payment_status' => $paymentStatus,
            'payment_method' => 'qris',
            'shipping_method' => 'jne-regular',
            'shipping_price' => 18000,
            'subtotal' => 1250000,
            'total' => 1268000,
            'dp_amount' => 634000,
            'recipient_name' => 'Kuota Test',
            'phone' => '081234567890',
            'address' => 'Jl. Kuota No. 1',
            'city' => 'Depok',
            'postal_code' => '16411',
        ];
    }
}
