<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Rental extends Model
{
    protected $fillable = ['payment_head_id', 'project_id', 'landlord', 'location', 'monthly_amount', 'renewal_date', 'notes'];

    protected function casts(): array
    {
        return ['monthly_amount' => 'decimal:2', 'renewal_date' => 'date'];
    }

    public function paymentHead(): BelongsTo
    {
        return $this->belongsTo(PaymentHead::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }
}
