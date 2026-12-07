<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CorsTest extends TestCase
{
    #[DataProvider('allowedOriginsProvider')]
    public function test_api_preflight_allows_configured_and_localhost_origins(string $origin): void
    {
        $response = $this->withHeaders([
            'Origin' => $origin,
            'Access-Control-Request-Method' => 'POST',
            'Access-Control-Request-Headers' => 'Content-Type, Authorization',
        ])->options('/api/login');

        $response->assertStatus(204);
        $response->assertHeader('Access-Control-Allow-Origin', $origin);
        $response->assertHeader('Access-Control-Allow-Methods', 'POST');
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function allowedOriginsProvider(): array
    {
        return [
            'vite 5176' => ['http://localhost:5176'],
            'vite dynamic localhost port' => ['http://localhost:5180'],
            'loopback ip' => ['http://127.0.0.1:5176'],
            'production domain' => ['https://ema-coffee.drogatech.com'],
        ];
    }

    public function test_api_preflight_omits_allow_origin_for_untrusted_origin(): void
    {
        $response = $this->withHeaders([
            'Origin' => 'https://untrusted.example.com',
            'Access-Control-Request-Method' => 'POST',
        ])->options('/api/login');

        $response->assertStatus(204);
        $response->assertHeaderMissing('Access-Control-Allow-Origin');
    }

    public function test_api_post_response_includes_cors_header_for_localhost_5176(): void
    {
        $response = $this->withHeaders([
            'Origin' => 'http://localhost:5176',
        ])->postJson('/api/login', []);

        $response->assertStatus(422);
        $response->assertHeader('Access-Control-Allow-Origin', 'http://localhost:5176');
    }
}
