<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->string('station')->default('kitchen');
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->string('status')->default('received')->index();
            $table->timestamp('preparing_at')->nullable();
            $table->timestamp('ready_at')->nullable();
            $table->timestamp('served_at')->nullable();
        });

        DB::statement("
            UPDATE order_items oi
            JOIN orders o ON o.id = oi.order_id
            SET oi.status = CASE o.status WHEN 'completed' THEN 'served' ELSE o.status END
        ");
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn(['status', 'preparing_at', 'ready_at', 'served_at']);
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->dropColumn('station');
        });
    }
};
