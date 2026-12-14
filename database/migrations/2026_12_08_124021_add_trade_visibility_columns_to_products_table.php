<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->integer('stock_qty')->nullable()->after('stocked_item');
            $table->string('stock_status', 64)->nullable()->after('stock_qty');
            $table->string('lead_time', 120)->nullable()->after('stock_status');
            $table->string('backorder_eta', 120)->nullable()->after('lead_time');
            $table->json('pricing_tiers')->nullable()->after('options');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn([
                'stock_qty',
                'stock_status',
                'lead_time',
                'backorder_eta',
                'pricing_tiers',
            ]);
        });
    }
};
