<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    protected $fillable = ['project_id', 'invoice_no', 'invoice_date', 'base_value', 'gst_pct', 'total_amount', 'notes'];

    protected function casts(): array
    {
        return ['invoice_date' => 'date', 'base_value' => 'decimal:2', 'gst_pct' => 'decimal:2', 'total_amount' => 'decimal:2'];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function receipts(): HasMany
    {
        return $this->hasMany(Receipt::class);
    }
}
