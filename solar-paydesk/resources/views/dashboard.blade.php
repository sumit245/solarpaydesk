@extends('layouts.app')

@section('content')
@php
    $fmt = fn ($n) => 'Rs. '.number_format((float) $n, 2);
@endphp

@if($metrics['recent']->isEmpty() && $metrics['total_received'] == 0)
    <section class="empty">
        <div class="empty-icon">$</div>
        <h2>Welcome, {{ auth()->user()->name }}!</h2>
        <p>No payment requests yet. Set project budgets in Master Data, then your team can start raising payment requests.</p>
        <a class="btn btn-primary" href="{{ route('payment-requests.create') }}">+ Add First Request</a>
    </section>
@else
    <section class="kpi-grid">
        <div class="kpi green"><span>Total Received</span><strong>{{ $fmt($metrics['total_received']) }}</strong></div>
        <div class="kpi orange"><span>Pending</span><strong>{{ $fmt($metrics['pending_amount']) }}</strong></div>
        <div class="kpi blue"><span>Approved</span><strong>{{ $fmt($metrics['approved_amount']) }}</strong></div>
        <div class="kpi slate"><span>Done</span><strong>{{ $fmt($metrics['done_amount']) }}</strong></div>
    </section>

    <section class="card">
        <h2 class="card-title">Project-wise Cash Flow & Budget</h2>
        <div class="proj-grid">
            @foreach($metrics['projects'] as $row)
                <a class="proj-card" href="{{ route('projects.show', $row['project']) }}">
                    <strong>{{ $row['project']->name }}</strong>
                    <span>Budget {{ $fmt($row['project']->budget) }}</span>
                    <span>Requested {{ $fmt($row['requested']) }}</span>
                    <span>Received {{ $fmt($row['received']) }}</span>
                </a>
            @endforeach
        </div>
    </section>

    <section class="card">
        <h2 class="card-title">Recent Requests</h2>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Date</th><th>Project</th><th>Payee</th><th>Status</th><th class="num">Amount</th></tr></thead>
                <tbody>
                @foreach($metrics['recent'] as $request)
                    <tr>
                        <td>{{ $request->request_date?->format('d/m/Y') }}</td>
                        <td>{{ $request->project->name }}</td>
                        <td>{{ $request->payee_name }}</td>
                        <td><span class="pill">{{ $request->status }}</span></td>
                        <td class="num">{{ $fmt($request->amount) }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </section>
@endif
@endsection
