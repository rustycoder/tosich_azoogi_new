<?php

namespace App\Http\Requests\Trade;

use App\Enums\TradeOrderSubmissionMode;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreTradeOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->canPlaceTradeOrder();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'submission_mode' => ['required', 'string', Rule::enum(TradeOrderSubmissionMode::class)],
            'contact_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:50'],
            'delivery_address' => ['required', 'string', 'max:1000'],
            'po_number' => ['nullable', 'string', 'max:100'],
            'po_document' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx', 'max:10240'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['nullable', 'string', 'max:120'],
            'items.*.product_name' => ['required', 'string', 'max:255'],
            'items.*.sku' => ['nullable', 'string', 'max:120'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:100000'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $mode = (string) $this->input('submission_mode', TradeOrderSubmissionMode::PoOrder->value);
                $hasPoNumber = filled($this->input('po_number'));
                $hasPoFile = $this->hasFile('po_document');

                if ($mode === TradeOrderSubmissionMode::PoOrder->value && ! $hasPoNumber && ! $hasPoFile) {
                    $validator->errors()->add(
                        'po_number',
                        'Please enter a PO number or upload a PO document to finalize your order.',
                    );
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'items.required' => 'Your trade cart is empty. Please add at least one product before submitting.',
            'items.min' => 'Your trade cart is empty. Please add at least one product before submitting.',
        ];
    }
}
