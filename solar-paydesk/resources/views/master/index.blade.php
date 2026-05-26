@extends('layouts.app')

@section('content')
@php
    $tabUrl = fn (string $tab, array $extra = []) => route('master.index', array_merge(['tab' => $tab], $extra));
    $rentalHeads = $heads->filter(fn ($head) => str_contains(strtolower($head->name), 'rent') || str_contains(strtolower($head->name), 'rental'));
    $rentalHeadOptions = $rentalHeads->isNotEmpty() ? $rentalHeads : $heads;
@endphp

<section class="card master-shell">
    <h2 class="card-title">Master Data Management</h2>
    <p class="master-intro">Manage payees, employees (with login), projects (with budgets), work orders, payment heads, and recurring rentals.</p>

    <nav class="master-tabs" aria-label="Master data sections">
        <a class="master-tab {{ $activeTab === 'payees' ? 'active' : '' }}" href="{{ $tabUrl('payees') }}">Vendors / Payees ({{ $vendors->count() }})</a>
        <a class="master-tab {{ $activeTab === 'employees' ? 'active' : '' }}" href="{{ $tabUrl('employees') }}">Employees ({{ $employees->count() }})</a>
        <a class="master-tab {{ $activeTab === 'projects' ? 'active' : '' }}" href="{{ $tabUrl('projects') }}">Projects + Budget ({{ $projects->count() }})</a>
        <a class="master-tab {{ $activeTab === 'workorders' ? 'active' : '' }}" href="{{ $tabUrl('workorders') }}">Work Orders ({{ $workOrders->count() }})</a>
        <a class="master-tab {{ $activeTab === 'heads' ? 'active' : '' }}" href="{{ $tabUrl('heads') }}">Payment Heads ({{ $heads->count() }})</a>
        <a class="master-tab {{ $activeTab === 'rentals' ? 'active' : '' }}" href="{{ $tabUrl('rentals') }}">Regular Rentals ({{ $rentals->count() }})</a>
    </nav>

    @if($activeTab === 'payees')
        <form method="POST" action="{{ route('master.store', 'vendors') }}" class="master-add-row">
            @csrf
            <input name="name" placeholder="Vendor / Payee name *" required style="flex:2;">
            <input name="code" placeholder="Vendor code (optional)" style="flex:1;">
            <input type="hidden" name="tab" value="payees">
            <button class="btn btn-primary">+ Add Vendor</button>
        </form>

        <div class="bulk-title">Bulk Import</div>
        <form method="POST" action="{{ route('master.import', 'vendors') }}" enctype="multipart/form-data" class="bulk-area">
            @csrf
            <textarea name="bulk_text" placeholder="One name per line:&#10;Sunlight Connect&#10;Jai Jagdamba Industries&#10;Park Cable&#10;..."></textarea>
            <div class="bulk-actions">
                <button class="btn btn-orange">Import All</button>
                <button type="button" class="btn btn-secondary" data-file-trigger="bulk-file">From CSV/Excel file</button>
                <input type="file" id="bulk-file" name="bulk_file" accept=".csv,.xlsx,.xls,.txt" hidden>
                <span>Auto-deduplicates against existing entries.</span>
            </div>
        </form>

        <div class="master-section-bar">
            <div>Vendor / Payee Master <span>({{ $vendors->count() }})</span></div>
            <div class="master-tools">
                <a class="btn btn-success btn-sm" href="{{ route('exports.vendors') }}">📥 Vendor-wise Summary</a>
                <input type="search" data-master-search placeholder="Search vendor...">
            </div>
        </div>

        <div class="master-note">
            <strong>New in v9:</strong> Each vendor can have multiple POs across projects. Click <strong>📋 Manage POs</strong> on any vendor to add PO Number, SO No., PO Value, GST %, and Project. The system warns you when a payment request would exceed the vendor's PO value.
        </div>

        <div class="master-list" id="m-list">
            @foreach($vendors as $vendor)
                @php
                    $poCount = $vendor->purchaseOrders->count();
                    $activeCount = $vendor->purchaseOrders->where('status', '!=', 'Closed')->count();
                    $totalPoValue = $vendor->purchaseOrders->sum(fn ($po) => (float) $po->po_value + ((float) $po->po_value * (float) $po->gst_pct / 100));
                @endphp
                <div class="master-item" data-master-item data-name="{{ strtolower($vendor->name.' '.$vendor->code) }}">
                    <div class="master-item-main">
                        <div class="master-item-name">
                            {{ $vendor->name }}
                            @if($vendor->code)<span class="master-item-code">· {{ $vendor->code }}</span>@endif
                        </div>
                        @if($poCount > 0)
                            <div class="master-item-meta orange">{{ $activeCount }} active PO{{ $activeCount === 1 ? '' : 's' }} · Total: Rs. {{ number_format($totalPoValue, 0) }}</div>
                        @else
                            <div class="master-item-meta">No POs yet</div>
                        @endif
                    </div>
                    <a class="btn btn-orange btn-sm" href="{{ $tabUrl('payees', ['vendor_id' => $vendor->id]) }}#vendor-po-panel">📋 Manage POs ({{ $poCount }})</a>
                    <button type="button" class="icon-btn" data-toggle-target="vendor-edit-{{ $vendor->id }}" aria-label="Edit {{ $vendor->name }}" title="Edit"><i class="fa-solid fa-pen-to-square" aria-hidden="true"></i></button>
                    <form method="POST" action="{{ route('master.vendors.destroy', $vendor) }}" data-confirm="Delete {{ $vendor->name }}? Existing requests will keep their payee text, but the vendor master record and its POs will be removed.">
                        @csrf
                        @method('DELETE')
                        <button class="icon-btn danger" aria-label="Delete {{ $vendor->name }}" title="Delete"><i class="fa-solid fa-trash" aria-hidden="true"></i></button>
                    </form>
                    <form id="vendor-edit-{{ $vendor->id }}" method="POST" action="{{ route('master.vendors.update', $vendor) }}" class="master-inline-edit" hidden>
                        @csrf
                        @method('PATCH')
                        <input name="name" value="{{ $vendor->name }}" required>
                        <input name="code" value="{{ $vendor->code }}" placeholder="Vendor code">
                        <button class="icon-btn success" aria-label="Save {{ $vendor->name }}" title="Save"><i class="fa-solid fa-check" aria-hidden="true"></i></button>
                    </form>
                </div>
            @endforeach
        </div>

        <section class="vendor-po-panel" id="vendor-po-panel">
            <h3>Vendor PO Management</h3>
            <form method="POST" action="{{ route('master.store', 'vendor-pos') }}" class="master-add-row po-row">
                @csrf
                <select name="vendor_id" required>
                    @foreach($vendors as $vendor)
                        <option value="{{ $vendor->id }}" @selected($selectedVendor?->id === $vendor->id)>{{ $vendor->name }}</option>
                    @endforeach
                </select>
                <select name="project_id">
                    <option value="">Any project</option>
                    @foreach($projects as $project)<option value="{{ $project->id }}">{{ $project->name }}</option>@endforeach
                </select>
                <input name="po_number" placeholder="PO Number">
                <input name="so_number" placeholder="SO Number">
                <input type="number" step="0.01" name="po_value" placeholder="PO Value" required>
                <input type="number" step="0.01" name="gst_pct" placeholder="GST %" value="18">
                <select name="status"><option>Active</option><option>Closed</option></select>
                <button class="btn btn-orange">Save PO</button>
            </form>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Vendor</th><th>Project</th><th>PO No.</th><th>SO No.</th><th class="num">PO Value</th><th>GST</th><th>Status</th><th>Actions</th></tr></thead>
                    <tbody>
                    @forelse(($selectedVendor?->purchaseOrders ?? $pos) as $po)
                        @php($poFormId = 'po-edit-'.$po->id)
                        <tr>
                            <td>{{ $po->vendor->name }}</td>
                            <td>
                                <select name="project_id" form="{{ $poFormId }}">
                                    <option value="">Any project</option>
                                    @foreach($projects as $project)<option value="{{ $project->id }}" @selected($po->project_id === $project->id)>{{ $project->name }}</option>@endforeach
                                </select>
                            </td>
                            <td><input name="po_number" form="{{ $poFormId }}" value="{{ $po->po_number }}" placeholder="PO No."></td>
                            <td><input name="so_number" form="{{ $poFormId }}" value="{{ $po->so_number }}" placeholder="SO No."></td>
                            <td class="num"><input class="num" type="number" step="0.01" name="po_value" form="{{ $poFormId }}" value="{{ $po->po_value }}" required></td>
                            <td><input type="number" step="0.01" name="gst_pct" form="{{ $poFormId }}" value="{{ $po->gst_pct }}"></td>
                            <td>
                                <select name="status" form="{{ $poFormId }}">
                                    <option @selected($po->status === 'Active')>Active</option>
                                    <option @selected($po->status === 'Closed')>Closed</option>
                                </select>
                            </td>
                            <td class="table-actions">
                                <form id="{{ $poFormId }}" method="POST" action="{{ route('master.vendor-pos.update', $po) }}">
                                    @csrf
                                    @method('PATCH')
                                </form>
                                <button class="icon-btn success" form="{{ $poFormId }}" aria-label="Save PO {{ $po->po_number ?: $po->id }}" title="Save"><i class="fa-solid fa-check" aria-hidden="true"></i></button>
                                <form method="POST" action="{{ route('master.vendor-pos.destroy', $po) }}" data-confirm="Delete this vendor PO?">
                                    @csrf
                                    @method('DELETE')
                                    <button class="icon-btn danger" aria-label="Delete PO {{ $po->po_number ?: $po->id }}" title="Delete"><i class="fa-solid fa-trash" aria-hidden="true"></i></button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="empty-row">No POs added yet.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    @if($activeTab === 'employees')
        <form method="POST" action="{{ route('master.store', 'employees') }}" class="master-add-row">
            @csrf
            <input name="name" placeholder="Employee name *" required style="flex:2;">
            <input name="employee_code" placeholder="Code (e.g. SL-009) *" required>
            <input name="email" type="email" placeholder="Email (optional)">
            <input name="password" type="password" placeholder="Password *" required>
            <select name="role"><option value="manager">Manager</option><option value="admin">Admin</option></select>
            <button class="btn btn-primary">+ Add Employee</button>
        </form>
        <div class="master-list">
            @foreach($employees as $employee)
                <div class="master-item">
                    <div class="master-item-main">
                        <div class="master-item-name"><strong>{{ $employee->name }}</strong> <span class="pill green">{{ $employee->employee_code }}</span> @if($employee->isAdmin())<span class="pill orange">ADMIN</span>@endif</div>
                        <div class="master-item-meta">Password: •••••••</div>
                    </div>
                    <button type="button" class="icon-btn" data-toggle-target="employee-edit-{{ $employee->id }}" aria-label="Edit {{ $employee->name }}" title="Edit"><i class="fa-solid fa-pen-to-square" aria-hidden="true"></i></button>
                    <form method="POST" action="{{ route('master.employees.destroy', $employee) }}" data-confirm="Delete employee {{ $employee->name }}? They will no longer be able to log in.">
                        @csrf
                        @method('DELETE')
                        <button class="icon-btn danger" @disabled(auth()->id() === $employee->id) aria-label="Delete {{ $employee->name }}" title="Delete"><i class="fa-solid fa-trash" aria-hidden="true"></i></button>
                    </form>
                    <form id="employee-edit-{{ $employee->id }}" method="POST" action="{{ route('master.employees.update', $employee) }}" class="master-inline-edit" hidden>
                        @csrf
                        @method('PATCH')
                        <input name="name" value="{{ $employee->name }}" required>
                        <input name="employee_code" value="{{ $employee->employee_code }}" required>
                        <input name="email" type="email" value="{{ $employee->email }}" placeholder="Email">
                        <input name="password" type="password" placeholder="New password (optional)">
                        <select name="role">
                            <option value="manager" @selected($employee->role === 'manager')>Manager</option>
                            <option value="admin" @selected($employee->role === 'admin')>Admin</option>
                        </select>
                        <label class="inline-check"><input type="checkbox" name="active" value="1" @checked($employee->active)> Active</label>
                        <button class="icon-btn success" aria-label="Save {{ $employee->name }}" title="Save"><i class="fa-solid fa-check" aria-hidden="true"></i></button>
                    </form>
                </div>
            @endforeach
        </div>
    @endif

    @if($activeTab === 'projects')
        <form method="POST" action="{{ route('master.store', 'projects') }}" class="master-add-row">
            @csrf
            <input name="name" placeholder="Project name *" required style="flex:2;">
            <input type="number" step="0.01" name="budget" placeholder="Project budget (Rs.)" style="flex:1;">
            <button class="btn btn-primary">+ Add Project</button>
        </form>
        <div class="master-list">
            @foreach($projects as $project)
                <div class="master-item">
                    <div class="master-item-main project-budget-row">
                        <div class="master-item-name"><strong>{{ $project->name }}</strong></div>
                        <span>Budget:</span>
                        <input type="number" value="{{ $project->budget }}" disabled>
                    </div>
                    <a class="btn btn-success btn-sm" href="{{ route('exports.project', $project) }}">📥 Export</a>
                    <button class="icon-btn danger" disabled aria-label="Delete {{ $project->name }}" title="Delete"><i class="fa-solid fa-trash" aria-hidden="true"></i></button>
                </div>
            @endforeach
        </div>
    @endif

    @if($activeTab === 'workorders')
        <form method="POST" action="{{ route('master.store', 'work-orders') }}" class="master-add-row">
            @csrf
            <select name="project_id" required>@foreach($projects as $project)<option value="{{ $project->id }}">{{ $project->name }}</option>@endforeach</select>
            <input name="wo_number" placeholder="WO number (e.g. WO - 09)" required>
            <input name="description" placeholder="Description (optional)" style="flex:2;">
            <button class="btn btn-primary">+ Add WO</button>
        </form>
        <div class="master-subtle">Work orders are linked to projects. Selected project's WOs auto-show in the New Request form.</div>
        <div class="master-list">
            @foreach($workOrders as $workOrder)
                <div class="master-item">
                    <div class="master-item-main">
                        <div class="master-item-name"><strong>{{ $workOrder->wo_number }}</strong></div>
                        <div class="master-item-meta"><span class="pill green">{{ $workOrder->project->name }}</span> {{ $workOrder->description ? '— '.$workOrder->description : '' }}</div>
                    </div>
                    <button class="icon-btn danger" disabled aria-label="Delete {{ $workOrder->wo_number }}" title="Delete"><i class="fa-solid fa-trash" aria-hidden="true"></i></button>
                </div>
            @endforeach
        </div>
    @endif

    @if($activeTab === 'heads')
        <form method="POST" action="{{ route('master.store', 'heads') }}" class="master-add-row">
            @csrf
            <input name="name" placeholder="Add payment head name..." required>
            <button class="btn btn-primary">+ Add Head</button>
        </form>
        <div class="master-list">
            @foreach($heads as $head)
                <div class="master-item"><div class="master-item-name">{{ $head->name }}</div><button class="icon-btn danger" disabled aria-label="Delete {{ $head->name }}" title="Delete"><i class="fa-solid fa-trash" aria-hidden="true"></i></button></div>
            @endforeach
        </div>
    @endif

    @if($activeTab === 'rentals')
        <form method="POST" action="{{ route('master.store', 'rentals') }}" class="rental-add-box">
            @csrf
            <h3>+ Add Regular Rental (warehouses, guest houses, vehicles)</h3>
            <div class="form-grid">
                <label>Type / Head *
                    <select name="payment_head_id" required>@foreach($rentalHeadOptions as $head)<option value="{{ $head->id }}">{{ $head->name }}</option>@endforeach</select>
                </label>
                <label>Landlord / Owner *
                    <input name="landlord" placeholder="e.g. Tanuja Devi, Sohail Ahmad" required>
                </label>
                <label>Project
                    <select name="project_id"><option value="">-- Any --</option>@foreach($projects as $project)<option value="{{ $project->id }}">{{ $project->name }}</option>@endforeach</select>
                </label>
                <label>Location
                    <input name="location" placeholder="e.g. Purnea, Bahadurganj">
                </label>
                <label>Monthly Amount (Rs.) *
                    <input type="number" step="0.01" name="monthly_amount" placeholder="0" required>
                </label>
                <label>Renewal Date
                    <input type="date" name="renewal_date">
                </label>
                <label>Notes
                    <input name="notes" placeholder="Optional">
                </label>
            </div>
            <div class="rental-actions"><button class="btn btn-primary">+ Add Rental</button></div>
        </form>
        <div class="master-subtle">When you select Rental Vehicle / Rent Warehouse as Payment Head in a new request, these landlords appear automatically in the payee dropdown.</div>
        <div class="master-list">
            @foreach($rentals as $rental)
                <div class="master-item">
                    <div class="master-item-main">
                        <div class="master-item-name"><strong>{{ $rental->landlord }}</strong> <span class="pill orange">{{ $rental->paymentHead->name }}</span></div>
                        <div class="master-item-meta">{{ $rental->location }}{{ $rental->project ? ' · '.$rental->project->name : '' }}{{ $rental->renewal_date ? ' · Renewal: '.$rental->renewal_date->toDateString() : '' }}{{ $rental->notes ? ' · '.$rental->notes : '' }}</div>
                    </div>
                    <div class="rental-amount">Rs. {{ number_format((float) $rental->monthly_amount, 2) }}/mo</div>
                    <button class="btn btn-success btn-sm" disabled>Use →</button>
                    <button class="icon-btn danger" disabled aria-label="Delete {{ $rental->landlord }}" title="Delete"><i class="fa-solid fa-trash" aria-hidden="true"></i></button>
                </div>
            @endforeach
        </div>
    @endif
</section>
@endsection
