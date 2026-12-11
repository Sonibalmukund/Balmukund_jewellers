<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\CustomerOrder;
use App\Services\DocumentNumberGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CustomerOrderController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search'));
        $status = trim((string) $request->query('status'));
        $orders = CustomerOrder::query()->with('customer:id,name_en,name_gu,mobile')
            ->when($search !== '', fn ($query) => $query->where(fn ($nested) => $nested->where('order_number', 'like', "%{$search}%")->orWhere('item_name', 'like', "%{$search}%")->orWhereHas('customer', fn ($customer) => $customer->search($search))))
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->latest('order_date')->latest('id')->paginate(20)->withQueryString();

        return view('admin.customer-orders.index', compact('orders', 'search', 'status'));
    }

    public function create(Request $request): View
    {
        $selectedId = (int) $request->old('customer_id', $request->integer('customer'));

        return view('admin.customer-orders.create', ['selectedCustomer' => Customer::query()->find($selectedId)]);
    }

    public function store(Request $request, DocumentNumberGenerator $numbers): RedirectResponse
    {
        $data = $request->validate($this->rules());
        if ((float) ($data['budget_amount'] ?? 0) > 0 && (float) ($data['advance_amount'] ?? 0) > (float) $data['budget_amount']) {
            return back()->withInput()->withErrors(['advance_amount' => 'Advance cannot exceed the order budget.']);
        }
        if ($data['metal_type'] === 'silver') {
            $data['purity'] = null;
        }
        if ($request->hasFile('photo')) {
            $data['photo_disk'] = 'local';
            $data['photo_path'] = $request->file('photo')->store('customer-orders', 'local');
        }
        unset($data['photo']);
        $order = CustomerOrder::query()->create([...$data, 'order_number' => $numbers->next('customer_order', 'ORD'), 'created_by' => $request->user()->id]);

        return redirect()->route('admin.customer-orders.show', $order)->with('success', 'Customer order created successfully.');
    }

    public function show(CustomerOrder $customerOrder): View
    {
        $customerOrder->load(['customer', 'jobs.karigar']);

        return view('admin.customer-orders.show', compact('customerOrder'));
    }

    public function updateStatus(Request $request, CustomerOrder $customerOrder): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['new', 'assigned', 'making', 'ready', 'delivered', 'cancelled'])],
            'cancellation_reason' => ['nullable', 'string', 'max:2000'],
        ]);
        if ($data['status'] === 'cancelled' && blank($data['cancellation_reason'] ?? null)) {
            return back()->withErrors(['cancellation_reason' => 'Please enter why this order was cancelled.']);
        }
        if ($data['status'] === 'cancelled') {
            $data['cancelled_at'] = now();
            $data['cancelled_by'] = $request->user()->id;
        } else {
            $data['cancellation_reason'] = null;
            $data['cancelled_at'] = null;
            $data['cancelled_by'] = null;
        }
        $customerOrder->update($data);

        return back()->with('success', 'Order status updated.');
    }

    public function photo(CustomerOrder $customerOrder): StreamedResponse
    {
        abort_unless($customerOrder->photo_path && Storage::disk($customerOrder->photo_disk)->exists($customerOrder->photo_path), 404);

        return Storage::disk($customerOrder->photo_disk)->response($customerOrder->photo_path, basename($customerOrder->photo_path), ['X-Content-Type-Options' => 'nosniff']);
    }

    private function rules(): array
    {
        return [
            'customer_id' => ['required', 'exists:customers,id'], 'item_name' => ['required', 'string', 'max:255'],
            'metal_type' => ['required', Rule::in(['gold', 'silver', 'platinum', 'other'])], 'purity' => ['nullable', 'string', 'max:50'],
            'quantity' => ['required', 'integer', 'min:1'], 'expected_weight_grams' => ['nullable', 'numeric', 'min:0'],
            'budget_amount' => ['nullable', 'numeric', 'min:0'], 'advance_amount' => ['nullable', 'numeric', 'min:0'],
            'order_date' => ['required', 'date', 'before_or_equal:today'], 'promised_date' => ['nullable', 'date', 'after_or_equal:order_date'],
            'description' => ['nullable', 'string', 'max:3000'], 'instructions' => ['nullable', 'string', 'max:3000'],
            'photo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
        ];
    }
}
