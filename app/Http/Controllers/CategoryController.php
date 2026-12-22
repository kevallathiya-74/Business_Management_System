<?php

namespace App\Http\Controllers;

use App\Http\Requests\Masters\StoreCategoryRequest;
use App\Http\Requests\Masters\UpdateCategoryRequest;
use App\Models\Business;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CategoryController extends Controller
{
    private function resolveBusinessId(Request $request): int
    {
        return (int) (session('active_business_id')
            ?? $request->user()?->branches()->value('branches.business_id')
            ?? Business::query()->value('id')
            ?? 1);
    }

    public function index(Request $request): View
    {
        Gate::authorize('categories.view');

        $businessId = $this->resolveBusinessId($request);
        $search = trim((string) $request->input('search', ''));
        $status = $request->input('status', '');
        $parentId = $request->input('parent_id', '');

        $categories = Category::query()
            ->where('business_id', $businessId)
            ->with('parent')
            ->withCount('products')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($q) use ($search): void {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('slug', 'like', "%{$search}%");
                });
            })
            ->when($status !== '', fn ($query) => $query->where('is_active', $status === 'active'))
            ->when($parentId !== '', fn ($query) => $query->where('parent_id', $parentId))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $parentCategories = Category::query()
            ->where('business_id', $businessId)
            ->whereNull('parent_id')
            ->orderBy('name')
            ->get();

        return view('categories.index', compact('categories', 'parentCategories', 'search', 'status', 'parentId'));
    }

    public function create(Request $request): View
    {
        Gate::authorize('categories.create');

        $businessId = $this->resolveBusinessId($request);
        $parentCategories = Category::query()
            ->where('business_id', $businessId)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('categories.create', compact('parentCategories'));
    }

    public function store(StoreCategoryRequest $request): RedirectResponse
    {
        Gate::authorize('categories.create');

        $data = $request->validated();
        $data['business_id'] = $this->resolveBusinessId($request);

        $category = Category::create($data);

        return redirect()
            ->route('categories.index')
            ->with('success', "Category \"{$category->name}\" created successfully.");
    }

    public function show(Category $category): View
    {
        Gate::authorize('categories.view');

        $category->load(['parent', 'children' => fn ($q) => $q->withCount('products')])
            ->loadCount('products');

        $products = $category->products()
            ->with(['unit', 'gstRate'])
            ->orderBy('name')
            ->paginate(10);

        return view('categories.show', compact('category', 'products'));
    }

    public function edit(Request $request, Category $category): View
    {
        Gate::authorize('categories.edit');

        $parentCategories = Category::query()
            ->where('business_id', $category->business_id)
            ->where('id', '!=', $category->id)
            ->orderBy('name')
            ->get();

        return view('categories.edit', compact('category', 'parentCategories'));
    }

    public function update(UpdateCategoryRequest $request, Category $category): RedirectResponse
    {
        Gate::authorize('categories.edit');

        $category->update($request->validated());

        return redirect()
            ->route('categories.index')
            ->with('success', "Category \"{$category->name}\" updated successfully.");
    }

    public function destroy(Category $category): RedirectResponse
    {
        Gate::authorize('categories.delete');

        if ($category->children()->exists()) {
            return back()->with('error', 'Cannot delete a category that has sub-categories.');
        }

        $name = $category->name;
        $category->delete();

        return redirect()
            ->route('categories.index')
            ->with('success', "Category \"{$name}\" deleted.");
    }
}
