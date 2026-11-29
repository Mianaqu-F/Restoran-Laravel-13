<?php

namespace App\Livewire;

use App\Enums\PaymentStatus;
use App\Enums\TableStatus;
use App\Models\Bill;
use App\Models\DiningTable;
use Illuminate\Support\Carbon;
use Livewire\Component;

class ReviewPrompt extends Component
{
    public const SHOW_MINUTES = 60;

    public int $table;

    public function render()
    {
        $bill = Bill::query()
            ->where('dining_table_id', $this->table)
            ->whereNotNull('paid_at')
            ->where('paid_at', '>=', now()->subMinutes(self::SHOW_MINUTES))
            ->doesntHave('review')
            ->latest('paid_at')
            ->first();

        if ($bill && $this->sessionEnded($bill)) {
            $bill = null;
        }

        if ($bill) {
            $table = DiningTable::find($this->table);

            if ($table && \App\Models\Review::existsForSession($table)) {
                $bill = null;
            }
        }

        return view('livewire.review-prompt', ['bill' => $bill]);
    }

    protected function sessionEnded(Bill $bill): bool
    {
        $table = DiningTable::find($this->table);

        if (! $table) {
            return true;
        }

        if (in_array($table->status, [TableStatus::Available, TableStatus::Reserved], true)) {
            return true;
        }

        if ($table->occupied_at && Carbon::parse($table->occupied_at)->gt($bill->paid_at)) {
            return true;
        }

        return Bill::query()
            ->where('dining_table_id', $this->table)
            ->where('payment_status', PaymentStatus::Unpaid->value)
            ->where('total', '>', 0)
            ->exists();
    }
}
