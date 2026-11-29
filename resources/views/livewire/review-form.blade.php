<div class="mx-auto min-h-screen w-full max-w-md pb-10">
    {{-- ============ Header ============ --}}
    <header class="relative overflow-hidden px-5 pb-20 pt-9 text-white"
            style="background: linear-gradient(135deg, #f97316 0%, #ea580c 55%, #c2410c 100%); border-radius: 0 0 2rem 2rem;">
        <div class="pointer-events-none absolute -right-10 -top-10 h-44 w-44 rounded-full bg-white/10"></div>
        <div class="pointer-events-none absolute -bottom-14 -left-10 h-36 w-36 rounded-full bg-white/10"></div>

        <div class="relative">
            <p class="text-sm font-medium text-orange-100">{{ config('app.name') }}</p>
            <h1 class="mt-0.5 text-2xl font-extrabold tracking-tight">
                {{ $done ? 'Terima kasih!' : 'Bagaimana pengalamanmu?' }}
            </h1>
            <p class="mt-1 text-sm text-orange-100">Tagihan {{ $bill->code }}</p>
        </div>
    </header>

    <div class="relative z-10 -mt-12 px-4">
        <div class="rounded-3xl bg-white p-6 shadow-[0_8px_30px_rgba(0,0,0,0.08)] ring-1 ring-stone-100">
            @if ($done)
                {{-- ============ Sudah terkirim ============ --}}
                <div class="py-6 text-center">
                    <div class="mx-auto flex h-24 w-24 items-center justify-center rounded-full bg-emerald-100">
                        <div class="flex h-16 w-16 items-center justify-center rounded-full bg-emerald-500 text-3xl font-bold text-white shadow-lg shadow-emerald-500/40">✓</div>
                    </div>
                    <h2 class="mt-5 text-xl font-extrabold text-stone-900">Ulasanmu sudah kami terima</h2>
                    <p class="mx-auto mt-2 max-w-xs text-sm text-stone-500">
                        Masukanmu sangat membantu kami menjadi lebih baik. Sampai jumpa lagi di meja kami!
                    </p>
                    @if ($this->tableUrl)
                        <a href="{{ $this->tableUrl }}"
                        class="mt-6 flex w-full items-center justify-center rounded-2xl bg-orange-500 px-5 py-3.5 text-sm font-bold text-white shadow-[0_4px_14px_rgba(234,88,12,0.35)] transition active:scale-[0.98]">
                            Kembali ke meja
                        </a>
                        <p class="mt-2 text-xs text-stone-400">Lihat status pesanan atau tambah menu lagi.</p>
                    @endif
                </div>
            @else
                {{-- ============ Bintang ============ --}}
                <div x-data="{
                        hover: 0,
                        labels: ['', 'Kurang puas', 'Biasa saja', 'Cukup baik', 'Puas', 'Luar biasa!'],
                    }" class="text-center">
                    <p class="text-sm font-semibold text-stone-700">Beri nilai untuk makananmu</p>

                    <div class="mt-3 flex justify-center gap-1.5" @mouseleave="hover = 0">
                        @foreach (range(1, 5) as $star)
                            <button type="button"
                                    @mouseenter="hover = {{ $star }}"
                                    @click="$wire.rating = {{ $star }}"
                                    aria-label="{{ $star }} bintang"
                                    class="text-5xl leading-none transition duration-150 active:scale-90"
                                    :class="(hover || $wire.rating) >= {{ $star }}
                                        ? 'scale-110 text-amber-400 drop-shadow-[0_2px_6px_rgba(251,191,36,0.55)]'
                                        : 'text-stone-200'">★</button>
                        @endforeach
                    </div>

                    <p class="mt-3 h-6"
                        x-text="labels[hover || $wire.rating] || 'Ketuk bintang untuk menilai'"
                        :class="(hover || $wire.rating) ? 'text-base font-bold text-orange-600' : 'text-sm font-medium text-stone-400'"></p>

                    @error('rating')
                        <p class="mt-1 text-sm font-semibold text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="my-5 border-t border-stone-100"></div>

                {{-- ============ Chip cepat ============ --}}
                <div>
                    <p class="text-sm font-semibold text-stone-700">Apa yang paling kamu suka?</p>
                    <div class="mt-2.5 flex flex-wrap gap-2">
                        @foreach ($tags as $tag)
                            <button type="button" wire:click="toggleTag('{{ $tag }}')"
                                    class="rounded-full px-3.5 py-1.5 text-sm font-semibold transition active:scale-95 {{ in_array($tag, $selected, true) ? 'bg-orange-600 text-white shadow-md shadow-orange-600/25' : 'bg-stone-50 text-stone-600 ring-1 ring-stone-200' }}">
                                {{ $tag }}
                            </button>
                        @endforeach
                    </div>
                </div>

                {{-- ============ Komentar ============ --}}
                <div class="mt-5">
                    <div class="flex items-baseline justify-between">
                        <label class="text-sm font-semibold text-stone-700">Ceritakan lebih lanjut <span class="font-normal text-stone-400">(opsional)</span></label>
                        <span class="text-xs text-stone-400">{{ mb_strlen($comment) }}/500</span>
                    </div>
                    <textarea wire:model.live.debounce.400ms="comment" rows="4" maxlength="500"
                              class="mt-1.5 w-full rounded-2xl border-0 bg-stone-50 px-4 py-3 text-sm outline-none ring-1 ring-stone-200 placeholder:text-stone-400 focus:ring-2 focus:ring-orange-500"></textarea>
                    @error('comment') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>

                {{-- ============ Nama ============ --}}
                <div class="mt-4">
                    <label class="text-sm font-semibold text-stone-700">Nama <span class="font-normal text-stone-400">(opsional)</span></label>
                    <input type="text" wire:model="name" maxlength="60"
                           class="mt-1.5 w-full rounded-2xl border-0 bg-stone-50 px-4 py-3 text-sm outline-none ring-1 ring-stone-200 placeholder:text-stone-400 focus:ring-2 focus:ring-orange-500">
                    @error('name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>

                <button type="button" wire:click="submit" wire:loading.attr="disabled" wire:target="submit"
                        class="mt-6 w-full rounded-2xl bg-orange-600 py-3.5 font-bold text-white shadow-lg shadow-orange-600/30 active:scale-[0.99] disabled:opacity-60">
                    <span wire:loading.remove wire:target="submit">Kirim ulasan</span>
                    <span wire:loading wire:target="submit">Mengirim…</span>
                </button>
                <p class="mt-3 text-center text-xs text-stone-400">Ulasanmu membantu kami meningkatkan layanan.</p>
            @endif
        </div>
    </div>
</div>
