<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('bills', function (Blueprint $table) {
            $table->string('midtrans_order_id', 50)->nullable()->after('payment_reference');
            $table->text('qris_string')->nullable()->after('midtrans_order_id');
            $table->unsignedInteger('qris_amount')->nullable()->after('qris_string');
            $table->timestamp('qris_expires_at')->nullable()->after('qris_amount');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('bills', function (Blueprint $table) {
            $table->dropColumn(['midtrans_order_id', 'qris_string', 'qris_amount', 'qris_expires_at']);
        });
    }
};
