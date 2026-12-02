<?php

namespace App\Http\Controllers\Dashboard;

use App\Enums\UserType;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Contracts\ITradeOnboardingService;
use Illuminate\Http\JsonResponse;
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
}
