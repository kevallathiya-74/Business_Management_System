<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Customer;
use App\Models\Product;
use App\Models\SalesInvoice;
use App\Models\User;
use App\Models\Warehouse;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Tests\TestCase;

class AuthenticationAndRbacTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_active_user_can_login_and_logout(): void
    {
        $response = $this->post(route('login.attempt'), [
            'email' => 'admin@bms.local',
            'password' => 'Password@123',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
        $this->assertNotNull(session('active_branch_id'));

        $logoutResponse = $this->post(route('logout'));
        $logoutResponse->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_invalid_credentials_are_rejected(): void
    {
        $response = $this->from(route('login'))->post(route('login.attempt'), [
            'email' => 'admin@bms.local',
            'password' => 'WrongPassword!',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_inactive_user_cannot_login_and_is_blocked_if_authenticated(): void
    {
        $user = User::where('email', 'staff@bms.local')->firstOrFail();
        $user->update(['is_active' => false]);

        $loginResponse = $this->from(route('login'))->post(route('login.attempt'), [
            'email' => 'staff@bms.local',
            'password' => 'Password@123',
        ]);

        $loginResponse->assertSessionHasErrors('email');
        $this->assertGuest();

        // Even if forced into session, active middleware logs out and redirects to login
        $response = $this->actingAs($user)->get(route('dashboard'));
        $response->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_login_rate_limiting_blocks_after_five_failed_attempts(): void
    {
        $email = 'ratelimit@bms.local';
        $key = Str::transliterate(Str::lower($email)) . '|127.0.0.1';
        RateLimiter::clear($key);

        for ($i = 0; $i < 5; $i++) {
            $response = $this->from(route('login'))->post(route('login.attempt'), [
                'email' => $email,
                'password' => 'bad-pass',
            ]);
            $response->assertSessionHasErrors('email');
        }

        // 6th attempt must be throttled
        $throttled = $this->from(route('login'))->post(route('login.attempt'), [
            'email' => $email,
            'password' => 'bad-pass',
        ]);

        $throttled->assertSessionHasErrors('email');
        $errorMessage = session('errors')->first('email');
        $this->assertStringContainsString('Too many login attempts', $errorMessage);

        RateLimiter::clear($key);
    }

    public function test_role_permissions_for_admin_manager_staff_and_accountant(): void
    {
        $admin = User::where('email', 'admin@bms.local')->firstOrFail();
        $manager = User::where('email', 'manager@bms.local')->firstOrFail();
        $staff = User::where('email', 'staff@bms.local')->firstOrFail();
        $accountant = User::where('email', 'accountant@bms.local')->firstOrFail();

        // Admin can access settings, branches, users, reports, products
        $this->actingAs($admin)->get(route('businesses.index'))->assertOk();
        $this->actingAs($admin)->get(route('branches.index'))->assertOk();
        $this->actingAs($admin)->get(route('users.index'))->assertOk();
        $this->actingAs($admin)->get(route('reports.index'))->assertOk();

        // Manager can view products and reports, but cannot edit settings or delete users
        $this->actingAs($manager)->get(route('products.index'))->assertOk();
        $this->actingAs($manager)->get(route('reports.index'))->assertOk();
        $this->actingAs($manager)->put(route('settings.business.update'), [])->assertForbidden();
        $this->actingAs($manager)->delete(route('users.destroy', $staff))->assertForbidden();

        // Staff can view dashboard/products/sales/stocks, but cannot access reports, expenses, or create products
        $staffDash = $this->actingAs($staff)->get(route('dashboard'));
        $staffDash->assertOk();
        $staffDash->assertSee('Sales invoices');
        $staffDash->assertDontSee('Users &amp; roles', false);
        $staffDash->assertDontSee(route('expenses.index'), false);
        $staffDash->assertDontSee(route('reports.index'), false);
        $this->actingAs($staff)->get(route('products.index'))->assertOk();
        $this->actingAs($staff)->get(route('sales-invoices.index'))->assertOk();
        $this->actingAs($staff)->get(route('stocks.index'))->assertOk();
        $this->actingAs($staff)->get(route('reports.index'))->assertForbidden();
        $this->actingAs($staff)->get(route('expenses.index'))->assertForbidden();
        $this->actingAs($staff)->get(route('products.create'))->assertForbidden();

        // Accountant can view reports and expenses, but cannot create sales or adjust stocks
        $accDash = $this->actingAs($accountant)->get(route('dashboard'));
        $accDash->assertOk();
        $accDash->assertSee('Reports');
        $accDash->assertDontSee(route('stocks.index'), false);
        $accDash->assertDontSee(route('users.index'), false);
        $this->actingAs($accountant)->get(route('reports.index'))->assertOk();
        $this->actingAs($accountant)->get(route('expenses.index'))->assertOk();
        $this->actingAs($accountant)->get(route('sales-invoices.create'))->assertForbidden();
        $this->actingAs($accountant)->get(route('stock-adjustments.create'))->assertForbidden();
    }

    public function test_cross_branch_and_warehouse_access_returns_403(): void
    {
        // Staff only has access to GJ-HQ (Gujarat HQ), NOT MH-BR (Maharashtra Branch)
        $staff = User::where('email', 'staff@bms.local')->firstOrFail();
        $mhBranch = Branch::where('code', 'MH-BR')->firstOrFail();
        $mhWarehouse = Warehouse::where('branch_id', $mhBranch->id)->firstOrFail();
        $customer = Customer::firstOrFail();
        $product = Product::firstOrFail();

        // Cannot switch active branch to MH-BR
        $this->actingAs($staff)
            ->post(route('active-branch.switch'), ['branch_id' => $mhBranch->id])
            ->assertForbidden();

        // Cannot create sales invoice in MH-BR / WH-MUM-01
        $this->actingAs($staff)
            ->post(route('sales-invoices.store'), [
                'branch_id' => $mhBranch->id,
                'warehouse_id' => $mhWarehouse->id,
                'customer_id' => $customer->id,
                'invoice_date' => now()->toDateString(),
                'action' => 'draft',
                'items' => [
                    [
                        'product_id' => $product->id,
                        'quantity' => 1,
                        'unit_price' => 1000,
                    ],
                ],
            ])
            ->assertForbidden();

        // Cannot view a sales invoice belonging to MH-BR
        $mhInvoice = SalesInvoice::create([
            'business_id' => $mhBranch->business_id,
            'branch_id' => $mhBranch->id,
            'warehouse_id' => $mhWarehouse->id,
            'customer_id' => $customer->id,
            'invoice_number' => 'INV-MH-TEST-001',
            'invoice_date' => now()->toDateString(),
            'status' => 'draft',
            'created_by' => $staff->id,
        ]);

        $this->actingAs($staff)
            ->get(route('sales-invoices.show', $mhInvoice))
            ->assertForbidden();

        // Cannot adjust stock in MH warehouse
        $this->actingAs($staff)
            ->post(route('stock-adjustments.store'), [
                'warehouse_id' => $mhWarehouse->id,
                'adjustment_date' => now()->toDateString(),
                'reason' => 'Unauthorized cross-branch test',
                'items' => [
                    [
                        'product_id' => $product->id,
                        'quantity_change' => 5,
                        'unit_cost' => 100,
                    ],
                ],
            ])
            ->assertForbidden();
    }
}
