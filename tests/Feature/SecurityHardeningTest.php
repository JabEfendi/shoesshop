<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_forgot_password_does_not_reveal_missing_email(): void
    {
        $this->postJson('/forgot-password', ['email' => 'tidak-ada@example.test'])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('message', 'Jika email terdaftar, tautan reset kata sandi sudah dikirim.');
    }

    public function test_auth_is_limited_per_ip_across_many_emails(): void
    {
        for ($i = 0; $i < 20; $i++) {
            $this->postJson('/login', ['email' => "spray{$i}@example.test", 'password' => 'salah-terus'])
                ->assertUnprocessable();
        }

        $this->postJson('/login', ['email' => 'spray-new@example.test', 'password' => 'salah-terus'])
            ->assertTooManyRequests();
    }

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
