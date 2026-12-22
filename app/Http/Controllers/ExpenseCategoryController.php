<?php

namespace App\Http\Controllers;

use App\Http\Requests\Expense\StoreExpenseCategoryRequest;
use App\Http\Requests\Expense\UpdateExpenseCategoryRequest;
use App\Models\ExpenseCategory;
use App\Services\Purchase\ResolvesBranchAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ExpenseCategoryController extends Controller
{
    use ResolvesBranchAccess;

    public function index(Request $request): View
    {
        Gate::authorize('expenses.view');

        $businessId = $this->resolveBusinessId($request);
        $search = trim((string) $request->input('search', ''));
        $status = (string) $request->input('status', '');

        $categories = ExpenseCategory::query()
            ->where('business_id', $businessId)
            ->withCount('expenses')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($q) use ($search): void {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            })
            ->when($status !== '', fn ($query) => $query->where('is_active', $status === 'active'))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('expenses.categories.index', compact('categories', 'search', 'status'));
    }

    public function create(): View
    {
        Gate::authorize('expenses.create');

        return view('expenses.categories.create');
    }

    public function store(StoreExpenseCategoryRequest $request): RedirectResponse
    {
        Gate::authorize('expenses.create');

        $data = $request->validated();
        $data['business_id'] = $this->resolveBusinessId($request);

        $category = ExpenseCategory::create($data);

        return redirect()
            ->route('expense-categories.index')
            ->with('success', "Expense category \"{$category->name}\" created.");
    }

    public function edit(Request $request, ExpenseCategory $expenseCategory): View
    {
        Gate::authorize('expenses.edit');

        if ((int) $expenseCategory->business_id !== $this->resolveBusinessId($request)) {
            abort(403);
        }

        return view('expenses.categories.edit', ['category' => $expenseCategory]);
    }

    public function update(UpdateExpenseCategoryRequest $request, ExpenseCategory $expenseCategory): RedirectResponse
    {
        Gate::authorize('expenses.edit');

        if ((int) $expenseCategory->business_id !== $this->resolveBusinessId($request)) {
            abort(403);
        }

        $expenseCategory->update($request->validated());

        return redirect()
            ->route('expense-categories.index')
            ->with('success', "Expense category \"{$expenseCategory->name}\" updated.");
    }

    public function destroy(Request $request, ExpenseCategory $expenseCategory): RedirectResponse
    {
        Gate::authorize('expenses.delete');

        if ((int) $expenseCategory->business_id !== $this->resolveBusinessId($request)) {
            abort(403);
        }

        if ($expenseCategory->expenses()->exists()) {
            return back()->with('error', 'Cannot delete an expense category that has recorded expenses.');
        }

        $name = $expenseCategory->name;
        $expenseCategory->delete();

        return redirect()
            ->route('expense-categories.index')
            ->with('success', "Expense category \"{$name}\" deleted.");
    }
}
