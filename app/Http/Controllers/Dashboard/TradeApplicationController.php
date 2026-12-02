<?php

namespace App\Http\Controllers\Dashboard;

use App\Enums\TradeApplicationStatus;
use App\Http\Controllers\Controller;
use App\Models\TradeApplication;
use App\Services\Contracts\ITradeOnboardingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TradeApplicationController extends Controller
{
    public function __construct(
        private ITradeOnboardingService $onboarding,
    ) {}

    public function index(Request $request): View
    {
        $statusParam = (string) $request->query('status', TradeApplicationStatus::Pending->value);
        $activeStatus = TradeApplicationStatus::tryFrom($statusParam) ?? TradeApplicationStatus::Pending;
        $search = dash_search_query($request->query('q'));

        $applications = TradeApplication::query()
            ->with(['reviewer', 'invitation'])
            ->where('status', $activeStatus->value)
            ->when($search !== '', function ($query) use ($search): void {
                $like = '%'.$search.'%';
                $query->where(function ($inner) use ($like): void {
                    $inner->where('name', 'like', $like)
                        ->orWhere('email', 'like', $like)
                        ->orWhere('company_name', 'like', $like)
                        ->orWhere('abn', 'like', $like);
                });
            })
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $counts = [
            TradeApplicationStatus::Pending->value => TradeApplication::query()->where('status', TradeApplicationStatus::Pending->value)->count(),
            TradeApplicationStatus::Approved->value => TradeApplication::query()->where('status', TradeApplicationStatus::Approved->value)->count(),
            TradeApplicationStatus::Rejected->value => TradeApplication::query()->where('status', TradeApplicationStatus::Rejected->value)->count(),
        ];

        return view('dashboard.trade.applications.index', [
            'applications' => $applications,
            'activeStatus' => $activeStatus,
            'statuses' => TradeApplicationStatus::cases(),
            'counts' => $counts,
            'search' => $search,
        ]);
    }

    public function show(TradeApplication $application): View
    {
        $application->load(['reviewer', 'invitation', 'user.tradeProfile']);

        return view('dashboard.trade.applications.show', [
            'application' => $application,
        ]);
    }

    public function approve(Request $request, TradeApplication $application): RedirectResponse
    {
        if (! $application->isPending()) {
            return back()->with('error', 'Only pending applications can be approved.');
        }

        $validated = $request->validate([
            'review_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $this->onboarding->approveApplication(
            $application,
            $request->user(),
            $validated['review_notes'] ?? null,
        );

        return redirect()
            ->route('dashboard.trade.applications.show', $application)
            ->with('status', 'Trade partner approved. A password setup email has been sent to '.$application->email.'.');
    }

    public function reject(Request $request, TradeApplication $application): RedirectResponse
    {
        if (! $application->isPending()) {
            return back()->with('error', 'Only pending applications can be rejected.');
        }

        $validated = $request->validate([
            'review_notes' => ['nullable', 'string', 'max:2000'],
            'notify_applicant' => ['nullable', 'boolean'],
        ]);

        $this->onboarding->rejectApplication(
            $application,
            $request->user(),
            $validated['review_notes'] ?? null,
            (bool) ($validated['notify_applicant'] ?? false),
        );

        return redirect()
            ->route('dashboard.trade.applications.show', $application)
            ->with('status', 'Trade application declined.');
    }
}
