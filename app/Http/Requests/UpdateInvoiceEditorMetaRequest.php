<?php

namespace App\Http\Requests;

use App\Enums\InvoiceStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateInvoiceEditorMetaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $invoice = $this->route('invoice');

        return [
            'invoice_number' => [
                'sometimes', 'required', 'string', 'max:50',
                Rule::unique('invoices', 'invoice_number')->ignore($invoice?->id),
            ],
            'client_id' => ['nullable', 'exists:clients,id'],
            'status' => ['required', Rule::in(InvoiceStatus::values())],
            'invoice_date' => ['required', 'date'],
            'due_date' => ['nullable', 'date'],
            'currency' => ['required', 'string', 'size:3'],
            'notes' => ['nullable', 'string'],
            'terms' => ['nullable', 'string'],
            'shipping_total' => ['nullable', 'numeric', 'min:0'],
            'extra_discount_type' => ['nullable', Rule::in(['amount', 'percent'])],
            'extra_discount' => array_merge(
                ['nullable', 'numeric', 'min:0'],
                $this->input('extra_discount_type') === 'percent' ? ['max:100'] : []
            ),
            'direction' => ['required', Rule::in(['ltr', 'rtl'])],
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('invoice_number')) {
            $this->merge(['invoice_number' => trim((string) $this->input('invoice_number'))]);
        }
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'invoice_number.unique' => __('This invoice number is already used by another invoice.'),
            'invoice_number.required' => __('Invoice number cannot be empty.'),
        ];
    }
}
