<div wire:poll.5s.visible>
    @if ($orders->isNotEmpty())
        @php
            $steps = ['Diterima', 'Dimasak', 'Siap', 'Diantar'];
            $messages = [
                'Pesanan diterima dapur',
                'Sedang dimasak',
                'Siap, segera diantar',
                'Sudah diantar, selamat menikmati!',
            ];

            $stepOf = fn ($status) => match ($status) {
                \App\Enums\OrderStatus::Received => 0,
                \App\Enums\OrderStatus::Preparing => 1,
                \App\Enums\OrderStatus::Ready => 2,
                \App\Enums\OrderStatus::Served => 3,
                \App\Enums\OrderStatus::Completed => 3,
                default => 0,
            };

            $overall = $orders->map(fn ($o) => $stepOf($o->status))->min();
        @endphp

        <div x-data="{ expanded: {{ $open ? 'true' : 'false' }} }"
             class="mx-4 mt-4 overflow-hidden rounded-3xl bg-white shadow-[0_4px_20px_rgba(234,88,12,0.12)] ring-1 ring-orange-100">

            {{-- ============ Ringkasan ============ --}}
            <button type="button" @click="expanded = ! expanded" class="flex w-full items-center gap-3 px-5 pb-2 pt-4 text-left">
                <span class="min-w-0 flex-1">
                    <span class="block text-xs font-medium text-stone-500">{{ $orders->count() }} pesanan aktif</span>
                    <span class="block truncate text-base font-extrabold leading-tight text-stone-900">{{ $messages[$overall] }}</span>
                </span>
                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-stone-100 text-stone-500">
                    <svg class="h-4 w-4 transition-transform duration-200" :class="expanded ? 'rotate-180' : ''"
                         fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m19 9-7 7-7-7" />
                    </svg>
                </span>
            </button>

            <div class="flex gap-1.5 px-5 pb-4">
                @foreach ($steps as $index => $label)
                    <div class="h-1.5 flex-1 rounded-full transition-colors {{ $index <= $overall ? 'bg-orange-500' : 'bg-stone-200' }}"></div>
                @endforeach
            </div>

            {{-- ============ Rincian ============ --}}
            <div x-show="expanded" x-cloak x-transition class="border-t border-stone-100 bg-stone-50 p-3">
                <div class="space-y-3">
                    @foreach ($orders as $order)
                        @php $current = $stepOf($order->status); @endphp

                        <div wire:key="track-{{ $order->id }}" class="rounded-2xl bg-white p-4 ring-1 ring-stone-100">
                            {{-- Kode + jam --}}
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-mono text-sm font-bold tracking-tight text-stone-900">{{ $order->code }}</span>
                                <span class="flex items-center gap-1.5">
                                    @if ($order->bill?->isPaid())
                                        <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-bold text-emerald-700">Sudah dibayar</span>
                                    @else
                                        <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-bold text-amber-700">Belum dibayar</span>
                                    @endif
                                    <span class="rounded-full bg-stone-100 px-2.5 py-0.5 text-xs font-semibold text-stone-500">{{ $order->created_at->format('H:i') }}</span>
                                </span>
                            </div>

                            {{-- Daftar menu --}}
                            <ul class="mt-3 space-y-1.5 border-t border-dashed border-stone-200 pt-3">
                                @foreach ($order->items as $item)
                                    <li class="flex items-start gap-2 text-sm">
                                        <span class="w-7 shrink-0 font-bold text-orange-600">{{ $item->quantity }}×</span>
                                        <span class="min-w-0 flex-1 leading-snug text-stone-700">
                                            {{ $item->name }}
                                            @if ($item->note)
                                                <span class="block text-xs italic text-stone-400">“{{ $item->note }}”</span>
                                            @endif
                                        </span>
                                    </li>
                                @endforeach
                            </ul>

                            {{-- Tahapan --}}
                            <div class="relative mt-5 grid grid-cols-4">
                                <div class="absolute left-[12.5%] right-[12.5%] top-3.5 h-0.5 bg-stone-200"></div>
                                <div class="absolute left-[12.5%] top-3.5 h-0.5 bg-orange-500 transition-all duration-500"
                                     style="width: {{ $current * 25 }}%"></div>

                                @foreach ($steps as $index => $label)
                                    <div class="relative flex flex-col items-center">
                                        <span class="flex h-7 w-7 items-center justify-center rounded-full text-xs font-bold ring-4 ring-white
                                            {{ $index < $current ? 'bg-orange-500 text-white' : ($index === $current ? 'bg-orange-600 text-white ring-orange-100' : 'bg-stone-100 text-stone-400') }}">
                                            {{ $index <= $current ? '✓' : $index + 1 }}
                                        </span>
                                        <span class="mt-1.5 text-[11px] leading-none {{ $index === $current ? 'font-extrabold text-orange-700' : ($index < $current ? 'font-semibold text-stone-600' : 'text-stone-400') }}">{{ $label }}</span>
                                    </div>
                                @endforeach
                            </div>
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
