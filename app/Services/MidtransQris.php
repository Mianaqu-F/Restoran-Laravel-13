<?php

namespace App\Services;

use App\Enums\PaymentMethod;
use App\Models\Bill;
use Illuminate\Support\Carbon;
use Midtrans\Config;
use Midtrans\CoreApi;
use Midtrans\Transaction;

class MidtransQris
{
    protected static function boot(): void
    {
        Config::$serverKey = config('midtrans.server_key');
        Config::$isProduction = (bool) config('midtrans.is_production');
    }

    public static function hasValidQr(Bill $bill): bool
    {
        return $bill->midtrans_order_id
            && $bill->qris_string
            && $bill->qris_expires_at?->isFuture()
            && (int) $bill->qris_amount === (int) $bill->total;
    }

    /**
     *
     * @return string created | paid | mismatch
     */
    public static function create(Bill $bill): string
    {
        self::boot();

        if ($bill->midtrans_order_id) {
            $state = self::sync($bill);

            if (in_array($state, ['paid', 'mismatch'], true)) {
                return $state;
            }

            self::expire($bill);
        }

        $bill->recalculate();

        $orderId = $bill->code . '-' . now()->format('His');

        $response = CoreApi::charge([
            'payment_type' => 'qris',
            'transaction_details' => [
                'order_id' => $orderId,
                'gross_amount' => (int) $bill->total,
            ],
            'qris' => ['acquirer' => 'gopay'],
        ]);

        $bill->update([
            'midtrans_order_id' => $orderId,
            'qris_string' => $response->qr_string,
            'qris_amount' => (int) $bill->total,
            'qris_expires_at' => Carbon::parse($response->expiry_time),
        ]);

        return 'created';
    }

    public static function expire(Bill $bill): void
    {
        if (! $bill->midtrans_order_id) {
            return;
        }

        self::boot();

        try {
            Transaction::expire($bill->midtrans_order_id);
        } catch (\Throwable) {
            //
        }

        $bill->update([
            'midtrans_order_id' => null,
            'qris_string' => null,
            'qris_amount' => null,
            'qris_expires_at' => null,
        ]);
    }

    /**
     *
     * @return string none | pending | paid | mismatch | expired | failed | error
     */
    public static function sync(Bill $bill): string
    {
        $bill->refresh();

        if ($bill->isPaid()) {
            return 'paid';
        }

        if (! $bill->midtrans_order_id) {
            return 'none';
        }

        self::boot();

        try {
            $status = (object) Transaction::status($bill->midtrans_order_id);
        } catch (\Throwable $e) {
            report($e);

            return 'error';
        }

        return match ($status->transaction_status ?? null) {
            'settlement', 'capture' => self::settle($bill, $status),
            'expire' => 'expired',
            'cancel', 'deny', 'failure' => 'failed',
            default => 'pending',
        };
    }

    protected static function settle(Bill $bill, object $status): string
    {
        $bill->recalculate();

        $received = (int) round((float) $status->gross_amount);

        if ($received !== (int) $bill->total) {
            return 'mismatch';
        }

        $bill->markPaid(PaymentMethod::Qris, null, (string) $status->transaction_id);

        return 'paid';
    }
}
