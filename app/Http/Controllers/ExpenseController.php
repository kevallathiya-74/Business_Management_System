<?php

namespace App\Http\Controllers;

use App\Enums\ExpenseStatus;
use App\Http\Requests\Expense\StoreExpenseRequest;
use App\Http\Requests\Expense\UpdateExpenseRequest;
use App\Models\Branch;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Services\Purchase\ResolvesBranchAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExpenseController extends Controller
{
    use ResolvesBranchAccess;

    public function index(Request $request): View
    {
        Gate::authorize('expenses.view');

        $user = $request->user();
        $businessId = $this->resolveBusinessId($request);
        $accessibleBranchIds = $this->accessibleBranchIds($user, $businessId);
        $branches = $this->accessibleBranches($user, $businessId);

        $search = trim((string) $request->input('search', ''));
        $branchId = $request->filled('branch_id') ? (int) $request->input('branch_id') : null;
        $categoryId = $request->filled('expense_category_id') ? (int) $request->input('expense_category_id') : null;
        $status = (string) $request->input('status', '');
        $fromDate = (string) $request->input('from_date', '');
        $toDate = (string) $request->input('to_date', '');

        if ($branchId !== null && ! in_array($branchId, $accessibleBranchIds, true)) {
            abort(403, 'You do not have access to this branch.');
        }

        $expenses = Expense::query()
            ->where('business_id', $businessId)
            ->whereIn('branch_id', $accessibleBranchIds)
            ->with(['branch', 'category', 'creator'])
            ->when($branchId !== null, fn ($q) => $q->where('branch_id', $branchId))
            ->when($categoryId !== null, fn ($q) => $q->where('expense_category_id', $categoryId))
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->when($fromDate !== '', fn ($q) => $q->whereDate('expense_date', '>=', $fromDate))
            ->when($toDate !== '', fn ($q) => $q->whereDate('expense_date', '<=', $toDate))
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($q) use ($search): void {
                    $q->where('expense_number', 'like', "%{$search}%")
                        ->orWhere('title', 'like', "%{$search}%")
                        ->orWhere('reference_number', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('expense_date')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $categories = ExpenseCategory::query()
            ->where('business_id', $businessId)
            ->orderBy('name')
            ->get();

        $statuses = ExpenseStatus::cases();

        return view('expenses.index', compact(
            'expenses',
            'branches',
            'categories',
            'statuses',
            'search',
            'branchId',
            'categoryId',
            'status',
            'fromDate',
            'toDate'
        ));
    }

    public function create(Request $request): View
    {
        Gate::authorize('expenses.create');

        $user = $request->user();
        $businessId = $this->resolveBusinessId($request);
        $branches = $this->accessibleBranches($user, $businessId);
        $defaultBranchId = $this->resolveActiveBranchId($user, $businessId);

        $categories = ExpenseCategory::query()
            ->where('business_id', $businessId)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('expenses.create', compact('branches', 'defaultBranchId', 'categories'));
    }

    public function store(StoreExpenseRequest $request): RedirectResponse
    {
        Gate::authorize('expenses.create');

        $user = $request->user();
        $businessId = $this->resolveBusinessId($request);
        $validated = $request->validated();

        $branch = $this->authorizeBranchAccess($user, $businessId, (int) $validated['branch_id']);
        $category = ExpenseCategory::query()
            ->where('business_id', $businessId)
            ->where('is_active', true)
            ->findOrFail((int) $validated['expense_category_id']);

        [$amount, $taxAmount, $totalAmount] = $this->computeAmounts($validated);

        $documentPath = null;
        $documentName = null;

        if ($request->hasFile('document')) {
            $file = $request->file('document');
            $documentPath = Storage::disk('local')->putFile('expenses', $file);
            $documentName = basename($file->getClientOriginalName());
        }

        try {
            $expense = DB::transaction(function () use (
                $businessId,
                $branch,
                $category,
                $validated,
                $amount,
                $taxAmount,
                $totalAmount,
                $documentPath,
                $documentName,
                $user
            ): Expense {
                $expenseNumber = $this->generateExpenseNumber($businessId, $branch);

                return Expense::create([
                    'business_id' => $businessId,
                    'branch_id' => $branch->id,
                    'expense_category_id' => $category->id,
                    'expense_number' => $expenseNumber,
                    'expense_date' => $validated['expense_date'],
                    'title' => $validated['title'],
                    'amount' => $amount,
                    'tax_amount' => $taxAmount,
                    'total_amount' => $totalAmount,
                    'reference_number' => $validated['reference_number'] ?? null,
                    'document_path' => $documentPath,
                    'document_name' => $documentName,
                    'notes' => $validated['notes'] ?? null,
                    'status' => $validated['status'] ?? ExpenseStatus::RECORDED->value,
                    'created_by' => $user->id,
                ]);
            });
        } catch (\Throwable $e) {
            if ($documentPath) {
                Storage::disk('local')->delete($documentPath);
            }

            throw $e;
        }

        return redirect()
            ->route('expenses.show', $expense)
            ->with('success', "Expense {$expense->expense_number} recorded.");
    }

    public function show(Request $request, Expense $expense): View
    {
        Gate::authorize('expenses.view');

        $businessId = $this->resolveBusinessId($request);
        $this->authorizeExpense($request, $businessId, $expense);

        $expense->load(['branch', 'category', 'creator']);

        return view('expenses.show', compact('expense'));
    }

    public function edit(Request $request, Expense $expense): View
    {
        Gate::authorize('expenses.edit');

        $user = $request->user();
        $businessId = $this->resolveBusinessId($request);
        $this->authorizeExpense($request, $businessId, $expense);

        $branches = $this->accessibleBranches($user, $businessId);
        $categories = ExpenseCategory::query()
            ->where('business_id', $businessId)
            ->where(function ($q) use ($expense): void {
                $q->where('is_active', true)
                    ->orWhere('id', $expense->expense_category_id);
            })
            ->orderBy('name')
            ->get();

        $statuses = ExpenseStatus::cases();

        return view('expenses.edit', compact('expense', 'branches', 'categories', 'statuses'));
    }

    public function update(UpdateExpenseRequest $request, Expense $expense): RedirectResponse
    {
        Gate::authorize('expenses.edit');

        $user = $request->user();
        $businessId = $this->resolveBusinessId($request);
        $this->authorizeExpense($request, $businessId, $expense);

        $validated = $request->validated();
        $branch = $this->authorizeBranchAccess($user, $businessId, (int) $validated['branch_id']);
        $category = ExpenseCategory::query()
            ->where('business_id', $businessId)
            ->findOrFail((int) $validated['expense_category_id']);

        [$amount, $taxAmount, $totalAmount] = $this->computeAmounts($validated);

        $oldPath = $expense->document_path;
        $newPath = $oldPath;
        $newName = $expense->document_name;

        if ($request->boolean('remove_document')) {
            $newPath = null;
            $newName = null;
        }

        if ($request->hasFile('document')) {
            $file = $request->file('document');
            $newPath = Storage::disk('local')->putFile('expenses', $file);
            $newName = basename($file->getClientOriginalName());
        }

        $expense->update([
            'branch_id' => $branch->id,
            'expense_category_id' => $category->id,
            'expense_date' => $validated['expense_date'],
            'title' => $validated['title'],
            'amount' => $amount,
            'tax_amount' => $taxAmount,
            'total_amount' => $totalAmount,
            'reference_number' => $validated['reference_number'] ?? null,
            'document_path' => $newPath,
            'document_name' => $newName,
            'notes' => $validated['notes'] ?? null,
            'status' => $validated['status'],
        ]);

        if ($oldPath && $oldPath !== $newPath) {
            Storage::disk('local')->delete($oldPath);
        }

        return redirect()
            ->route('expenses.show', $expense)
            ->with('success', "Expense {$expense->expense_number} updated.");
    }

    public function destroy(Request $request, Expense $expense): RedirectResponse
    {
        Gate::authorize('expenses.delete');

        $businessId = $this->resolveBusinessId($request);
        $this->authorizeExpense($request, $businessId, $expense);

        $number = $expense->expense_number;
        $expense->delete();

        return redirect()
            ->route('expenses.index')
            ->with('success', "Expense {$number} deleted.");
    }

    public function download(Request $request, Expense $expense): StreamedResponse
    {
        Gate::authorize('expenses.view');

        $businessId = $this->resolveBusinessId($request);
        $this->authorizeExpense($request, $businessId, $expense);

        if (! $expense->document_path || ! Storage::disk('local')->exists($expense->document_path)) {
            abort(404, 'Expense document not found.');
        }

        return Storage::disk('local')->download(
            $expense->document_path,
            $expense->document_name ?: basename($expense->document_path),
            ['X-Content-Type-Options' => 'nosniff']
        );
    }

    private function authorizeExpense(Request $request, int $businessId, Expense $expense): void
    {
        if ((int) $expense->business_id !== $businessId) {
            abort(403);
        }

        $this->authorizeBranchAccess($request->user(), $businessId, (int) $expense->branch_id);
    }

    /**
     * @return array{0: string, 1: string, 2: string}
     */
    private function computeAmounts(array $validated): array
    {
        $amount = round((float) $validated['amount'], 2);
        $taxAmount = 0.00;

        if (! empty($validated['gst_applicable'])) {
            if (isset($validated['tax_amount']) && $validated['tax_amount'] !== null && $validated['tax_amount'] !== '') {
                $taxAmount = round((float) $validated['tax_amount'], 2);
            } elseif (isset($validated['gst_rate']) && $validated['gst_rate'] !== null && $validated['gst_rate'] !== '') {
                $taxAmount = round($amount * ((float) $validated['gst_rate'] / 100), 2);
            }
        }

        $totalAmount = round($amount + $taxAmount, 2);

        return [
            number_format($amount, 2, '.', ''),
            number_format($taxAmount, 2, '.', ''),
            number_format($totalAmount, 2, '.', ''),
        ];
    }

    private function generateExpenseNumber(int $businessId, Branch $branch): string
    {
        $prefix = 'EXP-'.strtoupper($branch->code).'-'.now()->format('Ym').'-';

        $latest = Expense::withTrashed()
            ->where('business_id', $businessId)
            ->where('expense_number', 'like', "{$prefix}%")
            ->lockForUpdate()
            ->orderByDesc('id')
            ->value('expense_number');

        $nextSeq = 1;
        if ($latest && preg_match('/(\d+)$/', $latest, $matches)) {
            $nextSeq = ((int) $matches[1]) + 1;
        }

        return $prefix.str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);
    }
}
