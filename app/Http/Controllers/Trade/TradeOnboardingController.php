<?php

namespace App\Http\Controllers\Trade;

use App\Enums\TradeType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Trade\SetTradePasswordRequest;
use App\Http\Requests\Trade\StoreTradeRegistrationRequest;
use App\Services\Contracts\ITradeOnboardingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TradeOnboardingController extends Controller
{
    public function __construct(
        private ITradeOnboardingService $onboarding,
    ) {}

    public function showPortalLogin(Request $request): View
    {
        return view('pages.trade-login', [
            'tradeTypes' => TradeType::cases(),
            'activeTab' => $request->query('tab', 'signin') === 'apply' ? 'apply' : 'signin',
        ]);
    }

    public function storeSelfSignup(StoreTradeRegistrationRequest $request): RedirectResponse
    {
        $this->onboarding->submitSelfSignup($request->validated());

        return redirect()
            ->route('trade-login', ['tab' => 'apply'])
            ->with('trade_status', 'Your trade registration has been submitted and is currently under review. We have sent a confirmation email and will update you shortly.');
    }

    public function showInviteForm(string $token): View
    {
        $invitation = $this->onboarding->findValidInvitation($token);

        return view('pages.trade-invite', [
            'invitation' => $invitation,
            'token' => $token,
            'tradeTypes' => TradeType::cases(),
        ]);
    }

    public function storeInviteRegistration(StoreTradeRegistrationRequest $request, string $token): RedirectResponse
    {
        $invitation = $this->onboarding->findValidInvitation($token);

        if ($invitation === null) {
            return redirect()
                ->route('trade.invite.show', ['token' => $token])
                ->withErrors(['token' => 'This invitation link is invalid, expired, or has already been used.']);
        }

        $this->onboarding->submitInvitedRegistration($invitation, $request->validated());

        return redirect()
            ->route('trade-login')
            ->with('trade_status', 'Thank you! Your trade registration has been submitted and is currently under review. We will update you shortly.');
    }

    public function showPasswordSetup(string $token): View
    {
        $application = $this->onboarding->findValidSetupApplication($token);

        return view('pages.trade-setup-password', [
            'application' => $application,
            'token' => $token,
        ]);
    }

    public function storePasswordSetup(SetTradePasswordRequest $request, string $token): RedirectResponse
    {
        $application = $this->onboarding->findValidSetupApplication($token);

        if ($application === null) {
            return redirect()
                ->route('trade.setup.show', ['token' => $token])
                ->withErrors(['token' => 'This password setup link is invalid, expired, or has already been used.']);
        }

        $this->onboarding->completePasswordSetup($application, $request->validated('password'));

        return redirect()
            ->route('trade-login')
            ->with('trade_status', 'Registration successful! Your password is set and you can now log in to the Trade Portal.');
    }
}
