<?php
/**
 * File: tests/Feature/ShipmentTrackingTest.php
 * Ringkasan: File ini menguji pelacakan pengiriman: stage awal order, penugasan resi, pembaruan status dan event, deduplikasi event, sync provider, dashboard timeline, command artisan, dan backfill status lama.
 */


namespace Tests\Feature;

use App\Enums\ProductionStage;
use App\Enums\ShipmentStatus;
use App\Models\Order;
use App\Models\User;
use App\Shipping\ShipmentTracker;
use App\Shipping\ShippingConfig;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * File ini menguji pelacakan pengiriman: stage awal order, penugasan resi, pembaruan status dan event, deduplikasi event, sync provider, dashboard timeline, command artisan, dan backfill status lama.
 */
class ShipmentTrackingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(ProductSeeder::class);
    }

    private function makeOrder(User $user): Order
    {
        return Order::create([
            'number' => 'INV/TEST/00001',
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
     * Order baru default berada pada stage produksi queued.
     */
    public function test_new_order_defaults_to_queued_production_stage(): void
    {
        $order = $this->makeOrder(User::create(['name' => 'A', 'email' => 'a@example.test', 'password' => 'password123']));

        $this->assertSame(ProductionStage::Queued, $order->fresh()->production_stage);
    }

    /**
     * Penugasan shipment menyimpan kurir dan resi serta menyediakan deep link pelacakan.
     */
    public function test_assign_shipment_stores_courier_and_resi(): void
    {
        $order = $this->makeOrder(User::create(['name' => 'B', 'email' => 'b@example.test', 'password' => 'password123']));

        $shipment = app(ShipmentTracker::class)->assign($order, [
            'courier' => 'jne',
            'service' => 'REG',
            'tracking_number' => 'JNE123456789',
        ]);

        $this->assertSame('jne', $shipment->courier);
        $this->assertSame('JNE123456789', $shipment->tracking_number);
        $this->assertSame(ShipmentStatus::Pending, $shipment->status);
        $this->assertDatabaseHas('order_shipments', ['order_id' => $order->id, 'courier' => 'jne']);

        $link = ShippingConfig::deepLink('jne', 'JNE123456789');
        $this->assertNotNull($link);
        $this->assertStringContainsString('JNE123456789', $link);
    }

    /**
     * Pembaruan status mencatat event dan memajukan stage produksi hingga delivered.
     */
    public function test_status_update_records_event_and_advances_production_stage(): void
    {
        $order = $this->makeOrder(User::create(['name' => 'C', 'email' => 'c@example.test', 'password' => 'password123']));
        $tracker = app(ShipmentTracker::class);

        $shipment = $tracker->assign($order, ['courier' => 'jne', 'tracking_number' => 'JNE0001']);

        $tracker->updateStatus($shipment, ShipmentStatus::InTransit, 'Paket transit Jakarta');
        $order->refresh();

        $this->assertSame(ShipmentStatus::InTransit, $shipment->fresh()->status);
        $this->assertSame(ProductionStage::Shipped, $order->production_stage);
        $this->assertSame('shipped', $order->status);
        $this->assertCount(1, $shipment->fresh()->events);

        $tracker->updateStatus($shipment, ShipmentStatus::Delivered);
        $order->refresh();

        $this->assertSame(ProductionStage::Delivered, $order->production_stage);
        $this->assertSame('completed', $order->status);
        $this->assertCount(2, $shipment->fresh()->events);
        $this->assertNotNull($shipment->fresh()->delivered_at);
    }

    /**
     * Event dengan dedupe key sama tidak dicatat dua kali.
     */
    public function test_duplicate_events_are_not_recorded_twice(): void
    {
        $order = $this->makeOrder(User::create(['name' => 'D', 'email' => 'd@example.test', 'password' => 'password123']));
        $tracker = app(ShipmentTracker::class);
        $shipment = $tracker->assign($order, ['courier' => 'jne', 'tracking_number' => 'JNE0002']);

        $payload = ['status' => 'in_transit', 'description' => 'Transit', 'occurred_at' => now(), 'dedupe_key' => 'same-key'];

        $this->assertNotNull($tracker->recordEvent($shipment, $payload));
        $this->assertNull($tracker->recordEvent($shipment, $payload));
        $this->assertCount(1, $shipment->fresh()->events);
    }

    /**
     * Sinkronisasi provider manual berjalan aman tanpa auto-sync.
     */
    public function test_manual_provider_sync_is_safe_noop(): void
    {
        $order = $this->makeOrder(User::create(['name' => 'E', 'email' => 'e@example.test', 'password' => 'password123']));
        $tracker = app(ShipmentTracker::class);
        $shipment = $tracker->assign($order, ['courier' => 'jne', 'tracking_number' => 'JNE0003']);

        $result = $tracker->sync($shipment);

        $this->assertFalse($result->ok);
        $this->assertFalse($tracker->canAutoSync());
    }

    /**
     * Dashboard order menampilkan timeline pelacakan dan data shipment.
     */
    public function test_order_dashboard_exposes_timeline_and_shipment(): void    {
        $user = User::create(['name' => 'F', 'email' => 'f@example.test', 'password' => 'password123']);
        $order = $this->makeOrder($user);

        $tracker = app(ShipmentTracker::class);
        $shipment = $tracker->assign($order, ['courier' => 'jne', 'service' => 'REG', 'tracking_number' => 'JNE0004']);
        $tracker->updateStatus($shipment, ShipmentStatus::PickedUp, 'Dijemput kurir');

        $response = $this->actingAs($user)->get('/sketch/account/orders');

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('Sketch/OrderDashboard')
            ->has('orders', 1)
            ->has('orders.0.tracking.steps', 8)
            ->where('orders.0.tracking.shipment.tracking_number', 'JNE0004')
            ->where('orders.0.tracking.shipment.courier', 'jne')
            ->where('orders.0.tracking.shipment.status', 'picked_up')
            ->has('orders.0.tracking.shipment.events', 1)
        );
    }

    /**
     * Command shipping:assign menormalkan nomor resi dan menolak format yang salah.
     */
    public function test_assign_command_validates_and_normalizes_resi(): void
    {
        $order = $this->makeOrder(User::create(['name' => 'G', 'email' => 'g@example.test', 'password' => 'password123']));

        $this->artisan('shipping:assign', [
            'order' => $order->number,
            '--courier' => 'jne',
            '--resi' => 'jne 123456',
        ])->assertSuccessful();

        $this->assertDatabaseHas('order_shipments', [
            'order_id' => $order->id,
            'tracking_number' => 'JNE123456',
        ]);

        $this->artisan('shipping:assign', [
            'order' => $order->number,
            '--courier' => 'jne',
            '--resi' => 'bad!resi',
        ])->assertFailed();
    }

    /**
     * Command backfill memetakan status order lama ke stage produksi.
     */
    public function test_backfill_maps_legacy_order_status_to_stage(): void
    {
        $user = User::create(['name' => 'H', 'email' => 'h@example.test', 'password' => 'password123']);
        $order = $this->makeOrder($user);

        $order->forceFill([
            'status' => 'shipped',
            'production_stage' => ProductionStage::Queued,
            'production_stage_updated_at' => null,
        ])->save();

        $this->artisan('shipping:backfill', ['--dry-run' => true])->assertSuccessful();
        $this->assertSame(ProductionStage::Queued, $order->fresh()->production_stage);

        $this->artisan('shipping:backfill')->assertSuccessful();
        $this->assertSame(ProductionStage::Shipped, $order->fresh()->production_stage);
        $this->assertNotNull($order->fresh()->production_stage_updated_at);
    }

    /**
     * Backfill melewati order yang sudah dikelola oleh tracker.
     */
    public function test_backfill_skips_orders_already_managed_by_tracker(): void    {
        $user = User::create(['name' => 'I', 'email' => 'i@example.test', 'password' => 'password123']);
        $order = $this->makeOrder($user);
        $tracker = app(ShipmentTracker::class);

        $tracker->advanceProduction($order, ProductionStage::Soling);
        $order->forceFill(['status' => 'shipped'])->save();

        $this->artisan('shipping:backfill')->assertSuccessful();

        $this->assertSame(ProductionStage::Soling, $order->fresh()->production_stage);
    }

    /**
     * Endpoint JSON dashboard order memasok data pelacakan ke SPA statis.
     */
    public function test_order_dashboard_json_endpoint_feeds_static_spa(): void
    {
        $user = User::create(['name' => 'J', 'email' => 'j@example.test', 'password' => 'password123']);
        $order = $this->makeOrder($user);
        $shipment = app(ShipmentTracker::class)->assign($order, ['courier' => 'jne', 'tracking_number' => 'JNE777']);
        app(ShipmentTracker::class)->updateStatus($shipment, ShipmentStatus::InTransit, 'Transit');

        $this->getJson('/sketch/account/orders')->assertUnauthorized();

        $this->actingAs($user)
            ->getJson('/sketch/account/orders')
            ->assertOk()
            ->assertJsonPath('orders.0.id', $order->number)
            ->assertJsonPath('orders.0.tracking.shipment.tracking_number', 'JNE777')
            ->assertJsonStructure(['orders', 'tracking_meta' => ['provider', 'auto_sync']]);
    }
}
