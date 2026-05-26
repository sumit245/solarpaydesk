<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreInvoiceRequest;
use App\Models\Invoice;
use Illuminate\Http\RedirectResponse;

class InvoiceController extends Controller
{
    public function store(StoreInvoiceRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['gst_pct'] = $data['gst_pct'] ?? 0;
        $data['total_amount'] = (float) $data['base_value'] * (1 + ((float) $data['gst_pct'] / 100));

        Invoice::create($data);

        return back()->with('status', 'Invoice saved.');
    }
}
