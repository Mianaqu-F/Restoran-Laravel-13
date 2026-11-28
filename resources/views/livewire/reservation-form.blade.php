<div class="mx-auto min-h-screen max-w-md pb-16">
    <header class="relative overflow-hidden px-6 pb-16 pt-10 text-white"
            style="background: linear-gradient(135deg, #f97316 0%, #ea580c 55%, #c2410c 100%); border-radius: 0 0 2rem 2rem;">
        <div class="pointer-events-none absolute -right-10 -top-10 h-44 w-44 rounded-full bg-white/10"></div>
        <div class="pointer-events-none absolute -bottom-14 -left-10 h-36 w-36 rounded-full bg-white/10"></div>
        <div class="relative">
            <p class="text-sm font-medium text-orange-100">{{ config('app.name') }}</p>
            <h1 class="mt-1 text-3xl font-extrabold tracking-tight">Reservasi meja</h1>
            <p class="mt-3 inline-flex items-center gap-1.5 rounded-full bg-white/20 px-3.5 py-1.5 text-xs font-semibold backdrop-blur">
                Pesan minimal 1 jam sebelum datang
            </p>
        </div>
    </header>

    @if ($done)
        {{-- ============ Berhasil ============ --}}
        <div class="relative z-10 -mt-8 px-4">
            <div class="rounded-3xl bg-white p-6 text-center shadow-[0_8px_30px_rgba(0,0,0,0.08)] ring-1 ring-stone-100">
                <div class="mx-auto flex h-20 w-20 items-center justify-center rounded-full bg-emerald-100">
                    <div class="flex h-14 w-14 items-center justify-center rounded-full bg-emerald-500 text-2xl font-bold text-white shadow-lg shadow-emerald-500/40">✓</div>
                </div>
                <h2 class="mt-5 text-2xl font-extrabold tracking-tight">Reservasi berhasil!</h2>
                <p class="mt-1 text-sm text-stone-500">Sampai jumpa, {{ $done['name'] }} </p>

                <div class="mx-auto mt-6 rounded-2xl border border-dashed border-stone-300 bg-stone-50 px-6 py-4">
                    <p class="text-[11px] font-semibold uppercase tracking-widest text-stone-400">Kode reservasi</p>
                    <p class="mt-1 font-mono text-xl font-bold tracking-wider">{{ $done['code'] }}</p>
                </div>

                <dl class="mt-6 divide-y divide-stone-100 text-left text-sm">
                    <div class="flex justify-between py-3.5"><dt class="text-stone-500">Tanggal</dt><dd class="font-semibold">{{ $done['date'] }}</dd></div>
                    <div class="flex justify-between py-3.5"><dt class="text-stone-500">Jam</dt><dd class="font-semibold">{{ $done['time'] }}</dd></div>
                    <div class="flex justify-between py-3.5"><dt class="text-stone-500">Area</dt><dd class="font-semibold">{{ $done['area'] }}</dd></div>
                    <div class="flex justify-between py-3.5"><dt class="text-stone-500">Meja</dt><dd class="font-semibold">{{ $done['table'] }}</dd></div>
                    <div class="flex justify-between py-3.5"><dt class="text-stone-500">Jumlah tamu</dt><dd class="font-semibold">{{ $done['size'] }}</dd></div>
                </dl>

                <p class="mt-5 rounded-2xl bg-amber-50 px-4 py-3.5 text-left text-sm leading-relaxed text-amber-800">
                    Mohon datang tepat waktu. Reservasi dibatalkan otomatis kalau terlambat lebih dari
                    <b>{{ \App\Models\Reservation::LATE_GRACE_MINUTES }} menit</b>. Tunjukkan kode di atas ke pelayan.
                </p>

                <button type="button" wire:click="startOver"
                        class="mt-6 w-full rounded-2xl bg-orange-600 py-4 font-bold text-white shadow-lg shadow-orange-600/30 active:scale-[0.99]">
                    Buat reservasi lain
                </button>
            </div>
        </div>
    @else
        <form wire:submit="submit" class="relative z-10 -mt-8 space-y-5 px-4">

            {{-- ============ 1. Data diri ============ --}}
            <section class="rounded-3xl bg-white p-6 shadow-[0_8px_30px_rgba(0,0,0,0.06)] ring-1 ring-stone-100">
                <h2 class="flex items-center gap-2.5 text-base font-extrabold">
                    <span class="flex h-7 w-7 items-center justify-center rounded-full bg-orange-600 text-xs text-white">1</span>
                    Data pemesan
                </h2>

                <div class="mt-6 space-y-5">
                    <div>
                        <label class="text-sm font-semibold">Nama</label>
                        <input type="text" wire:model="name" maxlength="100" autocomplete="name" placeholder="Nama lengkap"
                               class="mt-2 h-12 w-full rounded-xl border-0 bg-stone-50 px-4 text-sm outline-none ring-1 ring-stone-200 placeholder:text-stone-400 focus:bg-white focus:ring-2 focus:ring-orange-500">
                        @error('name') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="text-sm font-semibold">Nomor WhatsApp</label>
                        <input type="tel" wire:model="phone" maxlength="20" inputmode="tel" autocomplete="tel" placeholder="08xxxxxxxxxx"
                               class="mt-2 h-12 w-full rounded-xl border-0 bg-stone-50 px-4 text-sm outline-none ring-1 ring-stone-200 placeholder:text-stone-400 focus:bg-white focus:ring-2 focus:ring-orange-500">
                        @error('phone') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="text-sm font-semibold">Jumlah tamu</label>
                        <div class="mt-2 flex h-12 items-center justify-between rounded-xl bg-stone-50 pl-4 pr-1.5 ring-1 ring-stone-200">
                            <span class="text-sm text-stone-500">Maksimal {{ $maxParty }} orang</span>
                            <div class="flex items-center gap-1 rounded-full bg-white p-1 shadow-sm ring-1 ring-stone-200">
                                <button type="button" wire:click="decParty"
                                        class="flex h-8 w-8 items-center justify-center rounded-full bg-stone-100 font-bold text-stone-700 active:scale-90">−</button>
                                <span class="w-8 text-center text-sm font-bold">{{ $partySize }}</span>
                                <button type="button" wire:click="incParty"
                                        class="flex h-8 w-8 items-center justify-center rounded-full bg-orange-600 font-bold text-white active:scale-90">+</button>
                            </div>
                        </div>
                        @error('partySize') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>
            </section>

            {{-- ============ 2. Tanggal ============ --}}
            <section
                class="rounded-3xl bg-white p-6 shadow-[0_8px_30px_rgba(0,0,0,0.06)] ring-1 ring-stone-100"
                x-data="{
                    left: false,
                    right: true,
                    update() {
                        const el = this.$refs.days;
                        this.left = el.scrollLeft > 4;
                        this.right = el.scrollLeft + el.clientWidth < el.scrollWidth - 4;
                    },
                    scrollBy(dir) {
                        this.$refs.days.scrollBy({ left: dir * 180, behavior: 'smooth' });
                    },
                }"
                x-init="$nextTick(() => update())"
            >
                <div class="flex items-center justify-between">
                    <h2 class="flex items-center gap-2.5 text-base font-extrabold">
                        <span class="flex h-7 w-7 items-center justify-center rounded-full bg-orange-600 text-xs text-white">2</span>
                        Pilih tanggal
                    </h2>

                    <div class="flex gap-2">
                        <button type="button" @click="scrollBy(-1)" :disabled="! left" aria-label="Geser ke kiri"
                                :class="left ? 'text-stone-700' : 'opacity-40'"
                                class="flex h-8 w-8 items-center justify-center rounded-full bg-white shadow-sm ring-1 ring-stone-200 transition active:scale-90">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                            </svg>
                        </button>
                        <button type="button" @click="scrollBy(1)" :disabled="! right" aria-label="Geser ke kanan"
                                :class="right ? 'text-stone-700' : 'opacity-40'"
                                class="flex h-8 w-8 items-center justify-center rounded-full bg-white shadow-sm ring-1 ring-stone-200 transition active:scale-90">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                            </svg>
                        </button>
                    </div>
                </div>

                <div x-ref="days" @scroll.passive="update()"
                    class="-mx-6 mt-4 flex gap-2.5 overflow-x-auto px-6 py-2 [&::-webkit-scrollbar]:hidden">
                    @foreach ($days as $d)
                        <button type="button" wire:click="$set('date', '{{ $d['date'] }}')"
                                class="flex w-17 shrink-0 flex-col items-center gap-0.5 rounded-2xl px-2 py-3 transition active:scale-95
                                    {{ $date === $d['date'] ? 'bg-orange-600 text-white shadow-md shadow-orange-600/30' : 'bg-stone-50 text-stone-700 ring-1 ring-stone-200' }}">
                            <span class="text-[11px] font-semibold {{ $date === $d['date'] ? 'text-orange-100' : 'text-stone-400' }}">{{ $d['weekday'] }}</span>
                            <span class="text-xl font-extrabold leading-tight">{{ $d['day'] }}</span>
                            <span class="text-[11px] font-semibold {{ $date === $d['date'] ? 'text-orange-100' : 'text-stone-400' }}">{{ $d['month'] }}</span>
                        </button>
                    @endforeach
                </div>
                @error('date') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
            </section>

                        {{-- ============ 3. Area ============ --}}
            <section class="rounded-3xl bg-white p-6 shadow-[0_8px_30px_rgba(0,0,0,0.06)] ring-1 ring-stone-100">
                <h2 class="flex items-center gap-2.5 text-base font-extrabold">
                    <span class="flex h-7 w-7 items-center justify-center rounded-full bg-orange-600 text-xs text-white">3</span>
                    Pilih area
                </h2>

                @php
                    $hints = ['indoor' => 'Di dalam ruangan', 'outdoor' => 'Udara terbuka', 'vip' => 'Ruang privat'];
                @endphp

                <div class="mt-6 grid grid-cols-3 gap-2.5">
                    @foreach ($areas as $a)
                        <button type="button" wire:click="$set('area', '{{ $a['value'] }}')"
                                class="flex flex-col items-center gap-1 rounded-2xl px-2 py-4 text-center transition active:scale-95
                                    {{ $area === $a['value'] ? 'bg-orange-600 text-white shadow-md shadow-orange-600/30' : 'bg-stone-50 text-stone-700 ring-1 ring-stone-200' }}">
                            <span class="text-base font-extrabold">{{ $a['label'] }}</span>
                            <span class="text-[11px] leading-tight {{ $area === $a['value'] ? 'text-orange-100' : 'text-stone-400' }}">{{ $hints[$a['value']] ?? '' }}</span>

                            @if ($a['status'] === 'free')
                                <span class="mt-1 rounded-full px-2 py-0.5 text-[10px] font-bold {{ $area === $a['value'] ? 'bg-white/25 text-white' : 'bg-emerald-100 text-emerald-700' }}">Tersedia</span>
                            @elseif ($a['status'] === 'full')
                                <span class="mt-1 rounded-full px-2 py-0.5 text-[10px] font-bold {{ $area === $a['value'] ? 'bg-white/25 text-white' : 'bg-red-100 text-red-700' }}">Penuh</span>
                            @elseif ($a['status'] === 'small')
                                <span class="mt-1 rounded-full px-2 py-0.5 text-[10px] font-bold {{ $area === $a['value'] ? 'bg-white/25 text-white' : 'bg-amber-100 text-amber-700' }}">Tidak muat</span>
                            @endif
                        </button>
                    @endforeach
                </div>

                @if ($areaMessage)
                    <p class="mt-4 rounded-xl bg-red-50 px-3.5 py-2.5 text-sm text-red-700">{{ $areaMessage }}</p>
                @endif
                @error('area') <p class="mt-3 text-sm text-red-600">{{ $message }}</p> @enderror
            </section>

            {{-- ============ 3. Jam ============ --}}
            <section class="rounded-3xl bg-white p-6 shadow-[0_8px_30px_rgba(0,0,0,0.06)] ring-1 ring-stone-100">
                <h2 class="flex items-center gap-2.5 text-base font-extrabold">
                    <span class="flex h-7 w-7 items-center justify-center rounded-full bg-orange-600 text-xs text-white">3</span>
                    Jam kedatangan
                </h2>

                <div class="mt-6">
                    <label class="text-sm font-semibold">Ketik jam</label>
                    <p class="text-xs text-stone-400">antara 08:00 dan 22:00</p>

                    <input type="time" wire:model.live.debounce.400ms="time" step="300" min="08:00" max="22:00"
                           class="mt-2 h-12 w-full rounded-xl border-0 bg-stone-50 px-4 text-center text-base font-bold tracking-widest outline-none ring-1 ring-stone-200 focus:bg-white focus:ring-2 focus:ring-orange-500">

                    @if ($timeChecked)
                        @if ($timeMessage)
                            <p class="mt-3 flex items-start gap-2 rounded-xl bg-red-50 px-3.5 py-2.5 text-sm text-red-700">
                                <span>{{ $timeMessage }}</span>
                            </p>
                            @elseif ($selectedFree)
                                <p class="mt-3 flex items-center gap-2 rounded-xl bg-emerald-50 px-3.5 py-2.5 text-sm font-semibold text-emerald-700">
                                    <span>Meja tersedia di jam {{ $time }}</span>
                                </p>
                            @endif
                        @else
                        <p class="mt-3 text-xs text-stone-400">
                            Paling cepat {{ $date === now()->toDateString() ? 'hari ini: ' . $earliestTime->format('H:i') : ': 08:00' }}
                        </p>
                    @endif

                    @error('time') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>

                <div class="mt-6 border-t border-stone-100 pt-6">
                    <p class="text-sm font-semibold">Atau pilih cepat</p>

                    @if (count($quickSlots) === 0)
                        <p class="mt-3 rounded-xl bg-stone-100 px-4 py-3 text-sm text-stone-500">
                            Tidak ada jam tersedia pada tanggal ini. Coba tanggal atau jumlah tamu lain.
                        </p>
                    @else
                        <div class="mt-3 grid grid-cols-4 gap-2.5">
                            @foreach ($quickSlots as $slot)
                                <button type="button" wire:click="$set('time', '{{ $slot }}')"
                                        class="h-11 rounded-xl text-sm font-semibold transition active:scale-95
                                               {{ $time === $slot ? 'bg-orange-600 text-white shadow-md shadow-orange-600/25' : 'bg-stone-50 text-stone-700 ring-1 ring-stone-200' }}">
                                    {{ $slot }}
                                </button>
                            @endforeach
                        </div>
                    @endif
                </div>
            </section>

            {{-- ============ 4. Catatan ============ --}}
            <section class="rounded-3xl bg-white p-6 shadow-[0_8px_30px_rgba(0,0,0,0.06)] ring-1 ring-stone-100">
                <h2 class="flex items-center gap-2.5 text-base font-extrabold">
                    <span class="flex h-7 w-7 items-center justify-center rounded-full bg-orange-600 text-xs text-white">4</span>
                    Catatan <span class="text-sm font-normal text-stone-400">(opsional)</span>
                </h2>
                <input type="text" wire:model="notes" maxlength="255"
                       class="mt-6 h-12 w-full rounded-xl border-0 bg-stone-50 px-4 text-sm outline-none ring-1 ring-stone-200 placeholder:text-stone-400 focus:bg-white focus:ring-2 focus:ring-orange-500">
            </section>

            <button type="submit" wire:loading.attr="disabled" wire:target="submit"
                    class="h-14 w-full rounded-2xl bg-orange-600 text-base font-bold text-white shadow-lg shadow-orange-600/30 active:scale-[0.99] disabled:opacity-60">
                <span wire:loading.remove wire:target="submit">Reservasi sekarang</span>
                <span wire:loading wire:target="submit">Memproses…</span>
            </button>
        </form>
    @endif
</div>
