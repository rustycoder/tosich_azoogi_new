<?php

namespace App\Services;

use App\Enums\TradeOrderStatus;
use App\Enums\TradeOrderSubmissionMode;
use App\Models\Product;
use App\Models\TradeOrder;
use App\Models\TradeOrderItem;
use App\Models\User;
use App\Services\Contracts\IEmailTemplateService;
use App\Services\Contracts\ITradeOrderService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class TradeOrderService implements ITradeOrderService
{
    public function __construct(
        private IEmailTemplateService $emailTemplates,
    ) {}

    public function placeOrder(User $user, array $data, ?UploadedFile $poDocument = null): TradeOrder
    {
        $user->loadMissing('tradeProfile');
        $profile = $user->tradeProfile;

        $mode = TradeOrderSubmissionMode::tryFrom((string) ($data['submission_mode'] ?? ''))
            ?? TradeOrderSubmissionMode::PoOrder;

        $poDocumentPath = null;
        $poDocumentName = null;

        if ($poDocument !== null) {
            $poDocumentName = $poDocument->getClientOriginalName();
            $poDocumentPath = $poDocument->store('trade-po', 'local');
        }

        $order = DB::transaction(function () use ($user, $profile, $data, $mode, $poDocumentPath, $poDocumentName): TradeOrder {
            $resolvedItems = [];
            $subtotal = 0.0;

            foreach ($data['items'] as $rawItem) {
                $qty = max(1, (int) ($rawItem['quantity'] ?? 1));
                $product = $this->resolveProduct($rawItem['product_id'] ?? null, $rawItem['sku'] ?? null);
                $sku = trim((string) ($rawItem['sku'] ?? $product?->product_code ?? ''));
                $productName = $product?->product_name ?? trim((string) ($rawItem['product_name'] ?? 'Product'));

                $unitPrice = $product?->resolveTradeUnitPrice($qty, $sku !== '' ? $sku : null);
                $lineTotal = $unitPrice !== null ? round($unitPrice * $qty, 2) : null;

                if ($lineTotal !== null) {
                    $subtotal = round($subtotal + $lineTotal, 2);
                }

                $resolvedItems[] = [
                    'product_id' => $product?->id,
                    'product_name' => $productName,
                    'sku' => $sku !== '' ? $sku : null,
                    'selected_options' => is_array($rawItem['selected_options'] ?? null) ? $rawItem['selected_options'] : null,
                    'quantity' => $qty,
                    'unit_price' => $unitPrice,
                    'line_total' => $lineTotal,
                ];
            }

            $prefix = $mode === TradeOrderSubmissionMode::SalesEmail ? 'AZG-SQ' : 'AZG-PO';
            $orderNumber = $prefix.'-'.now()->format('Ym').'-'.strtoupper(Str::random(5));

            $order = TradeOrder::query()->create([
                'order_number' => $orderNumber,
                'user_id' => $user->id,
                'company_name' => $profile?->company_name ?? $user->name,
                'contact_name' => trim((string) ($data['contact_name'] ?? $user->name)),
                'email' => $user->email,
                'phone' => trim((string) ($data['phone'] ?? $profile?->phone ?? '')),
                'billing_address' => $profile?->billing_address,
                'delivery_address' => trim((string) ($data['delivery_address'] ?? '')),
                'po_number' => filled($data['po_number'] ?? null) ? trim((string) $data['po_number']) : null,
                'po_document_path' => $poDocumentPath,
                'po_document_name' => $poDocumentName,
                'submission_mode' => $mode,
                'status' => TradeOrderStatus::Submitted,
                'subtotal' => $subtotal,
                'currency' => 'AUD',
                'notes' => filled($data['notes'] ?? null) ? trim((string) $data['notes']) : null,
            ]);

            foreach ($resolvedItems as $itemData) {
                TradeOrderItem::query()->create([
                    'trade_order_id' => $order->id,
                    ...$itemData,
                ]);
            }

            return $order->load('items');
        });

        $this->dispatchOrderEmails($order);

        return $order;
    }

    public function updateStatus(TradeOrder $order, TradeOrderStatus $status, User $admin): TradeOrder
    {
        $order->update([
            'status' => $status,
            'reviewed_by' => $admin->id,
            'reviewed_at' => now(),
        ]);

        return $order->fresh();
    }

    public function formatItemsHtmlTable(TradeOrder $order): string
    {
        $order->loadMissing('items');

        $html = '<table border="0" cellpadding="0" cellspacing="0" width="100%" style="margin:18px 0;border:1px solid #ececec;border-radius:6px;overflow:hidden;border-collapse:collapse;">';
        $html .= '<thead><tr style="background:#f9fafb;border-bottom:1px solid #ececec;text-align:left;font-size:12px;color:#555555;">';
        $html .= '<th style="padding:10px 12px;">Product</th><th style="padding:10px 12px;">SKU</th><th style="padding:10px 12px;text-align:center;">Qty</th><th style="padding:10px 12px;text-align:right;">Unit</th><th style="padding:10px 12px;text-align:right;">Total</th>';
        $html .= '</tr></thead><tbody>';

        foreach ($order->items as $item) {
            $unit = $item->unit_price !== null ? '$'.number_format((float) $item->unit_price, 2) : 'Quote';
            $total = $item->line_total !== null ? '$'.number_format((float) $item->line_total, 2) : 'Quote';

            $html .= '<tr style="border-bottom:1px solid #f0f0f0;font-size:13px;color:#111111;">';
            $html .= '<td style="padding:9px 12px;">'.e($item->product_name).'</td>';
            $html .= '<td style="padding:9px 12px;color:#555555;">'.e($item->sku ?? '—').'</td>';
            $html .= '<td style="padding:9px 12px;text-align:center;">'.e((string) $item->quantity).'</td>';
            $html .= '<td style="padding:9px 12px;text-align:right;">'.e($unit).'</td>';
            $html .= '<td style="padding:9px 12px;text-align:right;font-weight:600;">'.e($total).'</td>';
            $html .= '</tr>';
        }

        $html .= '</tbody></table>';

        return $html;
    }

    private function resolveProduct(mixed $productId, mixed $sku): ?Product
    {
        if (is_numeric($productId)) {
            $byId = Product::query()->find((int) $productId);
            if ($byId !== null) {
                return $byId;
            }
        }

        if (is_string($productId) && trim($productId) !== '') {
            $trimmed = trim($productId);
            $byAirtable = Product::query()->where('airtable_id', $trimmed)->first()
                ?? Product::query()->whereRaw('LOWER(product_code) = ?', [mb_strtolower($trimmed)])->first();

            if ($byAirtable !== null) {
                return $byAirtable;
            }
        }

        if (is_string($sku) && trim($sku) !== '') {
            return Product::query()->whereRaw('LOWER(product_code) = ?', [mb_strtolower(trim($sku))])->first();
        }

        return null;
    }

    private function dispatchOrderEmails(TradeOrder $order): void
    {
        $itemsTable = $this->formatItemsHtmlTable($order);
        $subtotalText = (float) $order->subtotal > 0
            ? '$'.number_format((float) $order->subtotal, 2).' AUD (Ex-GST)'
            : 'To be quoted';

        $tokens = [
            'name' => $order->contact_name,
            'company_name' => $order->company_name,
            'email' => $order->email,
            'phone' => $order->phone,
            'order_number' => $order->order_number,
            'po_number' => $order->po_number ?: ($order->hasPoDocument() ? 'See attached PO document' : '—'),
            'submission_mode' => $order->submission_mode->label(),
            'subtotal' => $subtotalText,
            'delivery_address' => $order->delivery_address,
            'notes' => $order->notes ?: '—',
            'items_table' => $itemsTable,
            'order_url' => route('trade.orders.show', $order),
            'dashboard_url' => route('dashboard.trade.orders.show', $order),
        ];

        $this->emailTemplates->sendTemplateTo(
            EmailTemplateService::KEY_TRADE_ORDER_CONFIRMATION,
            $order->email,
            $tokens,
        );

        $attachments = [];
        if ($order->hasPoDocument() && Storage::disk('local')->exists($order->po_document_path)) {
            $attachments[] = [
                'path' => Storage::disk('local')->path($order->po_document_path),
                'name' => $order->po_document_name ?: basename($order->po_document_path),
            ];
        }

        $this->emailTemplates->sendTemplateToConfiguredRecipients(
            EmailTemplateService::KEY_TRADE_ORDER_ADMIN_ALERT,
            $tokens,
            replyToEmail: $order->email,
            replyToName: $order->contact_name,
            attachments: $attachments,
        );
    }
}
