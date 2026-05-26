<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\PaymentRequest;
use App\Models\Project;
use App\Models\Receipt;
use App\Models\User;
use Illuminate\Support\Collection;

class DashboardService
{
    public function metrics(User $user): array
    {
        $requests = PaymentRequest::query()->visibleTo($user)->with(['project', 'paymentHead'])->get();
        $receipts = Receipt::query()->with('project')->get();
        $invoices = Invoice::query()->with('project')->get();

        return [
            'total_requested' => $requests->sum('amount'),
            'pending_amount' => $requests->whereIn('status', ['Requested', 'Admin Review', 'Hold'])->sum('amount'),
            'approved_amount' => $requests->where('status', 'Approved')->sum('amount'),
            'done_amount' => $requests->where('status', 'Done')->sum('amount'),
            'total_received' => $receipts->sum('amount'),
            'total_invoiced' => $invoices->sum('total_amount'),
            'status' => $this->statusBreakdown($requests),
            'projects' => $this->projectBreakdown($requests, $receipts),
            'recent' => $requests->sortByDesc('created_at')->take(6),
        ];
    }

    private function statusBreakdown(Collection $requests): array
    {
        return collect(PaymentRequest::STATUSES)->mapWithKeys(fn (string $status) => [
            $status => [
                'count' => $requests->where('status', $status)->count(),
                'amount' => $requests->where('status', $status)->sum('amount'),
            ],
        ])->all();
    }

    private function projectBreakdown(Collection $requests, Collection $receipts): Collection
    {
        return Project::query()->orderBy('name')->get()->map(function (Project $project) use ($requests, $receipts) {
            $projectRequests = $requests->where('project_id', $project->id);

            return [
                'project' => $project,
                'requested' => $projectRequests->sum('amount'),
                'approved' => $projectRequests->where('status', 'Approved')->sum('amount'),
                'done' => $projectRequests->where('status', 'Done')->sum('amount'),
                'received' => $receipts->where('project_id', $project->id)->sum('amount'),
            ];
        });
    }
}
