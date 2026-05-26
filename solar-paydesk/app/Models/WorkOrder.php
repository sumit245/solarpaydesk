<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkOrder extends Model
{
    protected $fillable = ['project_id', 'wo_number', 'description'];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }
}
