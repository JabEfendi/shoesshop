<?php

namespace Tests\Feature;

use App\Models\NewsletterSubscriber;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NewsletterTest extends TestCase
{
    use RefreshDatabase;

    public function test_visitor_can_subscribe_and_duplicate_is_idempotent(): void
    {
        $this->postJson('/newsletter', ['email' => 'Reader@Example.Test', 'source' => 'footer'])
            ->assertOk()
            ->assertJsonPath('ok', true);

        $this->assertDatabaseHas('newsletter_subscribers', [
            'email' => 'reader@example.test',
            'source' => 'footer',
        ]);

        $this->postJson('/newsletter', ['email' => 'reader@example.test'])->assertOk();
        $this->assertSame(1, NewsletterSubscriber::query()->count());
    }

    public function test_honeypot_is_silently_ignored(): void
    {
        $this->postJson('/newsletter', ['email' => 'bot@example.test', 'website' => 'https://spam.test'])
            ->assertOk();

        $this->assertSame(0, NewsletterSubscriber::query()->count());
    }

    public function test_subscribe_is_rate_limited(): void
    {
        for ($i = 1; $i <= 3; $i++) {
            $this->postJson('/newsletter', ['email' => "reader{$i}@example.test"])->assertOk();
        }

        $this->postJson('/newsletter', ['email' => 'reader4@example.test'])->assertTooManyRequests();
    }

    public function test_admin_can_export_subscribers_as_csv(): void
    {
        NewsletterSubscriber::create([
            'email' => 'export@example.test',
            'source' => 'homepage',
            'confirmed_at' => now(),
        ]);

        $admin = User::create(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'password123']);
        $admin->forceFill(['is_admin' => true])->save();

        $response = $this->actingAs($admin)->get('/admin/newsletter/export');

        $response->assertOk();
        $response->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString('export@example.test', $response->streamedContent());
    }
}
