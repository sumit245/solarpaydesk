<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMasterDataRequest extends FormRequest
{
    public function rules(): array
    {
        $type = $this->route('type');

        return match ($type) {
            'projects' => [
                'name' => ['required', 'string', 'max:255', Rule::unique('projects', 'name')],
                'budget' => ['nullable', 'numeric', 'min:0'],
            ],
            'vendors' => [
                'name' => ['required', 'string', 'max:255', Rule::unique('vendors', 'name')],
                'code' => ['nullable', 'string', 'max:255'],
            ],
            'heads' => [
                'name' => ['required', 'string', 'max:255', Rule::unique('payment_heads', 'name')],
            ],
            'employees' => [
                'name' => ['required', 'string', 'max:255'],
                'employee_code' => ['required', 'string', 'max:255', Rule::unique('users', 'employee_code')],
                'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')],
                'password' => ['required', 'string', 'min:6'],
                'role' => ['required', Rule::in(['manager', 'admin'])],
            ],
            'work-orders' => [
                'project_id' => ['required', 'exists:projects,id'],
                'wo_number' => ['required', 'string', 'max:255'],
                'description' => ['nullable', 'string', 'max:1000'],
            ],
            'rentals' => [
                'payment_head_id' => ['required', 'exists:payment_heads,id'],
                'project_id' => ['nullable', 'exists:projects,id'],
                'landlord' => ['required', 'string', 'max:255'],
                'location' => ['nullable', 'string', 'max:255'],
                'monthly_amount' => ['required', 'numeric', 'min:0'],
                'renewal_date' => ['nullable', 'date'],
                'notes' => ['nullable', 'string', 'max:1000'],
            ],
            'vendor-pos' => [
                'vendor_id' => ['required', 'exists:vendors,id'],
                'project_id' => ['nullable', 'exists:projects,id'],
                'po_number' => ['nullable', 'string', 'max:255'],
                'so_number' => ['nullable', 'string', 'max:255'],
                'po_value' => ['required', 'numeric', 'min:0'],
                'gst_pct' => ['nullable', 'numeric', 'min:0', 'max:100'],
                'po_date' => ['nullable', 'date'],
                'status' => ['required', Rule::in(['Active', 'Closed'])],
                'notes' => ['nullable', 'string', 'max:1000'],
            ],
            default => ['name' => ['required', 'string', 'max:255']],
        };
    }
}
