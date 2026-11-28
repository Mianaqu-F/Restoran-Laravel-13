<?php

namespace App\Filament\Pages;

use App\Models\User;
use Filament\Pages\Dashboard as BaseDashboard;

class Dashboard extends BaseDashboard
{
    public function mount(): void
    {
        if (User::currentHasRole('kitchen')) {
            $this->redirect(KitchenDisplay::getUrl());
        }
    }

    public static function shouldRegisterNavigation(): bool
    {
        return ! User::currentHasRole('kitchen');
    }
}
