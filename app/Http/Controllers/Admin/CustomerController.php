<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\DuplicateCustomerException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CustomerRequest;
use App\Models\Customer;
use App\Services\CustomerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search'));
        $customers = Customer::query()
            ->when($search !== '', fn ($query) => $query->search($search))
            ->withBalances()
            ->withCount(['invoices', 'payments'])
            ->orderBy('name_en')
            ->orderBy('name_gu')
            ->paginate(15)
            ->withQueryString();

        return view('admin.customers.index', compact('customers', 'search'));
    }

    public function create(): View
    {
        return view('admin.customers.create');
    }

    public function store(CustomerRequest $request, CustomerService $customers): RedirectResponse
    {
        try {
            $customer = $customers->create($request->validated(), $request->user());
        } catch (DuplicateCustomerException $exception) {
            throw ValidationException::withMessages(['mobile' => $exception->getMessage()]);
        }

        return redirect()->route('admin.customers.show', $customer)
            ->with('success', 'Customer created successfully.');
    }

    public function storeInline(CustomerRequest $request, CustomerService $customers): JsonResponse
    {
        try {
            $customer = $customers->create($request->validated(), $request->user());
        } catch (DuplicateCustomerException $exception) {
            throw ValidationException::withMessages(['mobile' => $exception->getMessage()]);
        }

        return response()->json([
            'message' => 'Customer created and selected.',
            'customer' => [
                'id' => $customer->id,
                'name' => $customer->display_name,
                'name_en' => $customer->name_en,
                'name_gu' => $customer->name_gu,
                'mobile' => $customer->mobile,
            ],
        ], 201);
    }

    public function show(Customer $customer): View
    {
        $customer = Customer::query()
            ->with('user')
            ->withBalances()
            ->withCount(['invoices', 'payments'])
            ->findOrFail($customer->id);
        $invoices = $customer->invoices()
            ->issued()
            ->withPaymentSummary()
            ->latest('invoice_date')
            ->latest('id')
            ->paginate(10, ['*'], 'invoices_page')
            ->withQueryString();
        $payments = $customer->payments()
            ->posted()
            ->withSum('allocations', 'amount')
            ->withSum('allocations', 'settlement_adjustment')
            ->latest('paid_at')
            ->limit(8)
            ->get();

        return view('admin.customers.show', compact('customer', 'invoices', 'payments'));
    }

    public function edit(Customer $customer): View
    {
        $customer->load('user');

        return view('admin.customers.edit', compact('customer'));
    }

    public function update(CustomerRequest $request, Customer $customer, CustomerService $customers): RedirectResponse
    {
        try {
            $customer = $customers->update($customer, $request->validated(), $request->user());
        } catch (DuplicateCustomerException $exception) {
            throw ValidationException::withMessages(['mobile' => $exception->getMessage()]);
        }

        return redirect()->route('admin.customers.show', $customer)
            ->with('success', 'Customer updated successfully.');
    }

    public function duplicates(Request $request, CustomerService $customers): JsonResponse
    {
        $mobile = (string) $request->query('mobile');
        $normalized = $customers->normalizeMobile($mobile);
        $except = $request->integer('except') ?: null;
        $matches = strlen($normalized) === 10 ? $customers->duplicates($mobile, $except) : collect();

        return response()->json([
            'duplicate' => $matches->isNotEmpty(),
            'policy' => config('billing.duplicate_mobile_policy', 'reject'),
            'matches' => $matches->map(fn (Customer $customer) => [
                'id' => $customer->id,
                'name' => $customer->display_name,
                'mobile' => $customer->mobile,
                'url' => route('admin.customers.show', $customer),
            ])->values(),
        ]);
    }

    public function search(Request $request): JsonResponse
    {
        $term = trim((string) $request->query('q'));
        $customers = $term === '' ? collect() : Customer::query()
            ->search($term)
            ->orderBy('name_en')
            ->limit(10)
            ->get(['id', 'name_en', 'name_gu', 'mobile']);

        return response()->json(['data' => $customers->map(fn (Customer $customer) => [
            'id' => $customer->id,
            'name' => $customer->display_name,
            'name_en' => $customer->name_en,
            'name_gu' => $customer->name_gu,
            'mobile' => $customer->mobile,
        ])->values()]);
    }
}
