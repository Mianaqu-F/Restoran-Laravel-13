<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bills', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->foreignId('dining_table_id')->nullable()->constrained()->nullOnDelete();
            $table->string('payment_status')->default('unpaid');
            $table->string('payment_method')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->unsignedInteger('total')->default(0);
            $table->unsignedInteger('amount_received')->nullable();
            $table->string('payment_reference')->nullable();
            $table->timestamps();
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('bill_id')->nullable()->after('dining_table_id')->constrained()->nullOnDelete();
        });

        // Pesanan lama: satu tagihan per pesanan, membawa data pembayarannya
        DB::table('orders')->orderBy('id')->get()->each(function ($order) {
            $billId = DB::table('bills')->insertGetId([
                'code' => 'BIL-' . now()->format('ymd') . '-' . Str::upper(Str::random(4)),
                'dining_table_id' => $order->dining_table_id,
                'payment_status' => $order->payment_status,
                'payment_method' => $order->payment_method,
                'paid_at' => $order->paid_at,
                'total' => $order->status === 'cancelled' ? 0 : $order->total,
                'amount_received' => $order->amount_received,
                'payment_reference' => $order->payment_reference,
                'created_at' => $order->created_at,
                'updated_at' => now(),
            ]);

            DB::table('orders')->where('id', $order->id)->update(['bill_id' => $billId]);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn([
                'payment_status', 'payment_method', 'paid_at',
                'amount_received', 'payment_reference',
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('payment_status')->default('unpaid');
            $table->string('payment_method')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->unsignedInteger('amount_received')->nullable();
            $table->string('payment_reference')->nullable();
        });

        DB::table('orders')->whereNotNull('bill_id')->get()->each(function ($order) {
            $bill = DB::table('bills')->find($order->bill_id);

            if ($bill) {
                DB::table('orders')->where('id', $order->id)->update([
                    'payment_status' => $bill->payment_status,
                    'payment_method' => $bill->payment_method,
                    'paid_at' => $bill->paid_at,
                    'amount_received' => $bill->amount_received,
                    'payment_reference' => $bill->payment_reference,
                ]);
            }
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('bill_id');
        });

        Schema::dropIfExists('bills');
    }
};
