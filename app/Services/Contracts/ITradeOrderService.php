<?php

namespace App\Services\Contracts;

use App\Enums\TradeOrderStatus;
use App\Models\TradeOrder;
use App\Models\User;
use Illuminate\Http\UploadedFile;

interface ITradeOrderService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function placeOrder(User $user, array $data, ?UploadedFile $poDocument = null): TradeOrder;

    public function updateStatus(TradeOrder $order, TradeOrderStatus $status, User $admin): TradeOrder;

    public function formatItemsHtmlTable(TradeOrder $order): string;
}
