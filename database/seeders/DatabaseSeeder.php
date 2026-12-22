<?php

namespace Database\Seeders;

use App\Enums\AddressType;
use App\Enums\ProductType;
use App\Models\Branch;
use App\Models\Business;
use App\Models\Category;
use App\Models\Customer;
use App\Models\CustomerAddress;
use App\Models\ExpenseCategory;
use App\Models\GstRate;
use App\Models\HsnCode;
use App\Models\Permission;
use App\Models\Product;
use App\Models\Role;
use App\Models\Supplier;
use App\Models\SupplierAddress;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $business = Business::updateOrCreate(
            ['gstin' => '24AABCA1234F1Z5'],
            [
                'name' => 'Apex Wholesale & Distribution',
                'legal_name' => 'Apex Wholesale & Distribution Pvt. Ltd.',
                'pan' => 'AABCA1234F',
                'email' => 'ops@apexwholesale.in',
                'phone' => '+91 79 4001 2200',
                'address_line_1' => 'Plot 42, GIDC Industrial Estate, Naroda',
                'city' => 'Ahmedabad',
                'state' => 'Gujarat',
                'state_code' => '24',
                'postal_code' => '382330',
                'country' => 'India',
                'currency_code' => 'INR',
                'currency_symbol' => '₹',
                'fiscal_year_start_month' => 4,
                'is_active' => true,
            ]
        );

        $gujaratHq = Branch::updateOrCreate(
            ['business_id' => $business->id, 'code' => 'GJ-HQ'],
            [
                'name' => 'Gujarat HQ',
                'gstin' => '24AABCA1234F1Z5',
                'email' => 'gujarat@apexwholesale.in',
                'phone' => '+91 79 4001 2201',
                'address_line_1' => 'Plot 42, GIDC Industrial Estate, Naroda',
                'city' => 'Ahmedabad',
                'state' => 'Gujarat',
                'state_code' => '24',
                'postal_code' => '382330',
                'is_head_office' => true,
                'is_active' => true,
            ]
        );

        $maharashtraBranch = Branch::updateOrCreate(
            ['business_id' => $business->id, 'code' => 'MH-BR'],
            [
                'name' => 'Maharashtra Branch',
                'gstin' => '27AABCA1234F1Z9',
                'email' => 'maharashtra@apexwholesale.in',
                'phone' => '+91 22 4890 1100',
                'address_line_1' => 'Unit 14, Gala Complex, Bhiwandi',
                'city' => 'Thane',
                'state' => 'Maharashtra',
                'state_code' => '27',
                'postal_code' => '421302',
                'is_head_office' => false,
                'is_active' => true,
            ]
        );

        Warehouse::updateOrCreate(
            ['business_id' => $business->id, 'code' => 'WH-AMD-01'],
            [
                'branch_id' => $gujaratHq->id,
                'name' => 'Ahmedabad Central Warehouse',
                'address' => 'Plot 42, GIDC Naroda, Ahmedabad, Gujarat 382330',
                'is_default' => true,
                'is_active' => true,
            ]
        );

        Warehouse::updateOrCreate(
            ['business_id' => $business->id, 'code' => 'WH-SRT-02'],
            [
                'branch_id' => $gujaratHq->id,
                'name' => 'Surat Dispatch Depot',
                'address' => 'Block B-7, Sachin GIDC, Surat, Gujarat 394230',
                'is_default' => false,
                'is_active' => true,
            ]
        );

        Warehouse::updateOrCreate(
            ['business_id' => $business->id, 'code' => 'WH-MUM-01'],
            [
                'branch_id' => $maharashtraBranch->id,
                'name' => 'Mumbai Bhiwandi Hub',
                'address' => 'Unit 14, Gala Complex, Bhiwandi, Maharashtra 421302',
                'is_default' => true,
                'is_active' => true,
            ]
        );

        $permissionsByModule = [
            'dashboard' => ['view'],
            'branches' => ['view', 'create', 'edit', 'delete'],
            'warehouses' => ['view', 'create', 'edit', 'delete'],
            'users' => ['view', 'create', 'edit', 'delete'],
            'roles' => ['view', 'edit'],
            'settings' => ['view', 'edit'],
            'products' => ['view', 'create', 'edit', 'delete'],
            'categories' => ['view', 'create', 'edit', 'delete'],
            'units' => ['view', 'create', 'edit', 'delete'],
            'hsn_codes' => ['view', 'create', 'edit', 'delete'],
            'gst_rates' => ['view', 'create', 'edit', 'delete'],
            'customers' => ['view', 'create', 'edit', 'delete'],
            'suppliers' => ['view', 'create', 'edit', 'delete'],
            'stocks' => ['view', 'adjust', 'transfer'],
            'sales' => ['view', 'create', 'edit', 'delete', 'return'],
            'purchases' => ['view', 'create', 'edit', 'delete', 'return'],
            'expenses' => ['view', 'create', 'edit', 'delete'],
            'reports' => ['view'],
            'audit_logs' => ['view'],
        ];

        $allPermissionIds = [];
        $permissionMap = [];

        foreach ($permissionsByModule as $module => $actions) {
            foreach ($actions as $action) {
                $slug = "{$module}.{$action}";
                $label = ucwords(str_replace('_', ' ', $module)).' — '.ucfirst($action);
                $permission = Permission::updateOrCreate(
                    ['slug' => $slug],
                    [
                        'name' => $label,
                        'module' => $module,
                        'description' => "Allow {$action} on {$module}",
                    ]
                );
                $allPermissionIds[] = $permission->id;
                $permissionMap[$slug] = $permission->id;
            }
        }

        $rolesConfig = [
            'admin' => [
                'name' => 'Admin',
                'description' => 'Full system administrator across all branches and settings',
                'permissions' => $allPermissionIds,
            ],
            'manager' => [
                'name' => 'Manager',
                'description' => 'Branch operations, inventory, sales, purchases, and staff management',
                'permissions' => collect($permissionMap)
                    ->except(['users.delete', 'roles.edit', 'settings.edit', 'branches.delete'])
                    ->values()
                    ->all(),
            ],
            'staff' => [
                'name' => 'Staff',
                'description' => 'Day-to-day billing, customer handling, and warehouse stock operations',
                'permissions' => collect($permissionMap)
                    ->only([
                        'dashboard.view',
                        'products.view', 'categories.view', 'units.view', 'hsn_codes.view', 'gst_rates.view',
                        'customers.view', 'customers.create', 'customers.edit',
                        'suppliers.view',
                        'stocks.view', 'stocks.adjust', 'stocks.transfer',
                        'sales.view', 'sales.create', 'sales.return',
                        'purchases.view', 'purchases.create',
                    ])
                    ->values()
                    ->all(),
            ],
            'accountant' => [
                'name' => 'Accountant',
                'description' => 'GST compliance, expense recording, financial reports, and audit logs',
                'permissions' => collect($permissionMap)
                    ->only([
                        'dashboard.view',
                        'products.view', 'customers.view', 'suppliers.view', 'hsn_codes.view', 'gst_rates.view',
                        'sales.view', 'purchases.view',
                        'expenses.view', 'expenses.create', 'expenses.edit',
                        'reports.view', 'audit_logs.view',
                    ])
                    ->values()
                    ->all(),
            ],
        ];

        $roles = [];
        foreach ($rolesConfig as $slug => $config) {
            $role = Role::updateOrCreate(
                ['slug' => $slug],
                [
                    'business_id' => $business->id,
                    'name' => $config['name'],
                    'description' => $config['description'],
                    'is_system' => true,
                ]
            );
            $role->permissions()->sync($config['permissions']);
            $roles[$slug] = $role;
        }

        $password = Hash::make('Password@123');

        $usersSeed = [
            [
                'email' => 'admin@bms.local',
                'name' => 'System Admin',
                'phone' => '+91 98250 10001',
                'role' => 'admin',
                'branches' => [$gujaratHq->id => ['is_default' => true], $maharashtraBranch->id => ['is_default' => false]],
            ],
            [
                'email' => 'manager@bms.local',
                'name' => 'Rajesh Patel',
                'phone' => '+91 98250 10002',
                'role' => 'manager',
                'branches' => [$gujaratHq->id => ['is_default' => true], $maharashtraBranch->id => ['is_default' => false]],
            ],
            [
                'email' => 'staff@bms.local',
                'name' => 'Priya Shah',
                'phone' => '+91 98250 10003',
                'role' => 'staff',
                'branches' => [$gujaratHq->id => ['is_default' => true]],
            ],
            [
                'email' => 'accountant@bms.local',
                'name' => 'Vikram Mehta',
                'phone' => '+91 98250 10004',
                'role' => 'accountant',
                'branches' => [$gujaratHq->id => ['is_default' => true], $maharashtraBranch->id => ['is_default' => false]],
            ],
        ];

        foreach ($usersSeed as $userData) {
            $user = User::updateOrCreate(
                ['email' => $userData['email']],
                [
                    'role_id' => $roles[$userData['role']]->id,
                    'name' => $userData['name'],
                    'phone' => $userData['phone'],
                    'is_active' => true,
                    'password' => $password,
                    'email_verified_at' => now(),
                ]
            );
            $user->branches()->sync($userData['branches']);
        }

        // Categories
        $categories = [];
        foreach ([
            ['slug' => 'electronics', 'name' => 'Electronics', 'description' => 'Computing, networking, and electrical equipment'],
            ['slug' => 'office-supplies', 'name' => 'Office Supplies', 'description' => 'Paper, stationery, and workplace consumables'],
            ['slug' => 'packaging', 'name' => 'Packaging Materials', 'description' => 'Corrugated boxes, tapes, and stretch wrap'],
            ['slug' => 'hardware', 'name' => 'Industrial Hardware', 'description' => 'Fasteners, tools, and fittings'],
        ] as $cat) {
            $categories[$cat['slug']] = Category::updateOrCreate(
                ['business_id' => $business->id, 'slug' => $cat['slug']],
                ['name' => $cat['name'], 'description' => $cat['description'], 'is_active' => true]
            );
        }

        // Units
        $units = [];
        foreach ([
            ['short_name' => 'PCS', 'name' => 'Pieces', 'allow_decimal' => false],
            ['short_name' => 'BOX', 'name' => 'Boxes', 'allow_decimal' => false],
            ['short_name' => 'KG', 'name' => 'Kilograms', 'allow_decimal' => true],
            ['short_name' => 'LTR', 'name' => 'Liters', 'allow_decimal' => true],
            ['short_name' => 'MTR', 'name' => 'Meters', 'allow_decimal' => true],
        ] as $u) {
            $units[$u['short_name']] = Unit::updateOrCreate(
                ['business_id' => $business->id, 'short_name' => $u['short_name']],
                ['name' => $u['name'], 'allow_decimal' => $u['allow_decimal'], 'is_active' => true]
            );
        }

        // HSN Codes
        $hsnCodes = [];
        foreach ([
            ['code' => '8471', 'description' => 'Automatic data processing machines and units'],
            ['code' => '8517', 'description' => 'Telephone sets, routers, and networking apparatus'],
            ['code' => '4819', 'description' => 'Cartons, boxes, cases, and packing containers of paperboard'],
            ['code' => '3923', 'description' => 'Articles for conveyance or packing of goods, of plastics'],
            ['code' => '7318', 'description' => 'Screws, bolts, nuts, and similar articles of iron or steel'],
        ] as $hsn) {
            $hsnCodes[$hsn['code']] = HsnCode::updateOrCreate(
                ['business_id' => $business->id, 'code' => $hsn['code']],
                ['description' => $hsn['description'], 'is_active' => true]
            );
        }

        // GST Rates (0, 5, 12, 18, 28)
        $gstRates = [];
        foreach ([
            ['name' => 'GST 0%', 'cgst' => 0, 'sgst' => 0, 'igst' => 0],
            ['name' => 'GST 5%', 'cgst' => 2.5, 'sgst' => 2.5, 'igst' => 5],
            ['name' => 'GST 12%', 'cgst' => 6, 'sgst' => 6, 'igst' => 12],
            ['name' => 'GST 18%', 'cgst' => 9, 'sgst' => 9, 'igst' => 18],
            ['name' => 'GST 28%', 'cgst' => 14, 'sgst' => 14, 'igst' => 28],
        ] as $rate) {
            $gstRates[$rate['name']] = GstRate::updateOrCreate(
                ['business_id' => $business->id, 'name' => $rate['name']],
                [
                    'cgst_rate' => $rate['cgst'],
                    'sgst_rate' => $rate['sgst'],
                    'igst_rate' => $rate['igst'],
                    'cess_rate' => 0,
                    'is_active' => true,
                ]
            );
        }

        // Sample Products
        $productsSeed = [
            [
                'sku' => 'ELC-RTR-001',
                'name' => 'Enterprise Gigabit Router 8-Port',
                'category' => 'electronics',
                'unit' => 'PCS',
                'hsn' => '8517',
                'gst' => 'GST 18%',
                'purchase_price' => 3200.00,
                'selling_price' => 4150.00,
                'mrp' => 4800.00,
                'reorder_level' => 10,
            ],
            [
                'sku' => 'ELC-MON-002',
                'name' => '24-inch IPS Business Monitor',
                'category' => 'electronics',
                'unit' => 'PCS',
                'hsn' => '8471',
                'gst' => 'GST 18%',
                'purchase_price' => 8500.00,
                'selling_price' => 10400.00,
                'mrp' => 12500.00,
                'reorder_level' => 8,
            ],
            [
                'sku' => 'PKG-BOX-003',
                'name' => '5-Ply Corrugated Shipping Box (18x14x12)',
                'category' => 'packaging',
                'unit' => 'BOX',
                'hsn' => '4819',
                'gst' => 'GST 12%',
                'purchase_price' => 420.00,
                'selling_price' => 560.00,
                'mrp' => 650.00,
                'reorder_level' => 25,
            ],
            [
                'sku' => 'PKG-WRP-004',
                'name' => 'Industrial Stretch Film Roll 500mm',
                'category' => 'packaging',
                'unit' => 'KG',
                'hsn' => '3923',
                'gst' => 'GST 18%',
                'purchase_price' => 135.00,
                'selling_price' => 175.00,
                'mrp' => 210.00,
                'reorder_level' => 50,
            ],
            [
                'sku' => 'HDW-BLT-005',
                'name' => 'SS304 Hex Bolt M10x40mm (Pack of 100)',
                'category' => 'hardware',
                'unit' => 'BOX',
                'hsn' => '7318',
                'gst' => 'GST 18%',
                'purchase_price' => 620.00,
                'selling_price' => 790.00,
                'mrp' => 920.00,
                'reorder_level' => 15,
            ],
            [
                'sku' => 'OFF-PPR-006',
                'name' => 'A4 Copier Paper 80 GSM (500 Sheets)',
                'category' => 'office-supplies',
                'unit' => 'BOX',
                'hsn' => '4819',
                'gst' => 'GST 12%',
                'purchase_price' => 1150.00,
                'selling_price' => 1420.00,
                'mrp' => 1600.00,
                'reorder_level' => 20,
            ],
        ];

        foreach ($productsSeed as $p) {
            Product::updateOrCreate(
                ['business_id' => $business->id, 'sku' => $p['sku']],
                [
                    'category_id' => $categories[$p['category']]->id,
                    'unit_id' => $units[$p['unit']]->id,
                    'hsn_code_id' => $hsnCodes[$p['hsn']]->id,
                    'gst_rate_id' => $gstRates[$p['gst']]->id,
                    'name' => $p['name'],
                    'product_type' => ProductType::GOODS,
                    'purchase_price' => $p['purchase_price'],
                    'selling_price' => $p['selling_price'],
                    'mrp' => $p['mrp'],
                    'reorder_level' => $p['reorder_level'],
                    'track_inventory' => true,
                    'is_active' => true,
                ]
            );
        }

        // Sample Customers
        $customersSeed = [
            [
                'name' => 'Navrang Tech Solutions',
                'company_name' => 'Navrang Tech Solutions LLP',
                'email' => 'procurement@navrangtech.in',
                'phone' => '+91 98240 55101',
                'gstin' => '24AABCN4512K1Z3',
                'pan' => 'AABCN4512K',
                'address' => ['line1' => '304, Titanium City Centre, Satellite', 'city' => 'Ahmedabad', 'state' => 'Gujarat', 'state_code' => '24', 'postal_code' => '380015'],
            ],
            [
                'name' => 'Sahyadri Logistics & Retail',
                'company_name' => 'Sahyadri Logistics Pvt. Ltd.',
                'email' => 'accounts@sahyadrilogistics.in',
                'phone' => '+91 98201 77202',
                'gstin' => '27AAECS8821M1Z7',
                'pan' => 'AAECS8821M',
                'address' => ['line1' => '18, MIDC Industrial Area, Andheri East', 'city' => 'Mumbai', 'state' => 'Maharashtra', 'state_code' => '27', 'postal_code' => '400093'],
            ],
            [
                'name' => 'Kaveri Industrial Distributors',
                'company_name' => 'Kaveri Industrial Distributors',
                'email' => 'orders@kaveridist.in',
                'phone' => '+91 98980 33404',
                'gstin' => '24AADCK1190P1Z1',
                'pan' => 'AADCK1190P',
                'address' => ['line1' => 'Plot 9, Makarpura GIDC', 'city' => 'Vadodara', 'state' => 'Gujarat', 'state_code' => '24', 'postal_code' => '390010'],
            ],
        ];

        foreach ($customersSeed as $c) {
            $customer = Customer::updateOrCreate(
                ['business_id' => $business->id, 'gstin' => $c['gstin']],
                [
                    'name' => $c['name'],
                    'company_name' => $c['company_name'],
                    'email' => $c['email'],
                    'phone' => $c['phone'],
                    'pan' => $c['pan'],
                    'is_active' => true,
                ]
            );

            CustomerAddress::updateOrCreate(
                ['customer_id' => $customer->id, 'address_type' => AddressType::BILLING],
                [
                    'address_line_1' => $c['address']['line1'],
                    'city' => $c['address']['city'],
                    'state' => $c['address']['state'],
                    'state_code' => $c['address']['state_code'],
                    'postal_code' => $c['address']['postal_code'],
                    'country' => 'India',
                    'is_default' => true,
                ]
            );
        }

        // Sample Suppliers
        $suppliersSeed = [
            [
                'name' => 'Bharat Peripherals Mfg.',
                'company_name' => 'Bharat Peripherals Manufacturing Ltd.',
                'email' => 'dispatch@bharatperipherals.in',
                'phone' => '+91 98111 44501',
                'gstin' => '27AAACB7741D1Z8',
                'pan' => 'AAACB7741D',
                'address' => ['line1' => 'Plot C-19, TTC Industrial Area, Navi Mumbai', 'city' => 'Navi Mumbai', 'state' => 'Maharashtra', 'state_code' => '27', 'postal_code' => '400705'],
            ],
            [
                'name' => 'Saurashtra Packaging Mills',
                'company_name' => 'Saurashtra Packaging Mills Pvt. Ltd.',
                'email' => 'sales@saurashtrapack.in',
                'phone' => '+91 98252 66802',
                'gstin' => '24AABCS3390R1Z2',
                'pan' => 'AABCS3390R',
                'address' => ['line1' => 'Survey 112, Shapar Veraval Industrial Zone', 'city' => 'Rajkot', 'state' => 'Gujarat', 'state_code' => '24', 'postal_code' => '360024'],
            ],
            [
                'name' => 'Deccan Fasteners & Steel',
                'company_name' => 'Deccan Fasteners & Steel Co.',
                'email' => 'supply@deccanfasteners.in',
                'phone' => '+91 98220 99103',
                'gstin' => '27AABCD6510L1Z4',
                'pan' => 'AABCD6510L',
                'address' => ['line1' => 'Sector 10, Bhosari MIDC', 'city' => 'Pune', 'state' => 'Maharashtra', 'state_code' => '27', 'postal_code' => '411026'],
            ],
        ];

        foreach ($suppliersSeed as $s) {
            $supplier = Supplier::updateOrCreate(
                ['business_id' => $business->id, 'gstin' => $s['gstin']],
                [
                    'name' => $s['name'],
                    'company_name' => $s['company_name'],
                    'email' => $s['email'],
                    'phone' => $s['phone'],
                    'pan' => $s['pan'],
                    'is_active' => true,
                ]
            );

            SupplierAddress::updateOrCreate(
                ['supplier_id' => $supplier->id, 'address_type' => AddressType::BILLING],
                [
                    'address_line_1' => $s['address']['line1'],
                    'city' => $s['address']['city'],
                    'state' => $s['address']['state'],
                    'state_code' => $s['address']['state_code'],
                    'postal_code' => $s['address']['postal_code'],
                    'country' => 'India',
                    'is_default' => true,
                ]
            );
        }

        // Basic Expense Categories
        foreach ([
            ['name' => 'Utilities & Electricity', 'description' => 'Branch and warehouse power, water, and internet'],
            ['name' => 'Logistics & Freight', 'description' => 'Inbound and outbound transport charges'],
            ['name' => 'Warehouse Rent', 'description' => 'Facility lease and maintenance charges'],
            ['name' => 'Office Maintenance', 'description' => 'General repairs and housekeeping'],
        ] as $expCat) {
            ExpenseCategory::updateOrCreate(
                ['business_id' => $business->id, 'name' => $expCat['name']],
                ['description' => $expCat['description'], 'is_active' => true]
            );
        }
    }
}
