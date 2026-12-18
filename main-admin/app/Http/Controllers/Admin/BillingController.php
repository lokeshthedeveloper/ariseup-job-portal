<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Invoice;
use App\Models\Refund;
use App\Models\Transaction;
use App\Services\BillingAndQuotaService;
use App\Services\DocumentExportService;
use App\Services\PaymentGatewayService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class BillingController extends Controller
{
    public function index(Request $request, PaymentGatewayService $paymentGateway)
    {
        $transactions = Transaction::with(['company:id,name', 'invoice:id,transaction_id,invoice_number,total_amount,status', 'refunds'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')->toString()))
            ->when($request->filled('gateway'), fn ($q) => $q->where('gateway', $request->string('gateway')->toString()))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $summary = [
            'paid_total' => (float) Transaction::where('status', Transaction::STATUS_PAID)->sum('total_amount'),
            'refund_total' => (float) Refund::sum('refund_amount'),
            'invoice_count' => Invoice::count(),
        ];

        $stripeConfig = $paymentGateway->getStripeConfig();
        $razorpayConfig = $paymentGateway->getRazorpayConfig();

        return view('admin.billing.index', compact('transactions', 'summary', 'stripeConfig', 'razorpayConfig'));
    }

    public function saveStripeGateway(Request $request, PaymentGatewayService $paymentGateway)
    {
        return $this->saveGateway($request, 'stripe', $paymentGateway);
    }

    public function saveRazorpayGateway(Request $request, PaymentGatewayService $paymentGateway)
    {
        return $this->saveGateway($request, 'razorpay', $paymentGateway);
    }

    private function saveGateway(Request $request, string $provider, PaymentGatewayService $paymentGateway)
    {
        $validated = $request->validate([
            'mode' => 'required|in:sandbox,live',
            'public_key' => 'nullable|string|max:255',
            'secret_key' => 'nullable|string|max:255',
            'webhook_secret' => 'nullable|string|max:255',
            'currency' => 'required|string|max:10',
            'tax_rate_pct' => 'required|numeric|min:0|max:50',
        ]);

        $current = $paymentGateway->getGatewayConfig($provider);
        $hasSecret = ! empty($validated['secret_key']) || ! empty($current['secret_key']);
        $hasPublic = ! empty($validated['public_key']) || ! empty($current['public_key']);

        if ($validated['mode'] === 'live' && (! $hasSecret || ($provider === 'razorpay' && ! $hasPublic))) {
            $hint = $provider === 'razorpay'
                ? 'Provide Razorpay Key ID (`rzp_...`) and Key Secret before switching to Live mode.'
                : 'Provide a Stripe Secret Key (`sk_live_...` or `sk_test_...`) before switching to Live mode.';

            return back()->with('error', $hint);
        }

        $paymentGateway->saveGatewayConfig($provider, [
            'mode' => $validated['mode'],
            'is_enabled' => $request->boolean('is_enabled'),
            'public_key' => $validated['public_key'] ?? null,
            'secret_key' => $validated['secret_key'] ?? null,
            'webhook_secret' => $validated['webhook_secret'] ?? null,
            'currency' => $validated['currency'],
            'tax_rate' => round(((float) $validated['tax_rate_pct']) / 100, 4),
            'clear_keys' => $request->boolean('clear_keys'),
        ], Auth::guard('admin')->id());

        ActivityLog::record("admin.gateway.{$provider}.updated", Auth::guard('admin')->user(), null, null, [
            'mode' => $validated['mode'],
            'is_enabled' => $request->boolean('is_enabled'),
        ], $request);

        return back()->with('success', ucfirst($provider).' payment gateway settings saved cleanly.');
    }

    public function invoicePdf(Invoice $invoice, DocumentExportService $exportService)
    {
        $invoice->load('company');
        $binary = $exportService->buildInvoicePdf($invoice, $invoice->company);

        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$invoice->invoice_number.'.pdf"',
        ]);
    }

    public function refund(Request $request, Transaction $transaction, BillingAndQuotaService $billingService)
    {
        $validated = $request->validate([
            'refund_amount' => 'required|numeric|min:0.01',
            'reason' => 'required|string|max:500',
        ]);

        try {
            $refund = $billingService->processRefund(
                $transaction,
                (float) $validated['refund_amount'],
                $validated['reason'],
                Auth::guard('admin')->id()
            );

            ActivityLog::record('admin.transaction.refunded', Auth::guard('admin')->user(), $refund, $transaction->company_id, [
                'transaction_id' => $transaction->id,
                'amount' => $refund->refund_amount,
            ], $request);

            return back()->with('success', "Refund {$refund->refund_reference} processed.");
        } catch (\InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function exportCsv()
    {
        $filename = 'transactions-'.now()->format('Y-m-d').'.csv';
        $rows = Transaction::with(['company:id,name', 'invoice:id,transaction_id,invoice_number'])->latest('id')->get();

        return response()->stream(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['ID', 'Order Ref', 'Company', 'Gateway', 'Amount', 'Tax', 'Total', 'Currency', 'Status', 'Invoice', 'Paid At']);
            foreach ($rows as $row) {
                fputcsv($out, [
                    $row->id,
                    $row->order_reference,
                    $row->company?->name ?: 'Platform',
                    $row->gateway,
                    $row->amount,
                    $row->tax_amount,
                    $row->total_amount,
                    $row->currency,
                    $row->status,
                    $row->invoice?->invoice_number ?: 'N/A',
                    $row->paid_at?->toDateTimeString(),
                ]);
            }
            fclose($out);
        }, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }
}
