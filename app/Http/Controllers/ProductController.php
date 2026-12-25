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
use App\Services\Barcode\BarcodeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use InvalidArgumentException;

class ProductController extends Controller
{
    public function __construct(
        private readonly BarcodeService $barcodeService,
    ) {}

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
            'barcodeFormats' => BarcodeService::SUPPORTED_FORMATS,
            'barcodeSources' => BarcodeService::SUPPORTED_SOURCES,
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

        $businessId = $this->resolveBusinessId($request);
        $data = $request->validated();
        $data['business_id'] = $businessId;
        $data['barcode_format'] = $data['barcode_format'] ?? BarcodeService::FORMAT_CODE_128;
        $data['barcode_source'] = $data['barcode_source'] ?? BarcodeService::SOURCE_SYSTEM;

        if (($data['barcode'] ?? null) === null
            && $data['barcode_source'] === BarcodeService::SOURCE_SYSTEM
            && $data['barcode_format'] === BarcodeService::FORMAT_CODE_128) {
            $data['barcode'] = $this->barcodeService->generateInternalBarcode($businessId, $data['sku']);
        }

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
        $barcodeSvg = null;

        if ($product->barcode) {
            try {
                $barcodeSvg = $this->barcodeService->renderSvg(
                    $product->barcode,
                    $product->barcode_format ?: BarcodeService::FORMAT_CODE_128
                );
            } catch (InvalidArgumentException) {
                $barcodeSvg = null;
            }
        }

        return view('products.show', compact('product', 'totalStock', 'barcodeSvg'));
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

        $data = $request->validated();
        $data['barcode_format'] = $data['barcode_format'] ?? BarcodeService::FORMAT_CODE_128;
        $data['barcode_source'] = $data['barcode_source'] ?? BarcodeService::SOURCE_SYSTEM;

        if (($data['barcode'] ?? null) === null
            && $data['barcode_source'] === BarcodeService::SOURCE_SYSTEM
            && $data['barcode_format'] === BarcodeService::FORMAT_CODE_128) {
            $data['barcode'] = $this->barcodeService->generateInternalBarcode(
                (int) $product->business_id,
                $data['sku'],
                (int) $product->id
            );
        }

        $product->update($data);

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

    public function barcodePreview(Request $request): JsonResponse
    {
        if (! Gate::any(['products.create', 'products.edit'])) {
            abort(403);
        }

        $validated = $request->validate([
            'barcode' => ['nullable', 'string', 'max:80'],
            'sku' => ['nullable', 'string', 'max:80'],
            'barcode_format' => ['nullable', 'string', Rule::in(BarcodeService::SUPPORTED_FORMATS)],
            'barcode_source' => ['nullable', 'string', Rule::in(BarcodeService::SUPPORTED_SOURCES)],
            'product_id' => ['nullable', 'integer', 'min:1'],
        ]);

        $businessId = $this->resolveBusinessId($request);
        $format = $validated['barcode_format'] ?? BarcodeService::FORMAT_CODE_128;
        $source = $validated['barcode_source'] ?? BarcodeService::SOURCE_SYSTEM;
        $productId = isset($validated['product_id']) ? (int) $validated['product_id'] : null;

        if ($productId !== null) {
            $existing = Product::query()->find($productId);
            if ($existing !== null && (int) $existing->business_id !== $businessId) {
                abort(403);
            }
        }

        $rawBarcode = isset($validated['barcode']) ? $this->barcodeService->normalize($validated['barcode'], $format) : '';
        $isGenerated = false;

        if ($rawBarcode === '') {
            if ($source === BarcodeService::SOURCE_SYSTEM && $format === BarcodeService::FORMAT_CODE_128) {
                $rawBarcode = $this->barcodeService->generateInternalBarcode(
                    $businessId,
                    $validated['sku'] ?? null,
                    $productId
                );
                $isGenerated = true;
            } else {
                return response()->json([
                    'message' => "Enter a valid {$format} barcode to preview.",
                ], 422);
            }
        }

        $error = $this->barcodeService->validationError($rawBarcode, $format);
        if ($error !== null) {
            return response()->json(['message' => $error], 422);
        }

        $svg = $this->barcodeService->renderSvg($rawBarcode, $format);

        return response()->json([
            'barcode' => $rawBarcode,
            'format' => $format,
            'source' => $source,
            'svg' => $svg,
            'is_generated' => $isGenerated,
        ]);
    }

    public function labels(Request $request): View
    {
        Gate::authorize('products.view');

        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:100'],
            'ids.*' => ['integer', 'min:1'],
            'quantities' => ['nullable', 'array'],
            'quantities.*' => ['integer', 'min:1', 'max:100'],
            'label_size' => ['nullable', 'string', Rule::in(['small', 'medium', 'large'])],
        ]);

        $businessId = $this->resolveBusinessId($request);
        $ids = array_values(array_unique(array_map('intval', $validated['ids'])));
        $quantities = $validated['quantities'] ?? [];
        $labelSize = $validated['label_size'] ?? 'medium';

        $products = Product::query()
            ->where('business_id', $businessId)
            ->whereIn('id', $ids)
            ->orderBy('name')
            ->get();

        $labels = $products->map(function (Product $product) use ($quantities): array {
            $qty = max(1, min(100, (int) ($quantities[$product->id] ?? 1)));
            $format = $product->barcode_format ?: BarcodeService::FORMAT_CODE_128;
            $svg = null;

            if ($product->barcode) {
                try {
                    $svg = $this->barcodeService->renderSvg($product->barcode, $format, 1.8, 42.0);
                } catch (InvalidArgumentException) {
                    $svg = null;
                }
            }

            return [
                'product' => $product,
                'quantity' => $qty,
                'format' => $format,
                'svg' => $svg,
            ];
        })->all();

        return view('products.labels', compact('labels', 'labelSize', 'ids'));
    }
}
