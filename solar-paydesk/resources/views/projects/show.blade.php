@extends('layouts.app')

@section('content')
@php
    $fmt = fn ($n) => 'Rs. '.number_format((float) $n, 2);
    $received = $project->receipts->sum('amount');
    $requested = $project->paymentRequests->sum('amount');
    $invoiced = $project->invoices->sum('total_amount');
@endphp
<section class="card">
    <h2 class="card-title">{{ $project->name }} Detail</h2>
    <div class="kpi-grid">
        <div class="kpi green"><span>Budget</span><strong>{{ $fmt($project->budget) }}</strong></div>
        <div class="kpi orange"><span>Requested</span><strong>{{ $fmt($requested) }}</strong></div>
        <div class="kpi blue"><span>Invoiced</span><strong>{{ $fmt($invoiced) }}</strong></div>
        <div class="kpi slate"><span>Received</span><strong>{{ $fmt($received) }}</strong></div>
    </div>
    <a class="btn btn-success" href="{{ route('exports.project', $project) }}">Download Project Export</a>
</section>

<section class="table-card">
    <div class="table-wrap">
        <table>
            <thead><tr><th>Date</th><th>Head</th><th>Payee</th><th>Status</th><th class="num">Amount</th></tr></thead>
            <tbody>
            @forelse($project->paymentRequests as $request)
                <tr>
                    <td>{{ $request->request_date?->format('d/m/Y') }}</td>
                    <td>{{ $request->paymentHead->name }}</td>
                    <td>{{ $request->payee_name }}</td>
                    <td><span class="pill">{{ $request->status }}</span></td>
                    <td class="num">{{ $fmt($request->amount) }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="empty-row">No payment requests for this project.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
