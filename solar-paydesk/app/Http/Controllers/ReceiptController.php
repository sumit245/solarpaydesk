<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreReceiptRequest;
use App\Models\Invoice;
use App\Models\Project;
use App\Models\Receipt;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ReceiptController extends Controller
{
    public function index(): View
    {
        return view('receipts.index', [
            'receipts' => Receipt::with(['project', 'invoice'])->latest('receipt_date')->paginate(20),
            'invoices' => Invoice::with('project')->latest('invoice_date')->get(),
            'projects' => Project::orderBy('name')->get(),
        ]);
    }

    public function store(StoreReceiptRequest $request): RedirectResponse
    {
        Receipt::create($request->validated());

        return back()->with('status', 'Receipt saved.');
    }
}
