<?php

namespace App\Http\Controllers\Trade;

use App\Http\Controllers\Controller;
use App\Http\Requests\Trade\ForgotTradePasswordRequest;
use App\Http\Requests\Trade\ResetTradePasswordRequest;
use App\Services\Contracts\ITradeOnboardingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TradePasswordController extends Controller
{
    public function __construct(
        private ITradeOnboardingService $onboarding,
    ) {}

    public function showForgotForm(): View
    {
        return view('pages.trade-forgot-password');
    }

    public function sendResetLink(ForgotTradePasswordRequest $request): RedirectResponse
    {
        $this->onboarding->sendPasswordResetLink($request->validated('email'));

        return back()->with(
            'trade_status',
            'If an active trade account matches that email address, we have sent a password reset link.',
        );
    }

    public function showResetForm(Request $request, string $token): View
    {
        $email = (string) $request->query('email', '');
        $user = $this->onboarding->findValidPasswordResetUser($email, $token);

        return view('pages.trade-reset-password', [
            'token' => $token,
            'email' => $email,
            'valid' => $user !== null,
        ]);
    }

    public function resetPassword(ResetTradePasswordRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $user = $this->onboarding->findValidPasswordResetUser($validated['email'], $validated['token']);

        if ($user === null) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'This password reset link is invalid or has expired.']);
        }

        $this->onboarding->completePasswordReset($user, $validated['token'], $validated['password']);

        return redirect()
            ->route('trade-login')
            ->with('trade_status', 'Your password has been reset. You can now log in to the Trade Portal.');
    }
}
