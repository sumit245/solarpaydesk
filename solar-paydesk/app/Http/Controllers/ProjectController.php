<?php

namespace App\Http\Controllers;

use App\Models\Project;
use Illuminate\View\View;

class ProjectController extends Controller
{
    public function show(Project $project): View
    {
        $project->load(['paymentRequests.paymentHead', 'receipts.invoice', 'invoices.receipts']);

        return view('projects.show', ['project' => $project]);
    }
}
