@php
    $groups = $order->items->groupBy(
        fn ($item) => ($item->menuItem?->category?->station ?? \App\Enums\Station::Kitchen)->value
    );

    $total = $order->items->count();
    $served = $order->items->filter(fn ($i) => $i->status === \App\Enums\OrderStatus::Served)->count();

    $groupLabel = ['kitchen' => 'Makanan', 'bar' => 'Minuman'];

    $badge = [
        'received' => ['Menunggu', 'bg-stone-100 text-stone-600'],
        'preparing' => ['Sedang dimasak', 'bg-orange-100 text-orange-700'],
        'ready' => ['Siap diantar', 'bg-sky-100 text-sky-700'],
        'served' => ['Sudah diantar', 'bg-emerald-100 text-emerald-700'],
    ];
@endphp

{{-- Ringkasan --}}
<div class="mt-3 border-t border-dashed border-stone-200 pt-3">
    <div class="text-xs font-medium text-stone-500">
        @if ($total > 0 && $served === $total)
            Semua menu sudah diantar
        @else
            {{ $served }} dari {{ $total }} menu sudah diantar
        @endif
    </div>
    <div class="mt-1.5 h-1.5 w-full overflow-hidden rounded-full bg-stone-100">
        <div class="h-full rounded-full bg-orange-500 transition-all duration-500"
             style="width: {{ $total ? round($served / $total * 100) : 0 }}%"></div>
    </div>
</div>

{{-- Daftar menu per kelompok --}}
@foreach (['kitchen', 'bar'] as $key)
    @continue(! isset($groups[$key]))

    <div class="mt-4">
        <div class="mb-2 text-sm font-bold text-stone-900">{{ $groupLabel[$key] }}</div>

        <ul class="space-y-2.5">
            @foreach ($groups[$key] as $item)
                @php
                    [$label, $class] = $badge[$item->status->value] ?? $badge['served'];

                    if ($key === 'bar' && $item->status->value === 'preparing') {
                        $label = 'Sedang dibuat';
                    }
                @endphp

                <li wire:key="track-item-{{ $item->id }}" class="flex items-start justify-between gap-3 text-sm">
                    <span class="min-w-0 flex-1 leading-snug text-stone-700">
                        @if ($item->quantity > 1)
                            <span class="font-bold text-orange-600">{{ $item->quantity }}×</span>
                        @endif
                        {{ $item->name }}
                        @if ($item->note)
                            <span class="block text-xs italic text-stone-400">“{{ $item->note }}”</span>
                        @endif
                    </span>
                    <span class="shrink-0 rounded-full px-2.5 py-1 text-xs font-bold {{ $class }}">{{ $label }}</span>
                </li>
            @endforeach
        </ul>
    </div>
@endforeach
