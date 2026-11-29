<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\DiningTable;

class Review extends Model
{
    protected $fillable = [
        'bill_id',
        'rating',
        'customer_name',
        'comment',
        'is_visible'
    ];

    protected function casts(): array
    {
        return [
            'rating' => 'integer',
            'is_visible' => 'boolean'];
    }

    public function bill(): BelongsTo
    {
        return $this->belongsTo(Bill::class);
    }

    public static function existsForSession(DiningTable $table): bool
    {
        $since = $table->occupied_at ?? now()->subHours(12);

        return static::query()
            ->whereHas('bill', fn ($q) => $q
                ->where('dining_table_id', $table->id)
                ->where('created_at', '>=', $since))
            ->exists();
    }

}
