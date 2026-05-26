<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePaymentRequestRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'request_date' => ['required', 'date'],
            'project_id' => ['required', 'exists:projects,id'],
            'payment_head_id' => ['required', 'exists:payment_heads,id'],
            'vendor_id' => ['nullable', 'exists:vendors,id'],
            'payee_user_id' => ['nullable', 'exists:users,id'],
            'work_order_id' => ['nullable', 'exists:work_orders,id'],
            'payee_name' => ['required_without_all:vendor_id,payee_user_id', 'nullable', 'string', 'max:255'],
            'service_order' => ['nullable', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:1'],
            'description' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
