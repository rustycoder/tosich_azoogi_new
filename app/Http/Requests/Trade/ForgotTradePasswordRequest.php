<?php

namespace App\Http\Requests\Trade;

use App\Rules\Turnstile;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ForgotTradePasswordRequest extends FormRequest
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
        return [
            'email' => ['required', 'string', 'email', 'max:255'],
            'cf-turnstile-response' => [
                Rule::when(
                    (bool) config('services.turnstile.enabled') && ! app()->environment('local'),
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
            'cf-turnstile-response.required' => 'Please complete the security check before submitting.',
        ];
    }
}
