<?php

namespace App\Services;

use App\Filament\Resources\MenuItems\MenuItemResource;
use App\Models\MenuItem;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Notifications\Notification;

class StockAlert
{
    public static function check(MenuItem $item, int $before): void
    {
        if (! $item->track_stock) {
            return;
        }

        $after = (int) $item->stock;
        $threshold = (int) $item->low_stock_threshold;

        if ($before > 0 && $after <= 0) {
            $title = "{$item->name} sudah habis";
            $body = 'Menu otomatis ditandai habis di halaman pelanggan.';
            $danger = true;
        } elseif ($after > 0 && $before > $threshold && $after <= $threshold) {
            $title = "Stok {$item->name} menipis";
            $body = "Tinggal {$after} porsi (batas peringatan {$threshold}).";
            $danger = false;
        } else {
            return;
        }

        try {
            $recipients = User::query()->whereIn('role', ['owner', 'cashier'])->get();

            $notification = Notification::make()
                ->title($title)
                ->body($body)
                ->actions([
                    Action::make('lihat')
                        ->label('Atur stok')
                        ->url(MenuItemResource::getUrl('index'))
                        ->button()
                        ->markAsRead(),
                ]);

            ($danger ? $notification->danger() : $notification->warning())
                ->sendToDatabase($recipients);
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
