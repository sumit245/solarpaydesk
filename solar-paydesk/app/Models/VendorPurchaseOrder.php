<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VendorPurchaseOrder extends Model
{
    protected $fillable = ['vendor_id', 'project_id', 'po_number', 'so_number', 'po_value', 'gst_pct', 'po_date', 'status', 'notes'];

    protected function casts(): array
    {
        return ['po_value' => 'decimal:2', 'gst_pct' => 'decimal:2', 'po_date' => 'date'];
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function totalWithGst(): float
    {
        return (float) $this->po_value * (1 + ((float) $this->gst_pct / 100));
    }
}
