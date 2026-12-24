<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductionDeploymentConfigTest extends TestCase
{
    use RefreshDatabase;

    public function test_health_check_endpoint_returns_ok(): void
    {
        $this->get('/up')->assertOk();
    }

    public function test_trusted_proxy_headers_resolve_https_and_forwarded_client_ip(): void
    {
        $response = $this->withServerVariables([
            'REMOTE_ADDR' => '172.18.0.2',
            'HTTP_X_FORWARDED_FOR' => '203.0.113.10',
            'HTTP_X_FORWARDED_PROTO' => 'https',
            'HTTP_X_FORWARDED_HOST' => 'teammatch.example.com',
            'HTTP_X_FORWARDED_PORT' => '443',
        ])->get('/login');

        $response->assertOk();
        $this->assertTrue(request()->isSecure());
        $this->assertSame('203.0.113.10', request()->ip());
        $this->assertSame('https://teammatch.example.com/login', request()->fullUrl());
    }

    public function test_authenticated_layout_renders_public_reverb_meta_tags_without_secret(): void
    {
        config([
            'broadcasting.default' => 'reverb',
            'broadcasting.connections.reverb.key' => 'pub-reverb-key-123',
            'broadcasting.connections.reverb.secret' => 'super-secret-reverb-never-expose',
            'broadcasting.connections.reverb.public' => [
                'host' => 'teammatch.example.com',
                'port' => 443,
                'scheme' => 'https',
            ],
        ]);

        $student = User::factory()->create([
            'role' => UserRole::STUDENT,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        StudentProfile::factory()->create([
            'user_id' => $student->id,
            'profile_completion' => 80,
        ]);

        $response = $this->actingAs($student)->get(route('student.dashboard'));

        $response->assertOk();
        $response->assertSee('<meta name="reverb-key" content="pub-reverb-key-123">', false);
        $response->assertSee('<meta name="reverb-host" content="teammatch.example.com">', false);
        $response->assertSee('<meta name="reverb-port" content="443">', false);
        $response->assertSee('<meta name="reverb-scheme" content="https">', false);
        $response->assertDontSee('super-secret-reverb-never-expose', false);
    }

    public function test_reverb_allowed_origins_is_non_empty_string_array(): void
    {
        $origins = config('reverb.apps.apps.0.allowed_origins');

        $this->assertIsArray($origins);
        $this->assertNotEmpty($origins);
        $this->assertContainsOnlyString($origins);
    }
}
