<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateReceiptRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Autenticación deshabilitada intencionalmente en esta fase del proyecto.
        return true;
    }

    public function rules(): array
    {
        return [
            'number' => ['required', 'string', 'max:255', Rule::unique('receipts', 'number')->ignore($this->route('receipt'))],
            'issuer_name' => ['required', 'string', 'max:255'],
            'issuer_tax_id' => ['nullable', 'string', 'max:255'],
            'recipient_name' => ['required', 'string', 'max:255'],
            'recipient_tax_id' => ['nullable', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:99999999.99'],
            'currency' => ['required', 'string', 'in:USD,EUR,ARS,BOB,BRL,CLP,COP,MXN,PEN,UYU'],
            'issue_date' => ['required', 'date'],
            'notes' => ['nullable', 'string'],
            'status' => ['sometimes', 'string', 'in:issued,cancelled'],
        ];
    }
}
