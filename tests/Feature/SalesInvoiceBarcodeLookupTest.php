<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Business;
use App\Models\Permission;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SalesInvoiceBarcodeLookupTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Business $business;

    private Branch $branch;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        $this->admin = User::where('email', 'admin@bms.local')->firstOrFail();
        $this->business = Business::firstOrFail();
        $this->branch = Branch::where('business_id', $this->business->id)->firstOrFail();
        $this->product = Product::where('business_id', $this->business->id)
            ->where('is_active', true)
            ->firstOrFail();

        if (! $this->product->barcode) {
            $this->product->update(['barcode' => '8901234567890']);
        }
    }

    public function test_barcode_lookup_requires_authentication(): void
    {
        $response = $this->getJson(route('sales-invoices.barcode-lookup', [
            'barcode' => $this->product->barcode,
            'branch_id' => $this->branch->id,
        ]));

        $response->assertUnauthorized();
    }

    public function test_barcode_lookup_returns_minimal_product_fields_without_purchase_price(): void
    {
        $response = $this->actingAs($this->admin)->getJson(route('sales-invoices.barcode-lookup', [
            'barcode' => $this->product->barcode,
            'branch_id' => $this->branch->id,
        ]));

        $response->assertOk()
            ->assertJsonStructure([
                'product' => [
                    'id',
                    'sku',
                    'barcode',
                    'name',
                    'unit',
                    'hsn_code',
                    'selling_price',
                    'cgst_rate',
                    'sgst_rate',
                    'igst_rate',
                    'cess_rate',
                ],
            ])
            ->assertJsonMissingPath('product.purchase_price');

        $productData = $response->json('product');
        $this->assertSame((string) $this->product->id, $productData['id']);
        $this->assertSame($this->product->barcode, $productData['barcode']);
        $this->assertSame([
            'id',
            'sku',
            'barcode',
            'name',
            'unit',
            'hsn_code',
            'selling_price',
            'cgst_rate',
            'sgst_rate',
            'igst_rate',
            'cess_rate',
        ], array_keys($productData));
    }

    public function test_barcode_lookup_returns_404_when_product_is_missing(): void
    {
        $response = $this->actingAs($this->admin)->getJson(route('sales-invoices.barcode-lookup', [
            'barcode' => 'NON-EXISTENT-BARCODE-999',
            'branch_id' => $this->branch->id,
        ]));

        $response->assertNotFound();
    }

    public function test_barcode_lookup_returns_422_when_product_is_inactive(): void
    {
        $this->product->update(['is_active' => false]);

        $response = $this->actingAs($this->admin)->getJson(route('sales-invoices.barcode-lookup', [
            'barcode' => $this->product->barcode,
            'branch_id' => $this->branch->id,
        ]));

        $response->assertStatus(422)
            ->assertJsonPath('message', 'This product is unavailable.');
    }

    public function test_barcode_lookup_enforces_business_scope(): void
    {
        $otherBusiness = Business::create([
            'name' => 'Other Business Ltd',
            'legal_name' => 'Other Business Ltd',
            'is_active' => true,
        ]);

        $otherProduct = $this->product->replicate();
        $otherProduct->business_id = $otherBusiness->id;
        $otherProduct->sku = 'OTHER-SKU-001';
        $otherProduct->barcode = '9998887776661';
        $otherProduct->save();

        $response = $this->actingAs($this->admin)->getJson(route('sales-invoices.barcode-lookup', [
            'barcode' => '9998887776661',
            'branch_id' => $this->branch->id,
        ]));

        $response->assertNotFound();
    }

    public function test_barcode_lookup_enforces_branch_access_and_permission(): void
    {
        $noCreateRole = Role::create([
            'name' => 'No Sales Create',
            'slug' => 'no-sales-create',
            'description' => 'Test role without sales create/edit',
        ]);

        $viewer = User::factory()->create([
            'role_id' => $noCreateRole->id,
            'is_active' => true,
        ]);
        $viewer->branches()->attach($this->branch->id);

        $this->actingAs($viewer)->getJson(route('sales-invoices.barcode-lookup', [
            'barcode' => $this->product->barcode,
            'branch_id' => $this->branch->id,
        ]))->assertForbidden();

        $salesCreatePermId = Permission::where('slug', 'sales.create')->value('id');
        $salesRole = Role::create([
            'name' => 'Branch Sales',
            'slug' => 'branch-sales-test',
            'description' => 'Test role with sales create',
        ]);
        if ($salesCreatePermId) {
            $salesRole->permissions()->attach($salesCreatePermId);
        }

        $salesUser = User::factory()->create([
            'role_id' => $salesRole->id,
            'is_active' => true,
        ]);

        // User has sales.create permission, but NOT access to $this->branch
        $this->actingAs($salesUser)->getJson(route('sales-invoices.barcode-lookup', [
            'barcode' => $this->product->barcode,
            'branch_id' => $this->branch->id,
        ]))->assertForbidden();
    }

    public function test_barcode_lookup_validates_max_length(): void
    {
        $response = $this->actingAs($this->admin)->getJson(route('sales-invoices.barcode-lookup', [
            'barcode' => str_repeat('A', 81),
            'branch_id' => $this->branch->id,
        ]));

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['barcode']);
    }

    public function test_sales_invoice_create_page_includes_scanner_ui(): void
    {
        $response = $this->actingAs($this->admin)->get(route('sales-invoices.create'));

        $response->assertOk()
            ->assertSee('Scan Product')
            ->assertSee('pos-barcode-reader')
            ->assertSee('Barcode scanner input');
    }
}
