<?php
/**
 * File: tests/Feature/InvoiceTest.php
 * Ringkasan: File ini menguji akses invoice order: pemilik dapat membuka, customer lain ditolak, admin dapat membuka invoice mana pun, dan tamu diarahkan ke login.
 */


namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * File ini menguji akses invoice order: pemilik dapat membuka, customer lain ditolak, admin dapat membuka invoice mana pun, dan tamu diarahkan ke login.
 */
class InvoiceTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Pemilik order dapat membuka invoice dan melihat nomor order serta tombol cetak PDF.
     */
    public function test_owner_can_open_invoice(): void
    {
        $order = $this->makeOrder();

        $this->actingAs($order->user)
            ->get("/orders/{$order->id}/invoice")
            ->assertOk()
            ->assertSee($order->number)
            ->assertSee('Cetak / Simpan PDF');
    }

    /**
     * Customer lain tidak boleh membuka invoice order milik orang lain.
     */
    public function test_other_customer_cannot_open_invoice(): void
    {
        $order = $this->makeOrder();
        $other = $this->makeUser('other');

        $this->actingAs($other)
            ->get("/orders/{$order->id}/invoice")
            ->assertForbidden();
    }

    /**
     * Admin dapat membuka invoice order mana pun.
     */
    public function test_admin_can_open_any_invoice(): void
    {
        $order = $this->makeOrder();
        $admin = $this->makeUser('admin');
        $admin->forceFill(['is_admin' => true])->save();

        $this->actingAs($admin)
            ->get("/orders/{$order->id}/invoice")
            ->assertOk();
    }

    /**
     * Tamu diarahkan ke halaman login saat membuka invoice.
     */
    public function test_guest_is_redirected_to_login(): void
    {
        $order = $this->makeOrder();

        $this->get("/orders/{$order->id}/invoice")->assertRedirect('/login');
    }

    private function makeUser(string $prefix): User
    {
        return User::create([
            'name' => ucfirst($prefix),
            'email' => $prefix.uniqid().'@example.test',
            'password' => 'password123',
        ]);
    }

    private function makeOrder(): Order
    {
        $user = $this->makeUser('customer');

        return Order::create([
            'number' => 'INV-INVOICE-'.strtoupper(uniqid()),
            'user_id' => $user->id,
            'status' => 'awaiting_payment',
            'payment_status' => 'pending',
            'payment_method' => 'qris',
            'shipping_method' => 'jne-regular',
            'shipping_price' => 18000,
            'subtotal' => 1000000,
            'total' => 1018000,
            'dp_amount' => 509000,
            'recipient_name' => 'Customer Invoice',
            'phone' => '081234567890',
            'address' => 'Jl. Invoice No. 1',
            'city' => 'Depok',
            'postal_code' => '16411',
        ]);
    }
}
