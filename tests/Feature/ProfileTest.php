<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_open_profile(): void
    {
        $this->get('/sketch/account/profile')->assertRedirect('/login');
    }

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

    public function test_password_change_rejects_wrong_current_password(): void
    {
        $user = $this->makeUser('wrongpass');

        $this->actingAs($user)->putJson('/account/password', [
            'current_password' => 'salah',
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ])->assertUnprocessable()->assertJsonValidationErrors('current_password');
    }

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

    private function makeUser(string $prefix): User
    {
        return User::create([
            'name' => ucfirst($prefix),
            'email' => $prefix.uniqid().'@example.test',
            'password' => 'password123',
        ]);
    }
}
