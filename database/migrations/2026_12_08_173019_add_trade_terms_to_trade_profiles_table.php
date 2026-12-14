<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('trade_profiles', function (Blueprint $table) {
            $table->boolean('has_trade_terms')->default(false)->after('billing_address');
            $table->string('payment_terms', 64)->nullable()->after('has_trade_terms');
            $table->string('account_code', 64)->nullable()->after('payment_terms');
        });
    }

    public function down(): void
    {
        Schema::table('trade_profiles', function (Blueprint $table) {
            $table->dropColumn(['has_trade_terms', 'payment_terms', 'account_code']);
        });
    }
};
