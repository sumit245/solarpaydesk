@extends('layouts.app')

@section('content')
@php($fmt = fn ($n) => 'Rs. '.number_format((float) $n, 2))
<section class="toolbar">
    <form class="filter-form" method="GET">
        <input name="search" value="{{ request('search') }}" placeholder="Search payee, SO, description">
        <select name="status">
            <option value="">All Status</option>
            @foreach($statuses as $status)
                <option value="{{ $status }}" @selected(request('status') === $status)>{{ $status }}</option>
            @endforeach
        </select>
        <select name="project_id">
            <option value="">All Projects</option>
            @foreach($projects as $project)
                <option value="{{ $project->id }}" @selected((string) request('project_id') === (string) $project->id)>{{ $project->name }}</option>
            @endforeach
        </select>
        <button class="btn btn-secondary">Filter</button>
    </form>
    <a class="btn btn-primary" href="{{ route('payment-requests.create') }}">+ New</a>
    <a class="btn btn-success" href="{{ route('exports.requests') }}">Export</a>
</section>

<section class="table-card">
    <div class="table-wrap">
        <table>
            <thead><tr><th>Date</th><th>Project</th><th>Head</th><th>Payee</th><th>Status</th><th class="num">Amount</th><th>Actions</th></tr></thead>
            <tbody>
            @forelse($requests as $request)
                <tr>
                    <td>{{ $request->request_date?->format('d/m/Y') }}</td>
                    <td>{{ $request->project->name }}</td>
                    <td>{{ $request->paymentHead->name }}</td>
                    <td>{{ $request->payee_name }} @if($request->po_exceeded)<span class="pill danger">PO+</span>@endif</td>
                    <td>
                        <form method="POST" action="{{ route('payment-requests.status', $request) }}">
                            @csrf @method('PATCH')
                            <select name="status" onchange="this.form.submit()">
                                @foreach(App\Models\PaymentRequest::STATUSES as $status)
                                    <option value="{{ $status }}" @selected($request->status === $status)>{{ $status }}</option>
                                @endforeach
                            </select>
                        </form>
                    </td>
                    <td class="num">{{ $fmt($request->amount) }}</td>
                    <td class="actions">
                        <a href="{{ route('exports.voucher', $request) }}">PDF</a>
                        <form method="POST" action="{{ route('payment-requests.destroy', $request) }}" data-confirm="Delete this request?">
                            @csrf @method('DELETE')
                            <button class="link-btn">Delete</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="empty-row">No requests found.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</section>
{{ $requests->links() }}
@endsection
