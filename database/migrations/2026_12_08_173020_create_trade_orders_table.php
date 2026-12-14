<?php

use App\Enums\TradeOrderStatus;
use App\Enums\TradeOrderSubmissionMode;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trade_orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number', 40)->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('company_name');
            $table->string('contact_name');
            $table->string('email');
            $table->string('phone', 50);
            $table->text('billing_address')->nullable();
            $table->text('delivery_address');
            $table->string('po_number', 100)->nullable()->index();
            $table->string('po_document_path')->nullable();
            $table->string('po_document_name')->nullable();
            $table->string('submission_mode', 32)->default(TradeOrderSubmissionMode::PoOrder->value);
            $table->string('status', 32)->default(TradeOrderStatus::Submitted->value)->index();
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->string('currency', 8)->default('AUD');
            $table->text('notes')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trade_orders');
    }
};
