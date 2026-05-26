<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Vendor extends Model
{
    protected $fillable = ['name', 'code', 'service_order', 'active'];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }

    public function purchaseOrders(): HasMany
    {
        return $this->hasMany(VendorPurchaseOrder::class);
    }
}
