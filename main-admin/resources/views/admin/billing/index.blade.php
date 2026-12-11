@extends('layouts.admin')

@section('title', 'Transactions, Invoices & Refunds')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="mb-0"><i class="bi bi-receipt"></i> Transactions, Invoices &amp; Refunds</h2>
    <a href="{{ route('admin.billing.export') }}" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-download"></i> Export CSV
    </a>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4"><div class="card shadow-sm"><div class="card-body"><div class="small text-muted">Total Collected</div><div class="fs-4 fw-bold text-success">INR {{ number_format($summary['paid_total'], 2) }}</div></div></div></div>
    <div class="col-md-4"><div class="card shadow-sm"><div class="card-body"><div class="small text-muted">Total Refunded</div><div class="fs-4 fw-bold text-danger">INR {{ number_format($summary['refund_total'], 2) }}</div></div></div></div>
    <div class="col-md-4"><div class="card shadow-sm"><div class="card-body"><div class="small text-muted">Invoices Issued</div><div class="fs-4 fw-bold">{{ $summary['invoice_count'] }}</div></div></div></div>
</div>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Order Ref</th>
                    <th>Company</th>
                    <th>Gateway</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th>Invoice</th>
                    <th>Refund Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($transactions as $txn)
                    @php
                        $refunded = (float) $txn->refunds->sum('refund_amount');
                        $remaining = max(0, round((float) $txn->total_amount - $refunded, 2));
                    @endphp
                    <tr>
                        <td>
                            <div class="fw-semibold">{{ $txn->order_reference }}</div>
                            <small class="text-muted">{{ $txn->paid_at?->format('d M Y H:i') }}</small>
                        </td>
                        <td>{{ $txn->company?->name ?: 'Platform' }}</td>
                        <td>{{ strtoupper($txn->gateway) }}</td>
                        <td>{{ $txn->currency }} {{ number_format((float) $txn->total_amount, 2) }}</td>
                        <td><span class="badge bg-{{ $txn->status === 'paid' ? 'success' : 'secondary' }}">{{ ucfirst(str_replace('_', ' ', $txn->status)) }}</span></td>
                        <td>
                            @if($txn->invoice)
                                <a href="{{ route('admin.billing.invoices.pdf', $txn->invoice) }}" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-file-earmark-pdf"></i> {{ $txn->invoice->invoice_number }}
                                </a>
                            @endif
                        </td>
                        <td>
                            @if($remaining > 0)
                                <form action="{{ route('admin.billing.refund', $txn) }}" method="POST" class="d-flex gap-1">
                                    @csrf
                                    <input type="number" step="0.01" max="{{ $remaining }}" min="0.01" name="refund_amount" value="{{ $remaining }}" class="form-control form-control-sm" style="max-width: 100px;">
                                    <input type="text" name="reason" placeholder="Reason" class="form-control form-control-sm" style="max-width: 160px;" required>
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Refund</button>
                                </form>
                            @else
                                <span class="text-muted small">Refunded ({{ number_format($refunded, 2) }})</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">No transactions recorded yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-white">{{ $transactions->links() }}</div>
</div>
@endsection
