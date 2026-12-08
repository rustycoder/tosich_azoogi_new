<?php

namespace App\Http\Controllers\Dashboard;

use App\Enums\UserType;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Contracts\ITradeOnboardingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class TradePartnerController extends Controller
{
    public function __construct(
        private ITradeOnboardingService $onboarding,
    ) {}

    public function index(Request $request): View
    {
        $search = dash_search_query($request->query('q'));

        $partners = User::query()
            ->with('tradeProfile.approver')
            ->where('user_type', UserType::Trader->value)
            ->when($search !== '', function ($query) use ($search): void {
                $like = '%'.$search.'%';
                $query->where(function ($inner) use ($like): void {
                    $inner->where('name', 'like', $like)
                        ->orWhere('email', 'like', $like)
                        ->orWhereHas('tradeProfile', function ($profile) use ($like): void {
                            $profile->where('company_name', 'like', $like)
                                ->orWhere('abn', 'like', $like);
                        });
                });
            })
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('dashboard.trade.partners.index', [
            'partners' => $partners,
            'search' => $search,
        ]);
    }

    public function toggleStatus(User $partner): JsonResponse
    {
        if (! $partner->isTrader()) {
            throw new NotFoundHttpException;
        }

        $partner = $this->onboarding->togglePartnerStatus($partner);

        return response()->json([
            'on' => $partner->isActive(),
            'label' => $partner->status->label(),
            'message' => $partner->isActive() ? 'Trade partner marked active.' : 'Trade partner marked inactive.',
        ]);
    }

    public function updateTerms(Request $request, User $partner): RedirectResponse
    {
        if (! $partner->isTrader()) {
            throw new NotFoundHttpException;
        }

        $validated = $request->validate([
            'has_trade_terms' => ['nullable', 'boolean'],
            'payment_terms' => ['nullable', 'string', 'max:64'],
            'account_code' => ['nullable', 'string', 'max:64'],
        ]);

        $partner->tradeProfile()->updateOrCreate(
            ['user_id' => $partner->id],
            [
                'company_name' => $partner->tradeProfile?->company_name ?? $partner->name,
                'has_trade_terms' => (bool) ($validated['has_trade_terms'] ?? false),
                'payment_terms' => isset($validated['payment_terms']) ? trim((string) $validated['payment_terms']) : null,
                'account_code' => isset($validated['account_code']) ? trim((string) $validated['account_code']) : null,
            ],
        );

        return back()->with('status', 'Trade terms updated for '.$partner->name.'.');
    }
}
