<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class DownloaderTest extends TestCase
{
    use RefreshDatabase; // Resets database for every test

    protected function setUp(): void
    {
        parent::setUp();
        // Force Mock mode for tests
        config(['douyin.use_mock' => true]);
        Cache::flush();
    }

    public function test_homepage_loads_successfully(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);
        $response->assertSee('Download Douyin Videos');
    }

    public function test_valid_url_resolves_via_api(): void
    {
        $response = $this->postJson('/resolve', [
            'url' => 'https://v.douyin.com/46GW8ZmFKnc/'
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'ok' => true,
            ])
            ->assertJsonPath('video.author', 'Demo Creator');
    }

    public function test_invalid_url_returns_error(): void
    {
        $response = $this->postJson('/resolve', [
            'url' => 'https://youtube.com/watch?v=abc'
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'ok' => false,
                'code' => 'UNSUPPORTED_URL',
            ]);
    }

    public function test_rate_limiting_blocks_after_10_requests(): void
    {
        // Hit the limit (10 per minute)
        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/resolve', ['url' => 'https://v.douyin.com/46GW8ZmFKnc/']);
        }

        // The 11th request should be blocked with a 429
        $response = $this->postJson('/resolve', ['url' => 'https://v.douyin.com/46GW8ZmFKnc/']);
        
        $response->assertStatus(429)
            ->assertJson([
                'ok' => false,
                'code' => 'RATE_LIMITED'
            ]);
    }
}