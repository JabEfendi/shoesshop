<?php
/**
 * File: tests/Feature/AdminOrderTest.php
 * Ringkasan: File ini menguji endpoint admin untuk manajemen order: proteksi akses, daftar order, pencarian, penugasan shipment, pembaruan status/stage produksi, serta pemakaian endpoint JSON untuk SPA statis.
 */


namespace Tests\Feature;

use App\Enums\ProductionStage;
use App\Enums\ShipmentStatus;
use App\Models\Order;
use App\Models\User;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * File ini menguji endpoint admin untuk manajemen order: proteksi akses, daftar order, pencarian, penugasan shipment, pembaruan status/stage produksi, serta pemakaian endpoint JSON untuk SPA statis.
 */
class AdminOrderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(ProductSeeder::class);
    }

    private function user(string $email, bool $admin = false): User
    {
        $user = User::create(['name' => 'Admin Test', 'email' => $email, 'password' => 'password123']);

        if ($admin) {
            $user->forceFill(['is_admin' => true])->save();
        }

        return $user;
    }

    private function order(User $user, string $number = 'INV/ADMIN/00001'): Order
    {
        return Order::create([
            'number' => $number,
            'user_id' => $user->id,
            'status' => 'awaiting_payment',
            'payment_status' => 'pending',
            'payment_method' => 'qris',
            'shipping_method' => 'jne-regular',
            'shipping_price' => 18000,
            'subtotal' => 1000000,
            'total' => 1018000,
            'dp_amount' => 509000,
            'recipient_name' => 'Rafie Test',
            'phone' => '081234567890',
            'address' => 'Jl. Test No. 1',
            'city' => 'Depok',
            'postal_code' => '16411',
        ]);
    }

    /**
     * Tamu diarahkan ke /login dan customer biasa mendapat 403 saat membuka halaman admin order.
     */
    public function test_guests_are_redirected_and_customers_get_forbidden(): void
    {
        $this->get('/admin/orders')->assertRedirect('/login');

        $this->actingAs($this->user('customer@example.test'))->get('/admin/orders')->assertForbidden();
    }

    /**
     * Admin dapat membuka halaman daftar order lengkap dengan opsi kurir, stage, dan status.
     */
    public function test_admin_can_open_orders_page(): void
    {
        $admin = $this->user('admin@example.test', true);
        $this->order($this->user('buyer@example.test'));

        $this->actingAs($admin)
            ->get('/admin/orders')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Orders')
                ->has('orders', 1)
                ->has('options.couriers')
                ->has('options.stages')
                ->has('options.statuses')
            );
    }

    /**
     * Endpoint order admin mendukung pencarian nomor order dan mengembalikan meta pagination serta statistik.
     */
    public function test_admin_orders_support_search_and_pagination_meta(): void
    {
        $admin = $this->user('admin-search@example.test', true);
        $buyer = $this->user('buyer-search@example.test');

        $this->order($buyer);
        $this->order($buyer, 'INV/ADMIN/00002')->update(['recipient_name' => 'Nama Lain']);

        $this->actingAs($admin)
            ->getJson('/admin/orders?q=00002')
            ->assertOk()
            ->assertJsonCount(1, 'orders')
            ->assertJsonPath('orders.0.number', 'INV/ADMIN/00002')
            ->assertJsonPath('pagination.total', 1)
            ->assertJsonPath('stats.total', 2);
    }

    /**
     * Admin dapat menetapkan shipment dan memperbarui status pengiriman, lalu stage produksi ikut maju.
     */
    public function test_admin_can_assign_shipment_and_update_status(): void
    {
        $admin = $this->user('admin2@example.test', true);
        $order = $this->order($this->user('buyer2@example.test'));

        $this->actingAs($admin)
            ->post("/admin/orders/{$order->id}/shipment", [
                'courier' => 'jne',
                'service' => 'reg',
                'tracking_number' => 'jne 123456',
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('order_shipments', [
            'order_id' => $order->id,
            'courier' => 'jne',
            'service' => 'REG',
            'tracking_number' => 'JNE123456',
        ]);

        $this->actingAs($admin)
            ->post("/admin/orders/{$order->id}/status", [
                'status' => ShipmentStatus::InTransit->value,
                'note' => 'Transit Jakarta',
                'location' => 'Jakarta',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(ProductionStage::Shipped, $order->fresh()->production_stage);
        $this->assertDatabaseHas('order_tracking_events', [
            'status' => 'in_transit',
            'location' => 'Jakarta',
        ]);
    }

    /**
     * Admin dapat mengubah stage produksi; nomor resi yang tidak valid ditolak validasi.
     */
    public function test_admin_can_update_stage_and_resi_is_validated(): void
    {
        $admin = $this->user('admin3@example.test', true);
        $order = $this->order($this->user('buyer3@example.test'));

        $this->actingAs($admin)
            ->post("/admin/orders/{$order->id}/stage", ['stage' => ProductionStage::Soling->value])
            ->assertSessionHasNoErrors();

        $this->assertSame(ProductionStage::Soling, $order->fresh()->production_stage);

        $this->actingAs($admin)
            ->post("/admin/orders/{$order->id}/shipment", [
                'courier' => 'jne',
                'tracking_number' => 'bad resi!',
            ])
            ->assertSessionHasErrors('tracking_number');
    }

    /**
     * Customer biasa tidak boleh memanggil aksi admin dan stage order tetap tidak berubah.
     */
    public function test_customers_cannot_call_admin_actions(): void    {
        $order = $this->order($this->user('buyer4@example.test'));

        $this->actingAs($this->user('customer4@example.test'))
            ->post("/admin/orders/{$order->id}/stage", ['stage' => ProductionStage::Delivered->value])
            ->assertForbidden();

        $this->assertSame(ProductionStage::Queued, $order->fresh()->production_stage);
    }

    /**
     * Endpoint JSON admin dipakai SPA statis untuk melihat, menugaskan shipment, validasi 422, dan membaca resi.
     */
    public function test_static_spa_can_use_json_admin_endpoints(): void
    {
        $admin = $this->user('admin5@example.test', true);
        $order = $this->order($this->user('buyer5@example.test'));

        $this->actingAs($admin)
            ->getJson('/admin/orders')
            ->assertOk()
            ->assertJsonPath('orders.0.id', $order->id)
            ->assertJsonPath('me.email', 'admin5@example.test')
            ->assertJsonStructure(['orders', 'options' => ['couriers', 'stages', 'statuses'], 'tracking_meta']);

        $this->actingAs($admin)
            ->postJson("/admin/orders/{$order->id}/shipment", [
                'courier' => 'sicepat',
                'tracking_number' => 'SC123456789',
            ])
            ->assertOk()
            ->assertJsonPath('ok', true);

        $this->actingAs($admin)
            ->postJson("/admin/orders/{$order->id}/shipment", [
                'courier' => 'sicepat',
                'tracking_number' => 'no!',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('tracking_number');

        $this->actingAs($admin)
            ->getJson('/admin/orders')
            ->assertJsonPath('orders.0.shipment.tracking_number', 'SC123456789');
    }
}
