<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\PaymentRequest;
use App\Models\User;
use App\Models\VendorPurchaseOrder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentRequestWorkflowService
{
    public function create(array $data, User $actor): PaymentRequest
    {
        return DB::transaction(function () use ($data, $actor) {
            $data['requested_by_id'] = $actor->id;
            $data['status'] = 'Requested';
            $data['po_exceeded'] = $this->wouldExceedPo($data);

            $request = PaymentRequest::create($data);
            $request->histories()->create(['status' => 'Requested', 'changed_by_id' => $actor->id]);

            Notification::create([
                'role' => 'admin',
                'type' => $request->po_exceeded ? 'warn' : 'new',
                'message' => "{$actor->name} raised a payment request for {$request->payee_name}.",
                'payment_request_id' => $request->id,
            ]);

            return $request;
        });
    }

    public function updateStatus(PaymentRequest $request, string $status, User $actor): PaymentRequest
    {
        if (! in_array($status, $this->allowedNextStatuses($request, $actor), true)) {
            throw ValidationException::withMessages(['status' => 'This status transition is not allowed for your role.']);
        }

        return DB::transaction(function () use ($request, $status, $actor) {
            $request->update(['status' => $status]);
            $request->histories()->create(['status' => $status, 'changed_by_id' => $actor->id]);

            Notification::create([
                'user_id' => $request->requested_by_id,
                'type' => 'status',
                'message' => "Payment request #{$request->id} moved to {$status}.",
                'payment_request_id' => $request->id,
            ]);

            return $request;
        });
    }

    public function allowedNextStatuses(PaymentRequest $request, User $actor): array
    {
        if ($actor->isAdmin()) {
            return match ($request->status) {
                'Requested' => ['Requested', 'Admin Review', 'Approved', 'Hold', 'Rejected'],
                'Admin Review' => ['Admin Review', 'Approved', 'Hold', 'Rejected'],
                'Approved' => ['Approved', 'Done', 'Hold'],
                'Hold' => ['Hold', 'Admin Review', 'Approved', 'Rejected'],
                default => [$request->status],
            };
        }

        if ($request->requested_by_id === $actor->id && $request->status === 'Approved') {
            return ['Approved', 'Done'];
        }

        return [$request->status];
    }

    public function wouldExceedPo(array $data): bool
    {
        if (empty($data['vendor_id']) || empty($data['project_id'])) {
            return false;
        }

        $limit = VendorPurchaseOrder::query()
            ->where('vendor_id', $data['vendor_id'])
            ->where('status', '!=', 'Closed')
            ->where(function ($query) use ($data) {
                $query->whereNull('project_id')->orWhere('project_id', $data['project_id']);
            })
            ->get()
            ->sum(fn (VendorPurchaseOrder $po) => $po->totalWithGst());

        if ($limit <= 0) {
            return false;
        }

        $used = PaymentRequest::query()
            ->where('vendor_id', $data['vendor_id'])
            ->where('project_id', $data['project_id'])
            ->whereIn('status', ['Requested', 'Admin Review', 'Approved', 'Done'])
            ->sum('amount');

        return ($used + (float) $data['amount']) > $limit;
    }
}
