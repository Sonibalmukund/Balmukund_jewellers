<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\InventoryLot;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\InvoiceItemCostAllocation;
use App\Models\Payment;
use App\Models\Purchase;
use App\Models\VendorPayment;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        [$from, $to] = $this->range($request);
        $invoices = $this->invoiceQuery($from, $to)->get();
        $payments = $this->paymentQuery($from, $to)->get();

        $sales = (float) $invoices->sum('grand_total');
        $collections = (float) $payments->sum('amount');
        $kasar = (float) $payments->sum('allocations_sum_settlement_adjustment');
        $outstanding = $invoices->sum(fn (Invoice $invoice): float => max(0, (float) $invoice->grand_total - (float) ($invoice->paid_total ?? 0) - (float) ($invoice->settlement_adjustment_total ?? 0)));
        $costOfGoods = (float) InvoiceItemCostAllocation::query()->whereHas('invoiceItem.invoice', fn ($query) => $query->issued()->whereBetween('invoice_date', [$from, $to]))->sum('cost_amount');
        $grossProfit = $sales - $costOfGoods - $kasar;
        $purchasesTotal = (float) Purchase::query()->whereBetween('purchase_date', [$from, $to])->sum('grand_total');
        $vendorPaid = (float) VendorPayment::query()->whereBetween('paid_at', [$from, $to])->sum('amount');
        $vendorOutstanding = max(0, (float) Purchase::query()->sum('grand_total') - (float) VendorPayment::query()->sum('amount'));
        $inventoryValue = InventoryLot::query()->get()->sum(function (InventoryLot $lot): float {
            if ((float) $lot->weight_received > 0) {
                return (float) $lot->cost_total * ((float) $lot->weight_available / (float) $lot->weight_received);
            }

            return (int) $lot->quantity_received > 0 ? (float) $lot->cost_total * ((int) $lot->quantity_available / (int) $lot->quantity_received) : 0;
        });

        $paymentMethods = $payments->groupBy('payment_method')->map(fn (Collection $group) => [
            'count' => $group->count(),
            'total' => (float) $group->sum('amount'),
        ])->sortByDesc('total');

        $metalSummary = InvoiceItem::query()
            ->selectRaw('metal_type, COUNT(*) as line_count, SUM(quantity) as quantity, SUM(weight_grams) as weight, SUM(line_total) as total')
            ->whereHas('invoice', fn ($query) => $query->issued()->whereBetween('invoice_date', [$from, $to]))
            ->groupBy('metal_type')
            ->orderByDesc('total')
            ->get();

        $topCustomers = $invoices->groupBy('customer_id')->map(fn (Collection $group) => [
            'customer' => $group->first()->customer,
            'invoices' => $group->count(),
            'total' => (float) $group->sum('grand_total'),
        ])->sortByDesc('total')->take(8);

        return view('admin.reports.index', compact(
            'from', 'to', 'invoices', 'payments', 'sales', 'collections', 'kasar',
            'outstanding', 'paymentMethods', 'metalSummary', 'topCustomers', 'costOfGoods', 'grossProfit',
            'purchasesTotal', 'vendorPaid', 'vendorOutstanding', 'inventoryValue',
        ));
    }

    public function export(Request $request, string $type): StreamedResponse
    {
        abort_unless(in_array($type, ['invoices', 'payments', 'outstanding'], true), 404);
        [$from, $to] = $this->range($request);

        [$headers, $rows] = match ($type) {
            'invoices' => $this->invoiceExport($from, $to, false),
            'outstanding' => $this->invoiceExport($from, $to, true),
            'payments' => $this->paymentExport($from, $to),
        };

        $filename = "{$type}-{$from->format('Y-m-d')}-to-{$to->format('Y-m-d')}.csv";

        return response()->streamDownload(function () use ($headers, $rows): void {
            $output = fopen('php://output', 'wb');
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, $headers);
            foreach ($rows as $row) {
                fputcsv($output, array_map([$this, 'safeCsvValue'], $row));
            }
            fclose($output);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** @return array{CarbonImmutable, CarbonImmutable} */
    private function range(Request $request): array
    {
        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $from = isset($validated['from']) ? CarbonImmutable::parse($validated['from'])->startOfDay() : now()->toImmutable()->startOfMonth();
        $to = isset($validated['to']) ? CarbonImmutable::parse($validated['to'])->endOfDay() : now()->toImmutable()->endOfDay();

        return [$from, $to];
    }

    private function invoiceQuery(CarbonImmutable $from, CarbonImmutable $to)
    {
        return Invoice::query()->issued()
            ->whereBetween('invoice_date', [$from, $to])
            ->with('customer:id,name_en,name_gu,mobile')
            ->withPaymentSummary()
            ->latest('invoice_date')->latest('id');
    }

    private function paymentQuery(CarbonImmutable $from, CarbonImmutable $to)
    {
        return Payment::query()->posted()
            ->whereBetween('paid_at', [$from, $to])
            ->with('customer:id,name_en,name_gu,mobile')
            ->withSum('allocations', 'amount')
            ->withSum('allocations', 'settlement_adjustment')
            ->latest('paid_at')->latest('id');
    }

    private function invoiceExport(CarbonImmutable $from, CarbonImmutable $to, bool $onlyOutstanding): array
    {
        $rows = $this->invoiceQuery($from, $to)->get()->map(function (Invoice $invoice) use ($onlyOutstanding) {
            $paid = (float) ($invoice->paid_total ?? 0);
            $kasar = (float) ($invoice->settlement_adjustment_total ?? 0);
            $balance = max(0, (float) $invoice->grand_total - $paid - $kasar);
            if ($onlyOutstanding && $balance <= 0) {
                return null;
            }

            return [
                $invoice->invoice_number, $invoice->invoice_date->format('Y-m-d'),
                $invoice->customer->display_name, $invoice->customer->mobile,
                $invoice->grand_total, number_format($paid, 2, '.', ''),
                number_format($kasar, 2, '.', ''), number_format($balance, 2, '.', ''),
                $invoice->paymentStatus((string) $paid, (string) $kasar),
            ];
        })->filter()->values();

        return [['Invoice', 'Date', 'Customer', 'Mobile', 'Total', 'Paid', 'Kasar', 'Balance', 'Status'], $rows];
    }

    private function paymentExport(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $rows = $this->paymentQuery($from, $to)->get()->map(fn (Payment $payment) => [
            $payment->receipt_number, $payment->paid_at->format('Y-m-d H:i'),
            $payment->customer->display_name, $payment->customer->mobile,
            $payment->payment_method, $payment->transaction_reference,
            $payment->amount, $payment->allocations_sum_amount ?? 0,
            $payment->allocations_sum_settlement_adjustment ?? 0,
        ]);

        return [['Receipt', 'Date', 'Customer', 'Mobile', 'Method', 'Reference', 'Received', 'Applied', 'Kasar'], $rows];
    }

    private function safeCsvValue(mixed $value): mixed
    {
        if (is_string($value) && preg_match('/^[=+\-@]/', $value)) {
            return "'{$value}";
        }

        return $value;
    }
}
