<?php

use App\Enums\TradeApplicationSource;
use App\Enums\TradeApplicationStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trade_applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trade_invitation_id')->nullable()->constrained()->nullOnDelete();
            $table->string('source', 32)->default(TradeApplicationSource::SelfSignup->value);
            $table->string('name');
            $table->string('email')->index();
            $table->string('phone', 50);
            $table->string('company_name');
            $table->string('abn', 32)->nullable();
            $table->string('trade_type', 64);
            $table->text('billing_address')->nullable();
            $table->text('notes')->nullable();
            $table->string('status', 32)->default(TradeApplicationStatus::Pending->value)->index();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_notes')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('setup_token_hash', 64)->nullable()->unique();
            $table->timestamp('setup_token_expires_at')->nullable();
            $table->timestamp('password_set_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trade_applications');
    }
};
