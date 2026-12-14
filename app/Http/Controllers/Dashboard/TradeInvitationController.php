<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Http\Requests\Dashboard\BulkTradeInvitationRequest;
use App\Http\Requests\Dashboard\StoreTradeInvitationRequest;
use App\Models\TradeInvitation;
use App\Services\Contracts\ITradeOnboardingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TradeInvitationController extends Controller
{
    public function __construct(
        private ITradeOnboardingService $onboarding,
    ) {}

    public function index(Request $request): View
    {
        $search = dash_search_query($request->query('q'));

        $invitations = TradeInvitation::query()
            ->with(['inviter', 'application'])
            ->when($search !== '', function ($query) use ($search): void {
                $like = '%'.$search.'%';
                $query->where(function ($inner) use ($like): void {
                    $inner->where('email', 'like', $like)
                        ->orWhere('name', 'like', $like)
                        ->orWhere('company_name', 'like', $like);
                });
            })
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('dashboard.trade.invites.index', [
            'invitations' => $invitations,
            'search' => $search,
        ]);
    }

    public function store(StoreTradeInvitationRequest $request): RedirectResponse
    {
        $invitation = $this->onboarding->sendInvitation(
            $request->validated(),
            $request->user(),
        );

        return redirect()
            ->route('dashboard.trade.invites.index')
            ->with('status', 'Trade invitation sent to '.$invitation->email.'.');
    }

    public function bulkStore(BulkTradeInvitationRequest $request): RedirectResponse
    {
        $handle = fopen($request->file('csv_file')->getRealPath(), 'rb');

        if ($handle === false) {
            return back()->with('error', 'Unable to read the uploaded CSV file.');
        }

        $rows = [];
        $header = null;

        while (($line = fgetcsv($handle)) !== false) {
            if ($line === [null] || $line === []) {
                continue;
            }

            if ($header === null) {
                $normalized = array_map(fn ($col): string => strtolower(trim((string) $col)), $line);
                if (in_array('email', $normalized, true)) {
                    $header = $normalized;

                    continue;
                }
                $header = ['email', 'name', 'company_name'];
            }

            $assoc = [];
            foreach ($header as $index => $column) {
                $assoc[$column] = $line[$index] ?? null;
            }

            $rows[] = [
                'email' => (string) ($assoc['email'] ?? ''),
                'name' => $assoc['name'] ?? null,
                'company_name' => $assoc['company_name'] ?? ($assoc['company'] ?? null),
            ];
        }

        fclose($handle);

        $result = $this->onboarding->sendBulkInvitations($rows, $request->user());

        return redirect()
            ->route('dashboard.trade.invites.index')
            ->with('status', "Bulk invite complete: {$result['sent']} sent, {$result['skipped']} skipped.");
    }

    public function resend(Request $request, TradeInvitation $invitation): RedirectResponse
    {
        if ($invitation->isSubmitted()) {
            return back()->with('error', 'This invitation has already been submitted.');
        }

        $this->onboarding->resendInvitation($invitation, $request->user());

        return back()->with('status', 'Invitation resent to '.$invitation->email.'.');
    }

    public function revoke(TradeInvitation $invitation): RedirectResponse
    {
        if ($invitation->isSubmitted()) {
            return back()->with('error', 'Cannot revoke an invitation that was already submitted.');
        }

        $this->onboarding->revokeInvitation($invitation);

        return back()->with('status', 'Invitation revoked for '.$invitation->email.'.');
    }
}
