<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PaymentRequest extends Model
{
    public const STATUSES = ['Requested', 'Admin Review', 'Approved', 'Done', 'Hold', 'Rejected'];

    protected $fillable = [
        'request_date',
        'project_id',
        'payment_head_id',
        'vendor_id',
        'payee_user_id',
        'work_order_id',
        'payee_name',
        'service_order',
        'amount',
        'description',
        'status',
        'po_exceeded',
        'requested_by_id',
    ];

    protected function casts(): array
    {
        return ['request_date' => 'date', 'amount' => 'decimal:2', 'po_exceeded' => 'boolean'];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function paymentHead(): BelongsTo
    {
        return $this->belongsTo(PaymentHead::class);
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function payeeUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'payee_user_id');
    }

    public function workOrder(): BelongsTo
    {
        return $this->belongsTo(WorkOrder::class);
    }

    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by_id');
    }

    public function histories(): HasMany
    {
        return $this->hasMany(PaymentRequestStatusHistory::class);
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $user->isAdmin() ? $query : $query->where('requested_by_id', $user->id);
    }
}
