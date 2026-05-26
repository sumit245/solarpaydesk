@extends('layouts.app')

@section('content')
<section class="form-card">
    <div class="form-header">
        <div>
            <h2>New Payment Request</h2>
            <p>Fields marked * are required. Once submitted, request goes to Admin for approval.</p>
        </div>
    </div>
    <form method="POST" action="{{ route('payment-requests.store') }}" class="form-body">
        @csrf
        <h3>Request Info</h3>
        <div class="form-grid">
            <label>Date *<input type="date" name="request_date" value="{{ old('request_date', now()->toDateString()) }}" required></label>
            <label>Project *<select name="project_id" required>@foreach($projects as $project)<option value="{{ $project->id }}">{{ $project->name }}</option>@endforeach</select></label>
            <label>Requested By<input value="{{ auth()->user()->name }} ({{ auth()->user()->employee_code }})" disabled></label>
        </div>
        <h3>Payment Head & Amount</h3>
        <div class="form-grid">
            <label>Payment Head *<select name="payment_head_id" required>@foreach($heads as $head)<option value="{{ $head->id }}">{{ $head->name }}</option>@endforeach</select></label>
            <label>Amount (Rs.) *<input type="number" step="0.01" min="1" name="amount" value="{{ old('amount') }}" required></label>
        </div>
        <h3>Payee & Order Details</h3>
        <div class="form-grid">
            <label>Vendor<select name="vendor_id"><option value="">-- Select vendor --</option>@foreach($vendors as $vendor)<option value="{{ $vendor->id }}">{{ $vendor->name }}</option>@endforeach</select></label>
            <label>Employee Payee<select name="payee_user_id"><option value="">-- Select employee --</option>@foreach($users as $user)<option value="{{ $user->id }}">{{ $user->name }} ({{ $user->employee_code }})</option>@endforeach</select></label>
            <label>Manual Payee<input name="payee_name" value="{{ old('payee_name') }}" placeholder="Use when vendor/employee is not listed"></label>
            <label>Work Order<select name="work_order_id"><option value="">-- None --</option>@foreach($workOrders as $wo)<option value="{{ $wo->id }}">{{ $wo->project->name }} - {{ $wo->wo_number }}</option>@endforeach</select></label>
            <label>Service Order<input name="service_order" value="{{ old('service_order') }}" placeholder="Auto-filled when available"></label>
        </div>
        <h3>Description</h3>
        <label>Detail / Description<textarea name="description" placeholder="e.g. 109 Site BOS, Solar Meter, MMS structure for 900 KW">{{ old('description') }}</textarea></label>
        <div class="form-footer">
            <a class="btn btn-secondary" href="{{ route('payment-requests.index') }}">Cancel</a>
            <button class="btn btn-primary">Submit Request</button>
        </div>
    </form>
</section>
@endsection
