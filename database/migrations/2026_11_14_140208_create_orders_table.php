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
        Schema::create('orders', function (Blueprint $table) {
        $table->id();
        $table->string('code')
            ->unique();
        $table->foreignId('dining_table_id')
            ->nullable()
            ->constrained()
            ->nullOnDelete();
        $table->string('type')
            ->default('dine_in');
        $table->string('status')
            ->default('received');
        $table->string('payment_status')
            ->default('unpaid');
        $table->string('customer_name')
            ->nullable();
        $table->string('customer_phone')
            ->nullable();
        $table->text('notes')
            ->nullable();
        $table->unsignedInteger('subtotal')
            ->default(0);
        $table->unsignedInteger('discount')
            ->default(0);
        $table->unsignedInteger('total')
            ->default(0);
        $table->timestamps();
    });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
