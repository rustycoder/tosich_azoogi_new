<?php

namespace App\Http\Controllers\Dashboard;

use App\Enums\TradeOrderStatus;
use App\Http\Controllers\Controller;
use App\Models\TradeOrder;
use App\Services\Contracts\ITradeOrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TradeOrderController extends Controller
{
    public function __construct(
        private ITradeOrderService $orders,
    ) {}

    public function index(Request $request): View
    {
        $statusParam = (string) $request->query('status', '');
        $activeStatus = $statusParam !== '' ? TradeOrderStatus::tryFrom($statusParam) : null;
        $search = dash_search_query($request->query('q'));

        $orders = TradeOrder::query()
            ->withCount('items')
            ->when($activeStatus !== null, fn ($q) => $q->where('status', $activeStatus->value))
            ->when($search !== '', function ($query) use ($search): void {
                $like = '%'.$search.'%';
                $query->where(function ($inner) use ($like): void {
                    $inner->where('order_number', 'like', $like)
                        ->orWhere('po_number', 'like', $like)
                        ->orWhere('company_name', 'like', $like)
                        ->orWhere('email', 'like', $like);
                });
            })
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('dashboard.trade.orders.index', [
            'orders' => $orders,
            'statuses' => TradeOrderStatus::cases(),
            'activeStatus' => $activeStatus,
            'search' => $search,
        ]);
    }

    public function show(TradeOrder $order): View
    {
        $order->load(['items', 'user', 'reviewer']);

        return view('dashboard.trade.orders.show', [
            'order' => $order,
            'statuses' => TradeOrderStatus::cases(),
        ]);
    }

    public function updateStatus(Request $request, TradeOrder $order): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'string', Rule::enum(TradeOrderStatus::class)],
        ]);

        $status = TradeOrderStatus::from($validated['status']);
        $this->orders->updateStatus($order, $status, $request->user());

        return back()->with('status', 'Order status updated to '.$status->label().'.');
    }

    public function downloadPo(TradeOrder $order): StreamedResponse
    {
        if (! $order->hasPoDocument() || ! Storage::disk('local')->exists($order->po_document_path)) {
            abort(404);
        }

        return Storage::disk('local')->download(
            $order->po_document_path,
            $order->po_document_name ?: basename($order->po_document_path),
        );
    }
}
