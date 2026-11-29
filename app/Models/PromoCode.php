<?php

namespace App\Models;

use App\Enums\PromoType;
use Illuminate\Database\Eloquent\Model;

class PromoCode extends Model
{
    protected $fillable = [
        'code', 'description', 'type', 'value', 'max_discount', 'min_spend',
        'usage_limit', 'used_count', 'starts_on', 'ends_on', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'type' => PromoType::class,
            'starts_on' => 'date',
            'ends_on' => 'date',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (PromoCode $promo) {
            $promo->code = strtoupper(trim($promo->code));
        });
    }

    public static function normalize(string $code): string
    {
        return strtoupper(trim($code));
    }

    public function problem(int $subtotal): ?string
    {
        if (! $this->is_active) {
            return 'Kode promo sudah tidak aktif.';
        }

        if ($this->starts_on && today()->lt($this->starts_on)) {
            return 'Kode promo belum berlaku.';
        }

        if ($this->ends_on && today()->gt($this->ends_on)) {
            return 'Kode promo sudah kedaluwarsa.';
        }

        if ($this->usage_limit !== null && $this->used_count >= $this->usage_limit) {
            return 'Kode promo sudah habis dipakai.';
        }

        if ($subtotal < $this->min_spend) {
            return 'Minimal belanja Rp ' . number_format($this->min_spend, 0, ',', '.') . ' untuk memakai kode ini.';
        }

        return null;
    }

    public function discountFor(int $subtotal): int
    {
        $discount = $this->type === PromoType::Percent
            ? (int) floor($subtotal * $this->value / 100)
            : $this->value;

        if ($this->type === PromoType::Percent && $this->max_discount !== null) {
            $discount = min($discount, $this->max_discount);
        }

        return max(0, min($discount, $subtotal));
    }

    public function summary(): string
    {
        if ($this->type === PromoType::Percent) {
            $text = $this->value . '%';

            return $this->max_discount !== null
                ? $text . ' (maks Rp ' . number_format($this->max_discount, 0, ',', '.') . ')'
                : $text;
        }

        return 'Rp ' . number_format($this->value, 0, ',', '.');
    }

    public function isExpired(): bool
    {
        return $this->ends_on !== null && today()->gt($this->ends_on);
    }

    public static function deactivateExpired(): int
    {
        return static::query()
            ->where('is_active', true)
            ->whereNotNull('ends_on')
            ->whereDate('ends_on', '<', today())
            ->update(['is_active' => false]);
    }

    public function statusLabel(): string
    {
        return match (true) {
            $this->isExpired() => 'Kedaluwarsa',
            ! $this->is_active => 'Nonaktif',
            $this->starts_on && today()->lt($this->starts_on) => 'Belum mulai',
            $this->usage_limit !== null && $this->used_count >= $this->usage_limit => 'Habis dipakai',
            default => 'Aktif',
        };
    }
}
