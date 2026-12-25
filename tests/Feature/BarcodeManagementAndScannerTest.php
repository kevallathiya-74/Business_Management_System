<?php

namespace Tests\Feature;

use App\Enums\ProductType;
use App\Models\Branch;
use App\Models\Business;
use App\Models\Category;
use App\Models\GstRate;
use App\Models\HsnCode;
use App\Models\Permission;
use App\Models\Product;
use App\Models\Role;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BarcodeManagementAndScannerTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Business $business;

    private Branch $branch;

    private Category $category;

    private Unit $unit;

    private HsnCode $hsn;

    private GstRate $gst;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        $this->admin = User::where('email', 'admin@bms.local')->firstOrFail();
        $this->business = Business::firstOrFail();
        $this->branch = Branch::where('business_id', $this->business->id)->firstOrFail();
        $this->category = Category::where('business_id', $this->business->id)->firstOrFail();
        $this->unit = Unit::where('business_id', $this->business->id)->firstOrFail();
        $this->hsn = HsnCode::where('business_id', $this->business->id)->firstOrFail();
        $this->gst = GstRate::where('business_id', $this->business->id)->firstOrFail();
    }

    private function productPayload(array $overrides = []): array
    {
        return array_merge([
            'category_id' => $this->category->id,
            'unit_id' => $this->unit->id,
            'hsn_code_id' => $this->hsn->id,
            'gst_rate_id' => $this->gst->id,
            'sku' => 'BC-TEST-'.uniqid(),
            'name' => 'Barcode Test Product',
            'product_type' => ProductType::GOODS->value,
            'purchase_price' => 120.00,
            'selling_price' => 180.00,
            'mrp' => 200.00,
            'reorder_level' => 5,
            'track_inventory' => true,
            'is_active' => true,
        ], $overrides);
    }

    public function test_product_auto_generates_code_128_barcode_and_renders_svg(): void
    {
        $response = $this->actingAs($this->admin)->post(route('products.store'), $this->productPayload([
            'sku' => 'AUTO-BC-001',
            'barcode' => '',
            'barcode_format' => 'CODE_128',
            'barcode_source' => 'system',
        ]));

        $product = Product::where('sku', 'AUTO-BC-001')->firstOrFail();
        $response->assertRedirect(route('products.show', $product));

        $this->assertSame('AUTO-BC-001', $product->barcode);
        $this->assertSame('CODE_128', $product->barcode_format);
        $this->assertSame('system', $product->barcode_source);

        $this->actingAs($this->admin)
            ->get(route('products.show', $product))
            ->assertOk()
            ->assertSee('<svg', false)
            ->assertSee('Print Label');

        // Fallback to ABM-{businessId}-{seq} when SKU is already taken as another product's barcode
        $this->actingAs($this->admin)->post(route('products.store'), $this->productPayload([
            'sku' => 'AUTO-BC-002',
            'barcode' => 'AUTO-BC-003',
            'barcode_format' => 'CODE_128',
            'barcode_source' => 'manufacturer',
        ]))->assertRedirect();

        $this->actingAs($this->admin)->post(route('products.store'), $this->productPayload([
            'sku' => 'AUTO-BC-003',
            'barcode' => '',
            'barcode_format' => 'CODE_128',
            'barcode_source' => 'system',
        ]))->assertRedirect();

        $fallbackProduct = Product::where('sku', 'AUTO-BC-003')->firstOrFail();
        $this->assertMatchesRegularExpression('/^ABM-\d+-\d{6}$/', (string) $fallbackProduct->barcode);
    }

    public function test_ean_13_and_ean_8_check_digit_validation(): void
    {
        // Invalid EAN-13 check digit
        $this->actingAs($this->admin)
            ->post(route('products.store'), $this->productPayload([
                'sku' => 'EAN13-BAD',
                'barcode' => '8901234567891',
                'barcode_format' => 'EAN_13',
                'barcode_source' => 'manufacturer',
            ]))
            ->assertSessionHasErrors('barcode');

        // Valid EAN-13 check digit
        $this->actingAs($this->admin)
            ->post(route('products.store'), $this->productPayload([
                'sku' => 'EAN13-GOOD',
                'barcode' => '8901234567890',
                'barcode_format' => 'EAN_13',
                'barcode_source' => 'manufacturer',
            ]))
            ->assertRedirect();

        $this->assertDatabaseHas('products', [
            'sku' => 'EAN13-GOOD',
            'barcode' => '8901234567890',
            'barcode_format' => 'EAN_13',
        ]);

        // Invalid EAN-8 check digit
        $this->actingAs($this->admin)
            ->post(route('products.store'), $this->productPayload([
                'sku' => 'EAN8-BAD',
                'barcode' => '96385075',
                'barcode_format' => 'EAN_8',
                'barcode_source' => 'manufacturer',
            ]))
            ->assertSessionHasErrors('barcode');

        // Valid EAN-8 check digit
        $this->actingAs($this->admin)
            ->post(route('products.store'), $this->productPayload([
                'sku' => 'EAN8-GOOD',
                'barcode' => '96385074',
                'barcode_format' => 'EAN_8',
                'barcode_source' => 'manufacturer',
            ]))
            ->assertRedirect();

        $this->assertDatabaseHas('products', [
            'sku' => 'EAN8-GOOD',
            'barcode' => '96385074',
            'barcode_format' => 'EAN_8',
        ]);
    }

    public function test_duplicate_barcode_prevention_is_scoped_to_business(): void
    {
        $this->actingAs($this->admin)->post(route('products.store'), $this->productPayload([
            'sku' => 'DUP-BC-1',
            'barcode' => '8901234567890',
            'barcode_format' => 'EAN_13',
            'barcode_source' => 'manufacturer',
        ]))->assertRedirect();

        // Same business -> rejected
        $this->actingAs($this->admin)->post(route('products.store'), $this->productPayload([
            'sku' => 'DUP-BC-2',
            'barcode' => '8901234567890',
            'barcode_format' => 'EAN_13',
            'barcode_source' => 'manufacturer',
        ]))->assertSessionHasErrors('barcode');

        // Different business -> allowed
        $otherBusiness = Business::create([
            'name' => 'Second Store',
            'legal_name' => 'Second Store Pvt Ltd',
            'state_code' => '29',
            'state_name' => 'Karnataka',
            'is_active' => true,
        ]);
        $otherUnit = Unit::create([
            'business_id' => $otherBusiness->id,
            'name' => 'Piece',
            'short_name' => 'PCS',
            'is_active' => true,
        ]);

        $otherProduct = Product::create([
            'business_id' => $otherBusiness->id,
            'unit_id' => $otherUnit->id,
            'sku' => 'OTHER-DUP-1',
            'barcode' => '8901234567890',
            'barcode_format' => 'EAN_13',
            'barcode_source' => 'manufacturer',
            'name' => 'Other Store Item',
            'product_type' => ProductType::GOODS->value,
            'purchase_price' => 50,
            'selling_price' => 80,
            'reorder_level' => 1,
            'is_active' => true,
        ]);

        $this->assertSame('8901234567890', $otherProduct->barcode);
    }

    public function test_bulk_label_print_authorization_and_quantity_limits(): void
    {
        $product = Product::where('business_id', $this->business->id)->firstOrFail();
        $product->update([
            'barcode' => '8901234567890',
            'barcode_format' => 'EAN_13',
            'barcode_source' => 'manufacturer',
        ]);

        // Unauthenticated -> login redirect
        $this->post(route('products.labels'), ['ids' => [$product->id]])
            ->assertRedirect(route('login'));

        // User without products.view permission -> 403
        $noPermRole = Role::create([
            'name' => 'No Product View',
            'slug' => 'no-product-view-test',
            'description' => 'Test role without products.view',
        ]);
        $noPermUser = User::factory()->create([
            'role_id' => $noPermRole->id,
            'is_active' => true,
        ]);
        $this->actingAs($noPermUser)
            ->post(route('products.labels'), ['ids' => [$product->id]])
            ->assertForbidden();

        // > 100 products rejected
        $this->actingAs($this->admin)
            ->post(route('products.labels'), [
                'ids' => range(1, 101),
            ])
            ->assertSessionHasErrors('ids');

        // Quantity > 100 rejected
        $this->actingAs($this->admin)
            ->post(route('products.labels'), [
                'ids' => [$product->id],
                'quantities' => [$product->id => 101],
            ])
            ->assertSessionHasErrors("quantities.{$product->id}");

        // Quantity < 1 rejected
        $this->actingAs($this->admin)
            ->post(route('products.labels'), [
                'ids' => [$product->id],
                'quantities' => [$product->id => 0],
            ])
            ->assertSessionHasErrors("quantities.{$product->id}");

        // Valid request renders print sheet with SVG
        $this->actingAs($this->admin)
            ->post(route('products.labels'), [
                'ids' => [$product->id],
                'quantities' => [$product->id => 3],
                'label_size' => 'small',
            ])
            ->assertOk()
            ->assertSee($product->name)
            ->assertSee('8901234567890')
            ->assertSee('<svg', false);
    }

    public function test_pos_barcode_lookup_auth_rbac_scope_inactive_no_purchase_price_and_rate_limit(): void
    {
        $product = Product::where('business_id', $this->business->id)
            ->where('is_active', true)
            ->firstOrFail();
        $product->update([
            'barcode' => '96385074',
            'barcode_format' => 'EAN_8',
            'barcode_source' => 'manufacturer',
        ]);

        // Unauthenticated -> 401
        $this->getJson(route('sales-invoices.barcode-lookup', [
            'barcode' => '96385074',
            'branch_id' => $this->branch->id,
        ]))->assertUnauthorized();

        // RBAC without sales.create|sales.edit -> 403
        $viewerRole = Role::create([
            'name' => 'No Sales Access',
            'slug' => 'no-sales-access-test',
            'description' => 'Role without sales permissions',
        ]);
        $viewer = User::factory()->create([
            'role_id' => $viewerRole->id,
            'is_active' => true,
        ]);
        $viewer->branches()->attach($this->branch->id);

        $this->actingAs($viewer)
            ->getJson(route('sales-invoices.barcode-lookup', [
                'barcode' => '96385074',
                'branch_id' => $this->branch->id,
            ]))
            ->assertForbidden();

        // Cross-branch -> 403
        $otherBranch = Branch::create([
            'business_id' => $this->business->id,
            'name' => 'Unauthorized Branch',
            'code' => 'UNAUTH-BR',
            'state_code' => '27',
            'state_name' => 'Maharashtra',
            'is_active' => true,
        ]);
        $salesRole = Role::create([
            'name' => 'Branch Sales Operator',
            'slug' => 'branch-sales-operator-test',
            'description' => 'Role with sales.create permission',
        ]);
        $salesCreatePermId = Permission::where('slug', 'sales.create')->value('id');
        if ($salesCreatePermId) {
            $salesRole->permissions()->attach($salesCreatePermId);
        }
        $restrictedSeller = User::factory()->create([
            'role_id' => $salesRole->id,
            'is_active' => true,
        ]);
        $restrictedSeller->branches()->attach($this->branch->id);

        $this->actingAs($restrictedSeller)
            ->getJson(route('sales-invoices.barcode-lookup', [
                'barcode' => '96385074',
                'branch_id' => $otherBranch->id,
            ]))
            ->assertForbidden();

        // Cross-business -> 404
        $otherBusiness = Business::create([
            'name' => 'Remote Business',
            'legal_name' => 'Remote Business Pvt Ltd',
            'state_code' => '29',
            'state_name' => 'Karnataka',
            'is_active' => true,
        ]);
        $otherUnit = Unit::create([
            'business_id' => $otherBusiness->id,
            'name' => 'Box',
            'short_name' => 'BOX',
            'is_active' => true,
        ]);
        Product::create([
            'business_id' => $otherBusiness->id,
            'unit_id' => $otherUnit->id,
            'sku' => 'REMOTE-999',
            'barcode' => 'REMOTE-BC-999',
            'barcode_format' => 'CODE_128',
            'barcode_source' => 'system',
            'name' => 'Remote Item',
            'product_type' => ProductType::GOODS->value,
            'purchase_price' => 10,
            'selling_price' => 20,
            'reorder_level' => 1,
            'is_active' => true,
        ]);

        $this->actingAs($this->admin)
            ->getJson(route('sales-invoices.barcode-lookup', [
                'barcode' => 'REMOTE-BC-999',
                'branch_id' => $this->branch->id,
            ]))
            ->assertNotFound();

        // Valid lookup -> 200 without purchase_price
        $okResponse = $this->actingAs($restrictedSeller)
            ->getJson(route('sales-invoices.barcode-lookup', [
                'barcode' => '96385074',
                'branch_id' => $this->branch->id,
            ]));

        $okResponse->assertOk()
            ->assertJsonPath('product.barcode', '96385074')
            ->assertJsonMissingPath('product.purchase_price');

        // Inactive product -> 422
        $product->update(['is_active' => false]);
        $this->actingAs($restrictedSeller)
            ->getJson(route('sales-invoices.barcode-lookup', [
                'barcode' => '96385074',
                'branch_id' => $this->branch->id,
            ]))
            ->assertStatus(422)
            ->assertJsonPath('message', 'This product is unavailable.');

        // Rate limit (throttle:60,1): 58 more requests (total 60) succeed/422, 61st returns 429
        for ($i = 0; $i < 57; $i++) {
            $this->actingAs($restrictedSeller)
                ->getJson(route('sales-invoices.barcode-lookup', [
                    'barcode' => '96385074',
                    'branch_id' => $this->branch->id,
                ]));
        }

        $this->actingAs($restrictedSeller)
            ->getJson(route('sales-invoices.barcode-lookup', [
                'barcode' => '96385074',
                'branch_id' => $this->branch->id,
            ]))
            ->assertStatus(429);
    }
}
