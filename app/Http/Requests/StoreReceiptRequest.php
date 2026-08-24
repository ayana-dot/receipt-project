<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreReceiptRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'number' => ['required', 'string', 'max:50', 'unique:receipts,number'],
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_email' => ['nullable', 'email'],
            'amount' => ['required', 'decimal:0,2', 'min:0', 'max:999999.99'],
            'currency' => ['required', 'string', 'in:USD,EUR,COP,MXN'],
            'status' => ['sometimes', 'in:pending,paid,cancelled'],
            'issued_at' => ['required', 'date'],
            'notes' => ['nullable', 'string'],
        ];
    }
}
