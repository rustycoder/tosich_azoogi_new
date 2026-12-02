<?php

namespace App\Http\Requests\Trade;

use App\Enums\TradeApplicationStatus;
use App\Enums\TradeType;
use App\Rules\Turnstile;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTradeRegistrationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $isInvite = $this->route('token') !== null;

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => $isInvite
                ? ['nullable']
                : [
                    'required',
                    'string',
                    'email',
                    'max:255',
                    Rule::unique('users', 'email'),
                    Rule::unique('trade_applications', 'email')->where('status', TradeApplicationStatus::Pending->value),
                ],
            'phone' => ['required', 'string', 'max:50'],
            'company_name' => ['required', 'string', 'max:255'],
            'abn' => ['nullable', 'string', 'max:32'],
            'trade_type' => ['required', 'string', Rule::enum(TradeType::class)],
            'billing_address' => ['nullable', 'string', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'cf-turnstile-response' => [
                Rule::when(
                    ! $isInvite && (bool) config('services.turnstile.enabled') && ! app()->environment('local'),
                    ['required', 'string', new Turnstile],
                ),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.unique' => 'An account or pending trade application already exists for this email address.',
            'cf-turnstile-response.required' => 'Please complete the security check before submitting.',
        ];
    }
}
