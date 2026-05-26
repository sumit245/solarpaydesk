@extends('layouts.app')

@section('content')
@php($fmt = fn ($n) => 'Rs. '.number_format((float) $n, 2))
<section class="split-grid">
    <form method="POST" action="{{ route('invoices.store') }}" class="card form-stack">
        @csrf
        <h2 class="card-title">Add Invoice</h2>
        <label>Project<select name="project_id" required>@foreach($projects as $project)<option value="{{ $project->id }}">{{ $project->name }}</option>@endforeach</select></label>
        <label>Invoice No.<input name="invoice_no" required></label>
        <label>Invoice Date<input type="date" name="invoice_date" value="{{ now()->toDateString() }}" required></label>
        <label>Base Value<input type="number" step="0.01" name="base_value" required></label>
        <label>GST %<input type="number" step="0.01" name="gst_pct" value="18"></label>
        <button class="btn btn-primary">Save Invoice</button>
    </form>

    <form method="POST" action="{{ route('receipts.store') }}" class="card form-stack">
        @csrf
        <h2 class="card-title">Add Receipt</h2>
        <label>Project<select name="project_id" required>@foreach($projects as $project)<option value="{{ $project->id }}">{{ $project->name }}</option>@endforeach</select></label>
        <label>Linked Invoice<select name="invoice_id"><option value="">-- Advance / unlinked --</option>@foreach($invoices as $invoice)<option value="{{ $invoice->id }}">{{ $invoice->project->name }} - {{ $invoice->invoice_no }}</option>@endforeach</select></label>
        <label>Receipt Date<input type="date" name="receipt_date" value="{{ now()->toDateString() }}" required></label>
        <label>Source<input name="source" placeholder="NEFT / client / bank ref"></label>
        <label>Amount<input type="number" step="0.01" name="amount" required></label>
        <button class="btn btn-success">Save Receipt</button>
    </form>
</section>

<section class="toolbar">
    <a class="btn btn-success" href="{{ route('exports.outstanding') }}">Outstanding Summary</a>
</section>

<section class="table-card">
    <div class="table-wrap">
        <table>
            <thead><tr><th>Date</th><th>Project</th><th>Invoice</th><th>Source</th><th class="num">Amount</th></tr></thead>
            <tbody>
            @forelse($receipts as $receipt)
                <tr>
                    <td>{{ $receipt->receipt_date?->format('d/m/Y') }}</td>
                    <td>{{ $receipt->project->name }}</td>
                    <td>{{ $receipt->invoice?->invoice_no ?? 'Advance / unlinked' }}</td>
                    <td>{{ $receipt->source }}</td>
                    <td class="num">{{ $fmt($receipt->amount) }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="empty-row">No receipts recorded.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</section>
{{ $receipts->links() }}
@endsection
