<?php

namespace App\Livewire;

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Models\Category;
use App\Models\DiningTable;
use App\Models\MenuItem;
use App\Models\Order;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use App\Models\Bill;
use App\Enums\TableStatus;
use App\Services\StockService;
use App\Enums\PaymentStatus;
use App\Models\PromoCode;

#[Layout('layouts.customer')]
#[Title('Menu')]


class CustomerMenu extends Component
{


    public DiningTable $diningTable;

    /** @var array<int, array{qty: int, note: string}> */
    public array $cart = [];

    public string $customerName = '';

    public ?string $orderCode = null;

    public string $promoInput = '';

    public ?string $promoCode = null;

    public function mount(string $token): void
    {
        $this->diningTable = DiningTable::where('qr_token', $token)
            ->where('is_active', true)
            ->firstOrFail();
    }

    protected function blockedMessage(): ?string
    {
        return $this->diningTable->refresh()->status === TableStatus::Reserved
            ? 'Meja ini sedang dipesan. Silakan hubungi pelayan.'
            : null;
    }

    public function add(int $id): void
    {
        if ($this->blockedMessage()) {
            return;
        }

        $item = MenuItem::where('is_available', true)->find($id);

        if (! $item) {
            return;
        }

        $current = $this->cart[$id]['qty'] ?? 0;

        if ($item->track_stock && $current + 1 > $item->stock) {
            $this->dispatch('stock-limit', message: $item->stock > 0
                ? "Stok {$item->name} tinggal {$item->stock}"
                : "{$item->name} sudah habis");

            return;
        }

        if ($current >= 20) {
            return;
        }

        $this->cart[$id] ??= ['qty' => 0, 'note' => ''];
        $this->cart[$id]['qty'] = $current + 1;
    }

    public function decrement(int $id): void
    {
        if (! isset($this->cart[$id])) {
            return;
        }

        $this->cart[$id]['qty']--;

        if ($this->cart[$id]['qty'] <= 0) {
            unset($this->cart[$id]);
        }
    }

    public function remove(int $id): void
    {
        unset($this->cart[$id]);
    }

    public function placeOrder(): void
    {
        if ($message = $this->blockedMessage()) {
            $this->addError('cart', $message);

            return;
        }
        $this->validate([
            'customerName' => 'nullable|string|max:60',
            'cart' => 'required|array|min:1',
            'cart.*.qty' => 'required|integer|min:1|max:20',
            'cart.*.note' => 'nullable|string|max:120',
        ], [
            'cart.required' => 'Keranjang masih kosong.',
            'cart.min' => 'Keranjang masih kosong.',
            'customerName.max' => 'Nama maksimal 60 karakter.',
        ]);

        $lines = $this->cartLines();

        if ($lines->count() !== count($this->cart)) {
            $availableIds = $lines->map(fn (array $line) => $line['item']->id)->all();
            $this->cart = array_intersect_key($this->cart, array_flip($availableIds));
            $this->addError('cart', 'Ada menu yang baru saja habis dan dihapus dari keranjang. Periksa lagi pesananmu.');

            return;
        }

        try {
        $order = DB::transaction(function () use ($lines) {
            foreach ($lines as $line) {
                $fresh = MenuItem::query()->whereKey($line['item']->id)->lockForUpdate()->first();

                if ($fresh->track_stock && $fresh->stock < $line['qty']) {
                    throw new \RuntimeException(
                        $fresh->stock > 0
                            ? "Stok {$fresh->name} tinggal {$fresh->stock}. Kurangi jumlahnya."
                            : "Maaf, {$fresh->name} baru saja habis."
                    );
                }
            }

            $this->diningTable->refresh()->markOccupied();

            $subtotal = (int) $lines->sum('subtotal');
            $promo = null;
            $discount = 0;

            if ($this->promoCode) {
                $promo = PromoCode::query()->where('code', $this->promoCode)->lockForUpdate()->first();

                $problem = $promo
                    ? $this->promoProblem($promo, $subtotal)
                    : 'Kode promo tidak ditemukan.';

                if ($problem) {
                    throw new \RuntimeException($problem);
                }

                $discount = $promo->discountFor($subtotal);
            }

            $bill = Bill::openFor($this->diningTable);

            $order = Order::create([
                'dining_table_id' => $this->diningTable->id,
                'bill_id' => $bill->id,
                'type' => OrderType::DineIn,
                'status' => OrderStatus::Received,
                'customer_name' => $this->customerName !== '' ? $this->customerName : null,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'total' => $subtotal - $discount,
                'promo_code_id' => $promo?->id,
                'promo_code' => $promo?->code,
            ]);

            foreach ($lines as $line) {
                $order->items()->create([
                    'menu_item_id' => $line['item']->id,
                    'name' => $line['item']->name,
                    'price' => $line['item']->current_price,
                    'quantity' => $line['qty'],
                    'note' => $line['note'] !== '' ? $line['note'] : null,
                    'subtotal' => $line['subtotal'],
                ]);

                StockService::adjust($line['item'], -$line['qty'], 'sale', null, $order);
            }

            $bill->recalculate();

            $promo?->increment('used_count');

            return $order;
        });
        } catch (\RuntimeException $e) {
            $this->addError('cart', $e->getMessage());

            return;
        }


        $this->orderCode = $order->code;
        $this->dispatch('order-placed');
        $this->cart = []; $this->promoCode = null;
        $this->customerName = '';
    }

    protected function cartLines(): Collection
    {
        if ($this->cart === []) {
            return collect();
        }

        return MenuItem::query()
            ->whereIn('id', array_keys($this->cart))
            ->where('is_available', true)
            ->get()
            ->map(function ($item) {
                /** @var MenuItem $item */
                $qty = $this->cart[$item->id]['qty'];

                return [
                    'item' => $item,
                    'qty' => $qty,
                    'note' => trim($this->cart[$item->id]['note'] ?? ''),
                    'subtotal' => $item->current_price * $qty,
                ];
            });
    }

    public function render()
    {
        $categories = Category::query()
            ->where('is_active', true)
            ->with(['menuItems' => fn ($query) => $query->orderBy('sort_order')])
            ->orderBy('sort_order')
            ->get()
            ->filter(fn ($category) => $category->menuItems->isNotEmpty());

        $lines = $this->cartLines();
        $subtotal = (int) $lines->sum('subtotal');

        $promo = $this->promoCode
            ? PromoCode::query()->where('code', $this->promoCode)->first()
            : null;

        $promoProblem = $promo ? $this->promoProblem($promo, $subtotal) : null;
        $discount = ($promo && ! $promoProblem) ? $promo->discountFor($subtotal) : 0;

        return view('livewire.customer-menu', [
            'categories' => $categories,
            'lines' => $lines,
            'count' => $lines->sum('qty'),
            'subtotal' => $subtotal,
            'promoDiscount' => $discount,
            'total' => $subtotal - $discount,
            'promo' => $promo,
            'promoProblem' => $promoProblem,
            'blockedMessage' => $this->blockedMessage(),
        ]);
    }

    protected function promoProblem(PromoCode $promo, int $subtotal): ?string
    {
        if ($subtotal <= 0) {
            return 'Pilih menu dulu sebelum memakai kode promo.';
        }

        if ($message = $promo->problem($subtotal)) {
            return $message;
        }

        $alreadyUsed = Order::query()
            ->where('promo_code_id', $promo->id)
            ->where('status', '!=', OrderStatus::Cancelled->value)
            ->whereHas('bill', fn ($query) => $query
                ->where('dining_table_id', $this->diningTable->id)
                ->where('payment_status', PaymentStatus::Unpaid->value))
            ->exists();

        return $alreadyUsed ? 'Kode ini sudah dipakai di tagihan meja ini.' : null;
    }

    public function applyPromo(): void
    {
        $this->resetErrorBag('promo');

        $code = PromoCode::normalize($this->promoInput);

        if ($code === '') {
            $this->addError('promo', 'Masukkan kode promo.');

            return;
        }

        $promo = PromoCode::query()->where('code', $code)->first();

        if (! $promo) {
            $this->addError('promo', 'Kode promo tidak ditemukan.');

            return;
        }

        if ($message = $this->promoProblem($promo, (int) $this->cartLines()->sum('subtotal'))) {
            $this->addError('promo', $message);

            return;
        }

        $this->promoCode = $promo->code;
        $this->promoInput = '';
    }

    public function removePromo(): void
    {
        $this->promoCode = null;
        $this->resetErrorBag('promo');
    }
}
