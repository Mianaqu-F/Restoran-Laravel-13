<?php

namespace App\Events;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Support\Facades\DB;

class StaffBoardUpdated implements ShouldBroadcastNow
{
    use Dispatchable;

    public static function notify(): void
    {
        DB::afterCommit(fn () => rescue(fn () => self::dispatch()));
    }

    public function broadcastOn(): array
    {
        return [new PrivateChannel('staff')];
    }
}
