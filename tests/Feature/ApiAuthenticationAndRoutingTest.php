<?php

namespace Tests\Feature;

use App\Models\ApiToken;
use App\Models\Branch;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Tests\TestCase;

class ApiAuthenticationAndRoutingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_root_route_shows_login_for_guests_and_redirects_authenticated_users(): void
    {
        $guestResponse = $this->get('/');
        $guestResponse->assertOk();
        $guestResponse->assertSee('Aarambh Billing');
        $guestResponse->assertSee('aarambh-logo.jpeg');
        $guestResponse->assertDontSee('BMS Ledger');

        $admin = User::where('email', 'admin@bms.local')->firstOrFail();
        $authResponse = $this->actingAs($admin)->get('/');
        $authResponse->assertRedirect(route('dashboard'));
    }

    public function test_api_health_endpoint_is_public(): void
    {
        $this->getJson('/api/v1/health')
            ->assertOk()
            ->assertJson(['status' => 'ok']);
    }

    public function test_api_login_me_and_logout_flow_with_hashed_token(): void
    {
        $loginResponse = $this->postJson('/api/v1/auth/login', [
            'email' => 'admin@bms.local',
            'password' => 'Password@123',
            'device_name' => 'phpunit',
        ]);

        $loginResponse->assertOk()
            ->assertJsonStructure([
                'token',
                'token_type',
                'expires_at',
                'user' => ['id', 'name', 'email', 'role'],
            ]);

        $plainToken = $loginResponse->json('token');
        $this->assertDatabaseHas('api_tokens', [
            'token_hash' => hash('sha256', $plainToken),
            'name' => 'phpunit',
        ]);
        $this->assertDatabaseMissing('api_tokens', [
            'token_hash' => $plainToken,
        ]);

        $this->withToken($plainToken)
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('user.email', 'admin@bms.local');

        $this->withToken($plainToken)
            ->postJson('/api/v1/auth/logout')
            ->assertOk();

        $this->withToken($plainToken)
            ->getJson('/api/v1/auth/me')
            ->assertUnauthorized();
    }

    public function test_api_rejects_missing_expired_and_inactive_user_tokens(): void
    {
        $this->getJson('/api/v1/auth/me')->assertUnauthorized();
        $this->withToken('invalid-token')->getJson('/api/v1/auth/me')->assertUnauthorized();

        $user = User::where('email', 'staff@bms.local')->firstOrFail();
        $expiredPlain = bin2hex(random_bytes(32));
        ApiToken::create([
            'user_id' => $user->id,
            'name' => 'expired',
            'token_hash' => hash('sha256', $expiredPlain),
            'expires_at' => now()->subMinute(),
        ]);

        $this->withToken($expiredPlain)->getJson('/api/v1/auth/me')->assertUnauthorized();

        $activePlain = bin2hex(random_bytes(32));
        ApiToken::create([
            'user_id' => $user->id,
            'name' => 'active',
            'token_hash' => hash('sha256', $activePlain),
            'expires_at' => now()->addDay(),
        ]);

        $user->update(['is_active' => false]);
        $this->withToken($activePlain)->getJson('/api/v1/auth/me')->assertForbidden();
    }

    public function test_api_login_rate_limits_after_five_failures(): void
    {
        $email = 'api-throttle@bms.local';
        $key = Str::transliterate(Str::lower($email)).'|127.0.0.1';
        RateLimiter::clear($key);

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/auth/login', [
                'email' => $email,
                'password' => 'wrong',
            ])->assertStatus(422);
        }

        $this->postJson('/api/v1/auth/login', [
            'email' => $email,
            'password' => 'wrong',
        ])->assertStatus(429);

        RateLimiter::clear($key);
    }

    public function test_api_enforces_rbac_and_branch_scoping(): void
    {
        $staff = User::where('email', 'staff@bms.local')->firstOrFail();
        $staffToken = bin2hex(random_bytes(32));
        ApiToken::create([
            'user_id' => $staff->id,
            'name' => 'staff-device',
            'token_hash' => hash('sha256', $staffToken),
            'expires_at' => now()->addDay(),
        ]);

        $this->withToken($staffToken)
            ->getJson('/api/v1/products')
            ->assertOk();

        // Staff lacks branches.view
        $this->withToken($staffToken)
            ->getJson('/api/v1/branches')
            ->assertForbidden();

        $otherBranch = Branch::whereNotIn('id', $staff->branches()->pluck('branches.id'))->first();
        if ($otherBranch) {
            $this->withToken($staffToken)
                ->getJson('/api/v1/sales-invoices?branch_id='.$otherBranch->id)
                ->assertForbidden();
        }
    }
}
