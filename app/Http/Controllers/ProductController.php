<?php

namespace App\Http\Controllers;

use App\Enums\ProductType;
use App\Http\Requests\Masters\StoreProductRequest;
use App\Http\Requests\Masters\UpdateProductRequest;
use App\Models\Business;
use App\Models\Category;
use App\Models\GstRate;
use App\Models\HsnCode;
use App\Models\Product;
use App\Models\Unit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ProductController extends Controller
{
    private function resolveBusinessId(Request $request): int
    {
        return (int) (session('active_business_id')
            ?? $request->user()?->branches()->value('branches.business_id')
            ?? Business::query()->value('id')
            ?? 1);
    }

    private function formLookups(int $businessId): array
    {
        return [
            'categories' => Category::query()->where('business_id', $businessId)->where('is_active', true)->orderBy('name')->get(),
            'units' => Unit::query()->where('business_id', $businessId)->where('is_active', true)->orderBy('name')->get(),
            'hsnCodes' => HsnCode::query()->where('business_id', $businessId)->where('is_active', true)->orderBy('code')->get(),
            'gstRates' => GstRate::query()->where('business_id', $businessId)->where('is_active', true)->orderBy('igst_rate')->get(),
            'productTypes' => ProductType::cases(),
        ];
    }

    public function index(Request $request): View
    {
        Gate::authorize('products.view');

        $businessId = $this->resolveBusinessId($request);
        $search = trim((string) $request->input('search', ''));
        $categoryId = $request->input('category_id', '');
        $productType = $request->input('product_type', '');
        $status = $request->input('status', '');

        $products = Product::query()
            ->where('business_id', $businessId)
            ->with(['category', 'unit', 'hsnCode', 'gstRate'])
            ->withSum('stocks as total_stock', 'quantity')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($q) use ($search): void {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('sku', 'like', "%{$search}%")
                        ->orWhere('barcode', 'like', "%{$search}%");
                });
            })
            ->when($categoryId !== '', fn ($query) => $query->where('category_id', $categoryId))
            ->when($productType !== '', fn ($query) => $query->where('product_type', $productType))
            ->when($status !== '', fn ($query) => $query->where('is_active', $status === 'active'))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $categories = Category::query()
            ->where('business_id', $businessId)
            ->orderBy('name')
            ->get();

        $productTypes = ProductType::cases();

        return view('products.index', compact(
            'products',
            'categories',
            'productTypes',
            'search',
            'categoryId',
            'productType',
            'status'
        ));
    }

    public function create(Request $request): View
    {
        Gate::authorize('products.create');

        return view('products.create', $this->formLookups($this->resolveBusinessId($request)));
    }

    public function store(StoreProductRequest $request): RedirectResponse
    {
        Gate::authorize('products.create');

        $data = $request->validated();
        $data['business_id'] = $this->resolveBusinessId($request);

        $product = Product::create($data);

        return redirect()
            ->route('products.show', $product)
            ->with('success', "Product \"{$product->name}\" ({$product->sku}) created successfully.");
    }

    private function authorizeBusinessScope(Request $request, Product $product): void
    {
        abort_unless((int) $product->business_id === $this->resolveBusinessId($request), 403);
    }

    public function show(Request $request, Product $product): View
    {
        Gate::authorize('products.view');
        $this->authorizeBusinessScope($request, $product);

        $product->load([
            'category',
            'unit',
            'hsnCode',
            'gstRate',
            'stocks.warehouse.branch',
        ]);

        $totalStock = (float) $product->stocks->sum('quantity');

        return view('products.show', compact('product', 'totalStock'));
    }

    public function edit(Request $request, Product $product): View
    {
        Gate::authorize('products.edit');
        $this->authorizeBusinessScope($request, $product);

        return view('products.edit', array_merge(
            ['product' => $product],
            $this->formLookups((int) $product->business_id)
        ));
    }

    public function update(UpdateProductRequest $request, Product $product): RedirectResponse
    {
        Gate::authorize('products.edit');
        $this->authorizeBusinessScope($request, $product);

        $product->update($request->validated());

        return redirect()
            ->route('products.show', $product)
            ->with('success', "Product \"{$product->name}\" updated successfully.");
    }

    public function destroy(Request $request, Product $product): RedirectResponse
    {
        Gate::authorize('products.delete');
        $this->authorizeBusinessScope($request, $product);

        $name = $product->name;
        $product->delete();

        return redirect()
            ->route('products.index')
            ->with('success', "Product \"{$name}\" deleted.");
    }
}
