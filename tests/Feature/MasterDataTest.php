<?php

namespace Tests\Feature;

use App\Enums\ProductType;
use App\Models\Category;
use App\Models\Customer;
use App\Models\GstRate;
use App\Models\HsnCode;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MasterDataTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->admin = User::where('email', 'admin@bms.local')->firstOrFail();
    }

    public function test_product_crud_lifecycle(): void
    {
        $category = Category::firstOrFail();
        $unit = Unit::firstOrFail();
        $hsn = HsnCode::firstOrFail();
        $gst = GstRate::firstOrFail();

        // Create
        $createRes = $this->actingAs($this->admin)->post(route('products.store'), [
            'category_id' => $category->id,
            'unit_id' => $unit->id,
            'hsn_code_id' => $hsn->id,
            'gst_rate_id' => $gst->id,
            'sku' => 'tst-crud-001',
            'name' => 'Test Network Switch',
            'product_type' => ProductType::GOODS->value,
            'purchase_price' => 1500.00,
            'selling_price' => 2100.00,
            'mrp' => 2500.00,
            'reorder_level' => 5,
            'track_inventory' => true,
            'is_active' => true,
        ]);

        $product = Product::where('sku', 'TST-CRUD-001')->firstOrFail();
        $createRes->assertRedirect(route('products.show', $product));
        $this->assertSame('Test Network Switch', $product->name);

        // Read
        $this->actingAs($this->admin)
            ->get(route('products.show', $product))
            ->assertOk()
            ->assertSee('TST-CRUD-001')
            ->assertSee('Test Network Switch');

        // Update
        $updateRes = $this->actingAs($this->admin)->put(route('products.update', $product), [
            'category_id' => $category->id,
            'unit_id' => $unit->id,
            'hsn_code_id' => $hsn->id,
            'gst_rate_id' => $gst->id,
            'sku' => 'TST-CRUD-001',
            'name' => 'Test Network Switch Pro',
            'product_type' => ProductType::GOODS->value,
            'purchase_price' => 1600.00,
            'selling_price' => 2250.00,
            'mrp' => 2600.00,
            'reorder_level' => 10,
            'track_inventory' => true,
            'is_active' => true,
        ]);

        $updateRes->assertRedirect(route('products.show', $product));
        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'name' => 'Test Network Switch Pro',
            'selling_price' => 2250.00,
        ]);

        // Delete (soft delete)
        $deleteRes = $this->actingAs($this->admin)->delete(route('products.destroy', $product));
        $deleteRes->assertRedirect(route('products.index'));
        $this->assertSoftDeleted('products', ['id' => $product->id]);
    }

    public function test_duplicate_sku_is_rejected(): void
    {
        $existing = Product::firstOrFail();
        $unit = Unit::firstOrFail();

        $response = $this->actingAs($this->admin)->post(route('products.store'), [
            'unit_id' => $unit->id,
            'sku' => strtolower($existing->sku), // prepareForValidation uppercases SKU
            'name' => 'Duplicate SKU Product',
            'product_type' => ProductType::GOODS->value,
            'purchase_price' => 100,
            'selling_price' => 150,
            'reorder_level' => 1,
        ]);

        $response->assertSessionHasErrors('sku');
    }

    public function test_gstin_validation_accepts_valid_and_rejects_invalid_gstin(): void
    {
        // Invalid GSTIN
        $invalidRes = $this->actingAs($this->admin)->post(route('customers.store'), [
            'name' => 'Bad GSTIN Customer',
            'gstin' => 'INVALID12345678',
            'billing_address_line_1' => '123 Main St',
            'billing_city' => 'Ahmedabad',
            'billing_state' => 'Gujarat',
            'billing_state_code' => '24',
        ]);
        $invalidRes->assertSessionHasErrors('gstin');

        // Valid GSTIN (15-char Indian GSTIN format)
        $validRes = $this->actingAs($this->admin)->post(route('customers.store'), [
            'name' => 'Valid GSTIN Customer',
            'gstin' => '24AABCU9603R1ZM',
            'billing_address_line_1' => '123 Main St',
            'billing_city' => 'Ahmedabad',
            'billing_state' => 'Gujarat',
            'billing_state_code' => '24',
            'billing_country' => 'India',
        ]);
        $validRes->assertSessionHasNoErrors();

        $customer = Customer::where('gstin', '24AABCU9603R1ZM')->firstOrFail();
        $validRes->assertRedirect(route('customers.show', $customer));
    }

    public function test_customer_and_supplier_ledgers_exclude_payment_and_balance_fields(): void
    {
        $customer = Customer::firstOrFail();
        $supplier = Supplier::firstOrFail();

        $customerRes = $this->actingAs($this->admin)->get(route('customers.show', $customer));
        $customerRes->assertOk();
        $customerRes->assertViewHas('ledgerEntries');
        $customerRes->assertDontSee('Opening Balance');
        $customerRes->assertDontSee('Credit Limit');
        $customerRes->assertDontSee('Outstanding Balance');
        $customerRes->assertDontSee('Payment Status');

        $supplierRes = $this->actingAs($this->admin)->get(route('suppliers.show', $supplier));
        $supplierRes->assertOk();
        $supplierRes->assertViewHas('ledgerEntries');
        $supplierRes->assertDontSee('Opening Balance');
        $supplierRes->assertDontSee('Credit Limit');
        $supplierRes->assertDontSee('Outstanding Balance');
        $supplierRes->assertDontSee('Payment Status');
    }
}
