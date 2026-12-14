<?php

namespace App\Http\Controllers\Trade;

use App\Enums\TradeOrderSubmissionMode;
use App\Http\Controllers\Controller;
use App\Http\Requests\Trade\StoreTradeOrderRequest;
use App\Models\TradeOrder;
use App\Services\Contracts\ITradeOrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TradeOrderController extends Controller
{
    public function __construct(
        private ITradeOrderService $orders,
    ) {}

    public function checkout(Request $request): View
    {
        $user = $request->user();
        $user->loadMissing('tradeProfile');

        return view('pages.trade-checkout', [
            'user' => $user,
            'profile' => $user->tradeProfile,
            'defaultMode' => $request->query('mode') === TradeOrderSubmissionMode::SalesEmail->value
                ? TradeOrderSubmissionMode::SalesEmail->value
                : TradeOrderSubmissionMode::PoOrder->value,
        ]);
    }

    public function store(StoreTradeOrderRequest $request): RedirectResponse
    {
        $order = $this->orders->placeOrder(
            $request->user(),
            $request->validated(),
            $request->file('po_document'),
        );

        $message = $order->submission_mode === TradeOrderSubmissionMode::SalesEmail
            ? "Your cart ({$order->order_number}) has been emailed to sales@azoogi.com."
            : "Order {$order->order_number} submitted successfully.";

        return redirect()
            ->route('trade.orders.show', $order)
            ->with([
                'status' => $message,
                'clear_quote' => true,
            ]);
    }

    public function index(Request $request): View
    {
        $orders = TradeOrder::query()
            ->withCount('items')
            ->where('user_id', $request->user()->id)
            ->latest('id')
            ->paginate(15);

        return view('pages.trade-orders', [
            'orders' => $orders,
        ]);
    }

    public function show(Request $request, TradeOrder $order): View
    {
        if ($order->user_id !== $request->user()->id) {
            abort(403);
        }

        $order->load('items');

        return view('pages.trade-order-show', [
            'order' => $order,
        ]);
    }

    public function downloadPo(Request $request, TradeOrder $order): StreamedResponse
    {
        if ($order->user_id !== $request->user()->id) {
            abort(403);
        }

        if (! $order->hasPoDocument() || ! Storage::disk('local')->exists($order->po_document_path)) {
            abort(404);
        }

        return Storage::disk('local')->download(
            $order->po_document_path,
            $order->po_document_name ?: basename($order->po_document_path),
        );
    }
}
