<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePaymentRequestRequest;
use App\Http\Requests\UpdatePaymentStatusRequest;
use App\Models\PaymentHead;
use App\Models\PaymentRequest;
use App\Models\Project;
use App\Models\User;
use App\Models\Vendor;
use App\Models\WorkOrder;
use App\Services\PaymentRequestWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PaymentRequestController extends Controller
{
    public function index(Request $request): View
    {
        $requests = PaymentRequest::query()
            ->visibleTo($request->user())
            ->with(['project', 'paymentHead', 'vendor', 'workOrder', 'requestedBy'])
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')))
            ->when($request->filled('project_id'), fn ($query) => $query->where('project_id', $request->integer('project_id')))
            ->when($request->filled('search'), function ($query) use ($request) {
                $term = '%'.$request->string('search')->toString().'%';
                $query->where(fn ($q) => $q->where('payee_name', 'like', $term)->orWhere('service_order', 'like', $term)->orWhere('description', 'like', $term));
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('payment-requests.index', [
            'requests' => $requests,
            'projects' => Project::orderBy('name')->get(),
            'statuses' => PaymentRequest::STATUSES,
        ]);
    }

    public function create(): View
    {
        return view('payment-requests.create', $this->formData());
    }

    public function store(StorePaymentRequestRequest $request, PaymentRequestWorkflowService $workflow): RedirectResponse
    {
        $data = $request->validated();
        $data = $this->resolvePayee($data);

        $workflow->create($data, $request->user());

        return redirect()->route('payment-requests.index')->with('status', 'Payment request submitted.');
    }

    public function updateStatus(UpdatePaymentStatusRequest $request, PaymentRequest $paymentRequest, PaymentRequestWorkflowService $workflow): RedirectResponse
    {
        $workflow->updateStatus($paymentRequest, $request->string('status')->toString(), $request->user());

        return back()->with('status', 'Status updated.');
    }

    public function destroy(Request $request, PaymentRequest $paymentRequest): RedirectResponse
    {
        abort_unless($request->user()->isAdmin() || ($paymentRequest->requested_by_id === $request->user()->id && $paymentRequest->status === 'Requested'), 403);
        $paymentRequest->delete();

        return back()->with('status', 'Payment request deleted.');
    }

    private function formData(): array
    {
        return [
            'projects' => Project::where('active', true)->orderBy('name')->get(),
            'heads' => PaymentHead::where('active', true)->orderBy('name')->get(),
            'vendors' => Vendor::where('active', true)->orderBy('name')->get(),
            'users' => User::where('active', true)->orderBy('name')->get(),
            'workOrders' => WorkOrder::with('project')->orderBy('wo_number')->get(),
        ];
    }

    private function resolvePayee(array $data): array
    {
        if (! empty($data['vendor_id'])) {
            $vendor = Vendor::findOrFail($data['vendor_id']);
            $data['payee_name'] = $vendor->name;
            $data['service_order'] = ($data['service_order'] ?? null) ?: $vendor->service_order;
        } elseif (! empty($data['payee_user_id'])) {
            $user = User::findOrFail($data['payee_user_id']);
            $data['payee_name'] = $user->name;
            $data['service_order'] = ($data['service_order'] ?? null) ?: $user->employee_code;
        }

        return $data;
    }
}
