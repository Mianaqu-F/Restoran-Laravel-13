<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum OrderStatus: string implements HasLabel, HasColor
{
    case Received = 'received';
    case Preparing = 'preparing';
    case Ready = 'ready';
    case Served = 'served';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function getLabel(): string
    {
        return match ($this) {
            self::Received => 'Diterima',
            self::Preparing => 'Dimasak',
            self::Ready => 'Siap',
            self::Served => 'Diantar',
            self::Completed => 'Selesai',
            self::Cancelled => 'Dibatalkan',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Received => 'info',
            self::Preparing => 'warning',
            self::Ready => 'success',
            self::Served => 'primary',
            self::Completed => 'gray',
            self::Cancelled => 'danger',
        };
    }

    public function next(): ?self
    {
        return match ($this) {
            self::Received => self::Preparing,
            self::Preparing => self::Ready,
            self::Ready => self::Served,
            default => null,
        };
    }

    public function rank(): int
    {
        return match ($this) {
            self::Received => 0,
            self::Preparing => 1,
            self::Ready => 2,
            default => 3,
        };
    }
}
