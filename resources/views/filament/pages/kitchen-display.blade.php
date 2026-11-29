    <x-filament-panels::page>
        <div
            wire:poll.2s="onBoardUpdated"
            data-now="{{ $serverNow }}"
            x-data="{
                offset: 0,
                now: Math.floor(Date.now() / 1000),
                elapsed(since) { return Math.max(0, this.now + this.offset - since) },
                fmt(since) {
                    const s = this.elapsed(since)
                    return String(Math.floor(s / 60)).padStart(2, '0') + ':' + String(s % 60).padStart(2, '0')
                },
                color(since) {
                    const m = this.elapsed(since) / 60
                    return m >= 20 ? '#dc2626' : (m >= 10 ? '#d97706' : '#16a34a')
                },
            }"
            x-init="offset = Number($el.dataset.now) - Math.floor(Date.now() / 1000); setInterval(() => now = Math.floor(Date.now() / 1000), 1000)"
        >
            {{-- Tombol suara --}}
            <div
                wire:ignore
                x-data="{
                    enabled: window.kitchenSoundOn === true,
                    ctx: window.kitchenAudioCtx ?? null,
                    unlock() {
                        if (! this.ctx) {
                            this.ctx = new (window.AudioContext || window.webkitAudioContext)();
                            window.kitchenAudioCtx = this.ctx;
                        }
                        if (this.ctx.state === 'suspended') {
                            this.ctx.resume();
                        }
                    },
                    toggle() {
                        this.enabled = ! this.enabled;
                        window.kitchenSoundOn = this.enabled;
                        if (this.enabled) {
                            this.unlock();
                            this.play();
                        }
                    },
                    play() {
                        if (! this.enabled) return;
                        this.unlock();
                        const c = this.ctx;
                        if (! c || c.state !== 'running') return;

                        [880, 1175].forEach((freq, i) => {
                            const osc = c.createOscillator();
                            const gain = c.createGain();
                            const t = c.currentTime + i * 0.25;

                            osc.type = 'sine';
                            osc.frequency.value = freq;
                            osc.connect(gain);
                            gain.connect(c.destination);

                            gain.gain.setValueAtTime(0.0001, t);
                            gain.gain.exponentialRampToValueAtTime(0.4, t + 0.02);
                            gain.gain.exponentialRampToValueAtTime(0.0001, t + 0.22);

                            osc.start(t);
                            osc.stop(t + 0.25);
                        });
                    },
                }"
                x-on:new-order.window="play()"
                style="display: flex; justify-content: flex-end; margin-bottom: 1rem;"
            >
                <x-filament::button color="gray" size="sm" x-on:click="toggle()">
                    <span x-text="enabled ? 'Suara aktif (klik untuk mematikan)' : 'Aktifkan suara'"></span>
                </x-filament::button>
            </div>

            {{-- Kolom pesanan --}}
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 1.5rem; align-items: start;">
                @foreach ($columns as $column)
                    <div wire:key="column-{{ $loop->index }}">
                        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.75rem;">
                            <h2 style="font-size: 1.125rem; font-weight: 700;">{{ $column['label'] }}</h2>
                            <x-filament::badge :color="$column['color']">{{ $column['cards']->count() }}</x-filament::badge>
                        </div>

                        <div style="display: flex; flex-direction: column; gap: 0.75rem;">
                            @forelse ($column['cards'] as $card)
                                @php($order = $card['order'])
                                <x-filament::section wire:key="card-{{ $card['key'] }}">
                                    <div style="display: flex; align-items: flex-start; justify-content: space-between; gap: 0.5rem;">
                                        <div>
                                            <div style="font-size: 1.5rem; font-weight: 800; line-height: 1.2;">
                                                Meja {{ $order->diningTable?->number ?? '-' }}
                                            </div>
                                            <div style="font-size: 0.75rem; opacity: 0.7;">
                                                {{ $order->code }}@if ($order->customer_name) · {{ $order->customer_name }}@endif
                                            </div>
                                        </div>
                                        <div
                                            style="font-size: 1.25rem; font-weight: 700; font-variant-numeric: tabular-nums;"
                                            :style="'color:' + color({{ $order->created_at->timestamp }})"
                                            x-text="fmt({{ $order->created_at->timestamp }})"
                                        ></div>
                                    </div>

                                    <div style="margin-top: 0.5rem;">
                                        <x-filament::badge color="gray">{{ $card['group'] }}</x-filament::badge>
                                    </div>

                                    <ul style="margin: 0.75rem 0; padding: 0; list-style: none; display: flex; flex-direction: column; gap: 0.5rem;">
                                        @foreach ($card['items'] as $item)
                                            <li wire:key="item-{{ $item->id }}" style="display: flex; align-items: flex-start; justify-content: space-between; gap: 0.5rem;">
                                                <div>
                                                    <span style="font-weight: 700;">{{ $item->quantity }}×</span>
                                                    {{ $item->name }}
                                                    @if ($item->note)
                                                        <div style="font-size: 0.85rem; font-weight: 600; color: #d97706;">
                                                            Catatan: {{ $item->note }}
                                                        </div>
                                                    @endif
                                                </div>

                                                @if ($card['items']->count() > 1)
                                                    <x-filament::button
                                                        wire:click="advanceItems([{{ $item->id }}])"
                                                        color="gray"
                                                        size="xs"
                                                        outlined
                                                    >
                                                        {{ $column['short'] }}
                                                    </x-filament::button>
                                                @endif
                                            </li>
                                        @endforeach
                                    </ul>

                                    <x-filament::button
                                        wire:click="advanceItems([{{ implode(',', $card['ids']) }}])"
                                        :color="$column['color']"
                                        size="lg"
                                        style="width: 100%;"
                                    >
                                        {{ $column['action'] }}@if ($card['items']->count() > 1) (semua)@endif
                                    </x-filament::button>
                                </x-filament::section>
                            @empty
                                <p style="padding: 1.5rem 0; text-align: center; opacity: 0.5;">Tidak ada pesanan</p>
                            @endforelse
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </x-filament-panels::page>
