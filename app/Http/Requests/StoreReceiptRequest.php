<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreReceiptRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Autenticación deshabilitada intencionalmente en esta fase del proyecto.
        return true;
    }

    public function rules(): array
    {
        $hasOrderId = $this->filled('order_id');

        return [
            'order_id' => ['sometimes', 'nullable', 'integer'],
            'number' => $hasOrderId ? ['sometimes', 'string', 'max:255', 'unique:receipts,number'] : ['required', 'string', 'max:255', 'unique:receipts,number'],
            'issuer_name' => $hasOrderId ? ['sometimes', 'string', 'max:255'] : ['required', 'string', 'max:255'],
            'issuer_tax_id' => ['nullable', 'string', 'max:255'],
            'recipient_name' => $hasOrderId ? ['sometimes', 'string', 'max:255'] : ['required', 'string', 'max:255'],
            'recipient_tax_id' => ['nullable', 'string', 'max:255'],
            'amount' => $hasOrderId ? ['sometimes', 'numeric', 'gt:0', 'max:99999999.99'] : ['required', 'numeric', 'gt:0', 'max:99999999.99'],
            'currency' => $hasOrderId ? ['sometimes', 'string', 'in:USD,EUR,ARS,BOB,BRL,CLP,COP,MXN,PEN,UYU'] : ['required', 'string', 'in:USD,EUR,ARS,BOB,BRL,CLP,COP,MXN,PEN,UYU'],
            'issue_date' => $hasOrderId ? ['sometimes', 'date'] : ['required', 'date'],
            'notes' => ['nullable', 'string'],
            'status' => ['sometimes', 'string', 'in:issued,cancelled'],
        ];
    }
}
