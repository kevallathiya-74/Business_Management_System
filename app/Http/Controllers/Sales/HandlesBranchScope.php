<?php

namespace App\Http\Controllers\Sales;

use App\Enums\AddressType;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Product;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Database\Eloquent\Collection;

trait HandlesBranchScope
{
    protected function accessibleBranches(User $user): Collection
    {
        if ($user->role?->slug === 'admin') {
            return Branch::where('is_active', true)
                ->orderByDesc('is_head_office')
                ->orderBy('name')
                ->get();
        }

        return $user->branches()
            ->where('branches.is_active', true)
            ->orderBy('name')
            ->get();
    }

    /**
     * @return list<int>
     */
    protected function accessibleBranchIds(User $user): array
    {
        return $this->accessibleBranches($user)->pluck('id')->map(fn ($id) => (int) $id)->all();
    }

    protected function authorizeBranch(User $user, int $branchId): void
    {
        if (! in_array($branchId, $this->accessibleBranchIds($user), true)) {
            abort(403, 'You do not have access to this branch.');
        }
    }

    protected function authorizeBranchAndWarehouse(User $user, int $branchId, int $warehouseId): void
    {
        $this->authorizeBranch($user, $branchId);

        $warehouseExists = Warehouse::where('id', $warehouseId)
            ->where('branch_id', $branchId)
            ->where('is_active', true)
            ->exists();

        if (! $warehouseExists) {
            abort(403, 'Selected warehouse does not belong to the selected branch or is inactive.');
        }
    }

    protected function salesFormPayloads(User $user): array
    {
        $branches = $this->accessibleBranches($user);
        $branchIds = $branches->pluck('id')->all();

        $warehouses = Warehouse::whereIn('branch_id', $branchIds ?: [0])
            ->where('is_active', true)
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get();

        $customers = Customer::with('addresses')
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $products = Product::with(['unit', 'hsnCode', 'gstRate'])
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $defaultBranchId = session('active_branch_id')
            ?? $branches->first()?->id
            ?? '';
        $defaultWarehouseId = $warehouses->firstWhere('branch_id', (int) $defaultBranchId)?->id
            ?? $warehouses->first()?->id
            ?? '';

        return [
            'branches' => $branches,
            'warehouses' => $warehouses,
            'defaultBranchId' => $defaultBranchId,
            'defaultWarehouseId' => $defaultWarehouseId,
            'branchPayload' => $branches->map(fn (Branch $b) => [
                'id' => (string) $b->id,
                'name' => $b->name,
                'code' => $b->code,
                'state_code' => $b->state_code,
            ])->values()->all(),
            'warehousePayload' => $warehouses->map(fn (Warehouse $w) => [
                'id' => (string) $w->id,
                'branch_id' => (string) $w->branch_id,
                'name' => $w->name,
            ])->values()->all(),
            'customerPayload' => $customers->map(function (Customer $c) {
                $billing = $c->addresses->firstWhere('address_type', AddressType::BILLING)
                    ?? $c->addresses->first();

                return [
                    'id' => (string) $c->id,
                    'name' => $c->name,
                    'gstin' => $c->gstin,
                    'state_code' => $billing?->state_code
                        ?? (($c->gstin && strlen($c->gstin) >= 2) ? substr($c->gstin, 0, 2) : null),
                ];
            })->values()->all(),
            'productPayload' => $products->map(fn (Product $p) => [
                'id' => (string) $p->id,
                'sku' => $p->sku,
                'barcode' => $p->barcode,
                'name' => $p->name,
                'unit' => $p->unit?->short_name ?? '',
                'hsn_code' => $p->hsnCode?->code ?? '',
                'selling_price' => (float) $p->selling_price,
                'cgst_rate' => (float) ($p->gstRate?->cgst_rate ?? 0),
                'sgst_rate' => (float) ($p->gstRate?->sgst_rate ?? 0),
                'igst_rate' => (float) ($p->gstRate?->igst_rate ?? 0),
                'cess_rate' => (float) ($p->gstRate?->cess_rate ?? 0),
            ])->values()->all(),
        ];
    }
}
