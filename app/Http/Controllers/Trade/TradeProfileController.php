<?php

namespace App\Http\Controllers\Trade;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TradeProfileController extends Controller
{
    public function show(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if (! $user?->isTrader()) {
            return redirect('/dashboard');
        }

        $user->load('tradeProfile');

        return view('pages.trade-profile', [
            'user' => $user,
            'profile' => $user->tradeProfile,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (! $user?->isTrader()) {
            abort(403);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:50'],
            'billing_address' => ['nullable', 'string', 'max:1000'],
        ]);

        $user->update([
            'name' => trim($validated['name']),
        ]);

        if ($user->tradeProfile !== null) {
            $user->tradeProfile->update([
                'phone' => trim($validated['phone']),
                'billing_address' => isset($validated['billing_address']) ? trim($validated['billing_address']) : null,
            ]);
        }

        return back()->with('status', 'Trade profile updated.');
    }
}
