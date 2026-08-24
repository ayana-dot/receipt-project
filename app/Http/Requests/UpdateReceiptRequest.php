<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateReceiptRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $receiptId = $this->route('receipt')?->id ?? $this->route('receipt');

        return [
            'number' => ['sometimes', 'string', 'max:50', Rule::unique('receipts', 'number')->ignore($receiptId)],
            'customer_name' => ['sometimes', 'string', 'max:255'],
            'customer_email' => ['nullable', 'email'],
            'amount' => ['sometimes', 'decimal:0,2', 'min:0', 'max:999999.99'],
            'currency' => ['sometimes', 'string', 'in:USD,EUR,COP,MXN'],
            'status' => ['sometimes', 'in:pending,paid,cancelled'],
            'issued_at' => ['sometimes', 'date'],
            'notes' => ['nullable', 'string'],
        ];
    }
}
