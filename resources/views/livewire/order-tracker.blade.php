<div wire:poll.1s.visible>
    @if ($orders->isNotEmpty())
        @php
            $allItems = $orders->flatMap->items;
            $allTotal = $allItems->count();
            $allServed = $allItems->filter(fn ($i) => $i->status === \App\Enums\OrderStatus::Served)->count();
            $allReady = $allItems->filter(fn ($i) => $i->status === \App\Enums\OrderStatus::Ready)->count();
            $percent = $allTotal ? round($allServed / $allTotal * 100) : 0;

            if ($allTotal > 0 && $allServed === $allTotal) {
                $headline = 'Semua menu sudah diantar, selamat menikmati!';
            } elseif ($allReady > 0) {
                $headline = $allReady . ' menu siap, segera diantar';
            } else {
                $headline = $allServed . ' dari ' . $allTotal . ' menu sudah diantar';
            }
        @endphp

        <div x-data="{ expanded: {{ $open ? 'true' : 'false' }} }"
             class="mx-4 mt-4 overflow-hidden rounded-3xl bg-white shadow-[0_4px_20px_rgba(234,88,12,0.12)] ring-1 ring-orange-100">

            {{-- ============ Ringkasan ============ --}}
            <button type="button" @click="expanded = ! expanded" class="flex w-full items-center gap-3 px-5 pb-2 pt-4 text-left">
                <span class="min-w-0 flex-1">
                    <span class="block text-xs font-medium text-stone-500">{{ $orders->count() }} pesanan aktif</span>
                    <span class="block truncate text-base font-extrabold leading-tight text-stone-900">{{ $headline }}</span>
                </span>
                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-stone-100 text-stone-500">
                    <svg class="h-4 w-4 transition-transform duration-200" :class="expanded ? 'rotate-180' : ''"
                         fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m19 9-7 7-7-7" />
                    </svg>
                </span>
            </button>

            <div class="px-5 pb-4">
                <div class="h-1.5 w-full overflow-hidden rounded-full bg-stone-200">
                    <div class="h-full rounded-full bg-orange-500 transition-all duration-500" style="width: {{ $percent }}%"></div>
                </div>
            </div>

            {{-- ============ Rincian ============ --}}
            <div x-show="expanded" x-cloak x-transition class="border-t border-stone-100 bg-stone-50 p-3">
                <div class="space-y-3">
                    @foreach ($orders as $order)
                        <div wire:key="track-{{ $order->id }}" class="rounded-2xl bg-white p-4 ring-1 ring-stone-100">
                            {{-- Kode + status bayar + jam --}}
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-sm font-bold text-stone-900">{{ $order->code }}</span>
                                <span class="flex items-center gap-1.5">
                                    @if ($order->bill?->isPaid())
                                        <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-bold text-emerald-700">Sudah dibayar</span>
                                    @else
                                        <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-bold text-amber-700">Belum dibayar</span>
                                    @endif
                                    <span class="rounded-full bg-stone-100 px-2.5 py-0.5 text-xs font-semibold text-stone-500">{{ $order->created_at->format('H:i') }}</span>
                                </span>
                            </div>

                            {{-- Menu per kelompok, status per menu --}}
                            @include('livewire.partials.order-items', ['order' => $order])
                        </div>
                    @endforeach
                </div>

                {{-- ============ Pembayaran ============ --}}
                @if ($unpaidBill && $unpaidBill->total > 0)
                    <div class="mt-3 flex items-center justify-between gap-3 rounded-2xl bg-white px-4 py-3 ring-1 ring-stone-100">
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-stone-700">Belum dibayar</p>
                            <p class="text-xs text-stone-400">Bayar di kasir</p>
                        </div>
                        <span class="shrink-0 text-lg font-extrabold text-stone-900">Rp {{ number_format($unpaidBill->total, 0, ',', '.') }}</span>
                    </div>
                @else
                    <div class="mt-3 rounded-2xl bg-emerald-50 px-4 py-3 ring-1 ring-emerald-200">
                        <p class="text-sm font-bold text-emerald-800">Sudah dibayar</p>
                        <p class="text-xs text-emerald-700">Terima kasih sudah makan di sini!</p>
                    </div>
                @endif
            </div>
        </div>
    @endif
</div>
