@php
    /** @var \Illuminate\Support\Collection<int, array{item: \App\Models\MenuItem, qty: int, subtotal: int}> $lines */
    $rupiah = fn ($n) => 'Rp ' . number_format((int) $n, 0, ',', '.');

    $featured = $categories
        ->flatMap(fn ($c) => $c->menuItems)
        ->filter(fn ($i) => $i->is_best_seller && ! $i->isSoldOut())
        ->take(8);
@endphp
<div
    wire:poll.2s.visible
    x-data="{
        open: false,
        q: '',
        active: null,
        norm() { return this.q.toLowerCase().trim() },
        matches(el) { return this.norm() === '' || el.dataset.name.includes(this.norm()) },
        sectionVisible(el) { return [...el.querySelectorAll('[data-menu-item]')].some(a => this.matches(a)) },
        hasResults() { return [...document.querySelectorAll('[data-menu-item]')].some(a => this.matches(a)) },
        goTo(id) { document.getElementById('kategori-' + id)?.scrollIntoView({ behavior: 'smooth', block: 'start' }) },
    }"
    x-init="
        active = document.querySelector('[data-cat]')?.dataset.cat;
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(e => { if (e.isIntersecting) { active = e.target.dataset.cat } })
        }, { rootMargin: '-160px 0px -65% 0px' });
        document.querySelectorAll('[data-cat]').forEach(s => observer.observe(s));
        $watch('active', id => document.getElementById('chip-' + id)?.scrollIntoView({ inline: 'center', block: 'nearest', behavior: 'smooth' }));
    "
    x-effect="document.body.classList.toggle('overflow-hidden', open)"
    x-on:order-placed.window="open = false"
    >

    <div x-data="{ show: false, msg: '' }"
        x-on:stock-limit.window="msg = $event.detail.message; show = true; clearTimeout(window.stockToast); window.stockToast = setTimeout(() => show = false, 3000)"
        x-show="show" x-cloak x-transition
        class="fixed inset-x-0 bottom-28 z-50 mx-auto w-fit max-w-[90%] rounded-full bg-stone-900 px-4 py-2.5 text-center text-sm font-semibold text-white shadow-xl"
        x-text="msg"></div>

    @if ($orderCode)
        {{-- ============ Layar pesanan berhasil ============ --}}
        <div class="mx-auto flex min-h-screen max-w-md flex-col px-5 pb-10 pt-12">
            <div class="text-center">
                <div class="mx-auto flex h-24 w-24 items-center justify-center rounded-full bg-emerald-100">
                    <div class="flex h-16 w-16 items-center justify-center rounded-full bg-emerald-500 text-3xl font-bold text-white shadow-lg shadow-emerald-500/40">✓</div>
                </div>
                <h1 class="mt-5 text-2xl font-extrabold tracking-tight">Pesanan diterima!</h1>
                <p class="mt-1 text-sm text-stone-500">Meja {{ $diningTable->number }} · dapur sedang menyiapkan pesananmu</p>

                <div class="mx-auto mt-5 inline-block rounded-2xl border border-dashed border-stone-300 bg-white px-6 py-3">
                    <p class="text-[11px] font-semibold uppercase tracking-widest text-stone-400">Kode pesanan</p>
                    <p class="mt-0.5 font-mono text-xl font-bold tracking-wider">{{ $orderCode }}</p>
                </div>
            </div>

            <div class="-mx-4 mt-2">
                <livewire:order-tracker :table="$diningTable->id" :open="true" />
            </div>

            <div class="-mx-4">
                <livewire:review-prompt :table="$diningTable->id" />
            </div>

            <p class="mt-5 rounded-2xl bg-amber-50 px-4 py-3 text-center text-sm text-amber-800">
                Silakan tunggu di meja, pelayan akan mengantar pesananmu. Pembayaran dilakukan di kasir.
            </p>

            <button type="button" wire:click="$set('orderCode', null)" @click="open = false"
                    class="mt-auto w-full rounded-2xl bg-orange-600 py-3.5 font-bold text-white shadow-lg shadow-orange-600/30 active:scale-[0.99]">
                Kembali ke menu
            </button>
        </div>
    @else
        <div class="mx-auto min-h-screen max-w-md pb-32">
            {{-- ============ Hero ============ --}}
            <header class="relative overflow-hidden px-5 pb-10 pt-9 text-white"
                    style="background: linear-gradient(135deg, #f97316 0%, #ea580c 55%, #c2410c 100%); border-radius: 0 0 2rem 2rem;">
                <div class="pointer-events-none absolute -right-10 -top-10 h-44 w-44 rounded-full bg-white/10"></div>
                <div class="pointer-events-none absolute -bottom-14 -left-10 h-36 w-36 rounded-full bg-white/10"></div>

                <div class="relative">
                    <p class="text-sm font-medium text-orange-100">Selamat datang di</p>
                    <h1 class="mt-0.5 text-3xl font-extrabold tracking-tight">{{ config('app.name') }}</h1>

                    <div class="mt-4 inline-flex items-center gap-2 rounded-full bg-white/20 px-3.5 py-1.5 text-sm font-semibold backdrop-blur">
                        <span>Meja {{ $diningTable->number }} · {{ $diningTable->location->getLabel() }}</span>
                    </div>
                <a href="{{ route('reservation.create') }}"
                    class="ml-1.5 mt-4 inline-flex items-center gap-2 rounded-full bg-white px-3.5 py-1.5 text-sm font-semibold text-orange-700 shadow-sm active:scale-95">
                        <span>Reservasi meja</span>
                    </a>
                </div>
            </header>

    @if ($blockedMessage)
        <div class="mx-4 mt-4 flex items-start gap-3 rounded-2xl bg-amber-50 px-4 py-3 text-sm text-amber-800 ring-1 ring-amber-200">
            <span class="text-lg">📅</span>
            <div>
                <p class="font-bold">Meja sedang dipesan</p>
                <p class="mt-0.5">{{ $blockedMessage }} Kamu tetap bisa melihat menu.</p>
            </div>
        </div>
    @endif

            {{-- ============ Status pesanan ============ --}}
            <livewire:order-tracker :table="$diningTable->id" />

            <livewire:review-prompt :table="$diningTable->id" />

            {{-- ============ Cari + kategori ============ --}}
            <div class="sticky top-0 z-20 mt-2 bg-stone-50/95 pb-3 pt-3 backdrop-blur">
                <div class="px-4">
                    <div class="relative">
                        <svg class="pointer-events-none absolute left-3.5 top-1/2 h-5 w-5 -translate-y-1/2 text-stone-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-4.35-4.35M17 10a7 7 0 1 1-14 0 7 7 0 0 1 14 0Z" />
                        </svg>
                        <input type="search" x-model="q" placeholder="Cari menu favoritmu…"
                               class="w-full rounded-2xl border-0 bg-white py-3 pl-11 pr-4 text-sm shadow-sm outline-none ring-1 ring-stone-200 placeholder:text-stone-400 focus:ring-2 focus:ring-orange-500">
                    </div>
                </div>

                <nav x-show="q === ''" class="mt-3 flex gap-2 overflow-x-auto px-4 pb-1 scrollbar-none [&::-webkit-scrollbar]:hidden">
                    @foreach ($categories as $category)
                        <button type="button" id="chip-{{ $category->id }}" @click="goTo({{ $category->id }})"
                                :class="active == {{ $category->id }} ? 'bg-orange-600 text-white shadow-md shadow-orange-600/25' : 'bg-white text-stone-600 ring-1 ring-stone-200'"
                                class="shrink-0 rounded-full px-4 py-2 text-sm font-semibold transition">
                            {{ $category->name }}
                        </button>
                    @endforeach
                </nav>
            </div>

            {{-- ============ Favorit pelanggan ============ --}}
            @if ($featured->isNotEmpty())
                <section
                    x-show="q === ''"
                    class="mt-3"
                    x-data="{
                        left: false,
                        right: true,
                        update() {
                            const el = this.$refs.fav;
                            this.left = el.scrollLeft > 4;
                            this.right = el.scrollLeft + el.clientWidth < el.scrollWidth - 4;
                        },
                        scrollBy(dir) {
                            this.$refs.fav.scrollBy({ left: dir * 160, behavior: 'smooth' });
                        },
                    }"
                    x-init="$nextTick(() => update())"
                >
                    <div class="flex items-center justify-between px-4">
                        <h2 class="text-base font-extrabold">Favorit pelanggan</h2>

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

                    <div x-ref="fav" @scroll.passive="update()"
                        class="mt-3 flex gap-3 overflow-x-auto px-4 pb-2 scrollbar-none [&::-webkit-scrollbar]:hidden">
                        @foreach ($featured as $item)
                            <div class="w-36 shrink-0 overflow-hidden rounded-3xl bg-white shadow-[0_2px_12px_rgba(0,0,0,0.06)] ring-1 ring-stone-100">
                                <div class="h-28 bg-stone-100">
                                    @if ($item->image)
                                        <img src="{{ asset('storage/' . $item->image) }}" alt="{{ $item->name }}" loading="lazy" class="h-full w-full object-cover">
                                    @else
                                        <div class="flex h-full w-full items-center justify-center text-3xl">🍽</div>
                                    @endif
                                </div>
                                <div class="p-3">
                                    <p class="line-clamp-2 min-h-9 text-sm font-bold leading-tight">{{ $item->name }}</p>
                                    <div class="mt-2 flex items-center justify-between">
                                        <span class="text-sm font-extrabold text-orange-600">{{ $rupiah($item->current_price) }}</span>
                                        @unless ($blockedMessage)
                                            <button type="button" wire:click="add({{ $item->id }})"
                                                    class="flex h-8 w-8 items-center justify-center rounded-full bg-orange-600 text-lg font-bold leading-none text-white shadow-sm shadow-orange-600/30 active:scale-90">+</button>
                                        @endunless
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif

            {{-- ============ Daftar menu ============ --}}
            <main class="mt-4 space-y-8 px-4">
                @forelse ($categories as $category)
                    <section id="kategori-{{ $category->id }}" data-cat="{{ $category->id }}"
                             x-show="sectionVisible($el)" class="scroll-mt-40">
                        <div class="mb-3 flex items-baseline justify-between">
                            <h2 class="text-lg font-extrabold tracking-tight">{{ $category->name }}</h2>
                            <span class="text-xs font-medium text-stone-400">{{ $category->menuItems->count() }} menu</span>
                        </div>

                        <div class="space-y-3">
                            @foreach ($category->menuItems as $item)
                                @php
                                    $qty = $cart[$item->id]['qty'] ?? 0;
                                    $onPromo = $item->is_promo && $item->promo_price;
                                    $discount = ($onPromo && $item->price > 0)
                                        ? (int) round((1 - $item->current_price / $item->price) * 100)
                                        : 0;
                                    $atMax = $item->track_stock && $qty >= $item->stock;
                                @endphp

                                <article data-menu-item
                                         data-name="{{ \Illuminate\Support\Str::lower($item->name . ' ' . $item->description) }}"
                                         x-show="matches($el)"
                                         class="flex gap-3 rounded-3xl bg-white p-3 shadow-[0_2px_12px_rgba(0,0,0,0.05)] ring-1 ring-stone-100">
                                    {{-- Foto --}}
                                    <div class="relative h-28 w-28 shrink-0 overflow-hidden rounded-2xl bg-stone-100">
                                        @if ($item->image)
                                            <img src="{{ asset('storage/' . $item->image) }}" alt="{{ $item->name }}" loading="lazy"
                                                 class="h-full w-full object-cover {{ $item->isSoldOut() ? 'grayscale' : '' }}">
                                        @else
                                            <div class="flex h-full w-full items-center justify-center text-4xl">🍽</div>
                                        @endif

                                        @if ($discount > 0 && ! $item->isSoldOut())
                                            <span class="absolute left-1.5 top-1.5 rounded-full bg-red-600 px-2 py-0.5 text-[10px] font-bold text-white shadow">-{{ $discount }}%</span>
                                        @endif

                                        @if ($item->isSoldOut())
                                            <div class="absolute inset-0 flex items-center justify-center bg-stone-900/50">
                                                <span class="rounded-full bg-white px-3 py-1 text-xs font-bold text-stone-700">Habis</span>
                                            </div>
                                        @endif
                                    </div>

                                    {{-- Info --}}
                                    <div class="flex min-w-0 flex-1 flex-col">
                                        <div class="flex flex-wrap gap-1">
                                            @if ($item->is_best_seller)
                                                <span class="rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-bold text-amber-700">⭐ Best seller</span>
                                            @endif
                                            @if ($item->is_new)
                                                <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] font-bold text-emerald-700">Baru</span>
                                            @endif
                                            @if ($onPromo)
                                                <span class="rounded-full bg-red-100 px-2 py-0.5 text-[10px] font-bold text-red-700">Promo</span>
                                            @endif
                                            @if ($item->is_available && ! $item->isSoldOut() && $item->isLowStock())
                                                <span class="rounded-full bg-orange-100 px-2 py-0.5 text-[10px] font-bold text-orange-700">Sisa {{ $item->stock }}</span>
                                            @endif
                                        </div>

                                        <h3 class="mt-1 font-bold leading-tight">{{ $item->name }}</h3>

                                        @if ($item->description)
                                            <p class="mt-0.5 line-clamp-2 text-xs leading-snug text-stone-500">{{ $item->description }}</p>
                                        @endif

                                        <div class="mt-auto pt-2">
                                            @if ($onPromo)
                                                <span class="text-xs text-stone-400 line-through">{{ $rupiah($item->price) }}</span>
                                            @endif

                                            <div class="flex items-center justify-between gap-2">
                                                <span class="whitespace-nowrap text-base font-extrabold {{ $onPromo ? 'text-red-600' : 'text-stone-900' }}">
                                                    {{ $rupiah($item->current_price) }}
                                                </span>

                                                @if (! $item->isSoldOut() && ! $blockedMessage)
                                                    @if ($qty > 0)
                                                        <div class="flex shrink-0 items-center gap-1 rounded-full bg-orange-50 p-1">
                                                            <button type="button" wire:click="decrement({{ $item->id }})"
                                                                    class="flex h-7 w-7 items-center justify-center rounded-full bg-white font-bold text-stone-700 shadow-sm active:scale-90">−</button>
                                                            <span class="w-6 text-center text-sm font-bold">{{ $qty }}</span>
                                                            <button type="button" wire:click="add({{ $item->id }})"
                                                                    class="flex h-7 w-7 items-center justify-center rounded-full font-bold text-white shadow-sm active:scale-90 {{ $atMax ? 'bg-stone-300' : 'bg-orange-600' }}">+</button>
                                                        </div>
                                                    @else
                                                        <button type="button" wire:click="add({{ $item->id }})"
                                                                class="shrink-0 rounded-full bg-orange-600 px-4 py-2 text-sm font-bold text-white shadow-sm shadow-orange-600/30 active:scale-95">
                                                            + Tambah
                                                        </button>
                                                    @endif
                                                @elseif ($item->isSoldOut())
                                                    <span class="shrink-0 rounded-full bg-stone-100 px-4 py-2 text-sm font-bold text-stone-400">Habis</span>
                                                @endif
                                            </div>

                                            @if ($atMax && ! $item->isSoldOut())
                                                <p class="mt-1.5 flex items-center justify-end gap-1 text-[11px] font-semibold text-orange-600">
                                                    <span>Maksimal {{ $item->stock }} porsi (sisa stok)</span>
                                                </p>
                                            @endif
                                        </div>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    </section>
                @empty
                    <p class="py-16 text-center text-stone-500">Menu belum tersedia.</p>
                @endforelse

                <div x-show="q !== '' && ! hasResults()" x-cloak class="py-16 text-center">
                    <div class="text-4xl">🔍</div>
                    <p class="mt-2 font-semibold text-stone-700">Menu tidak ditemukan</p>
                    <p class="text-sm text-stone-500">Coba kata kunci lain.</p>
                </div>
            </main>
        </div>

        {{-- ============ Bilah keranjang ============ --}}
        @if ($count > 0)
            <div class="fixed inset-x-0 bottom-0 z-30 mx-auto max-w-md px-4"
                 style="padding-bottom: max(1rem, env(safe-area-inset-bottom));">
                <button type="button" @click="open = true"
                        class="flex w-full items-center gap-3 rounded-2xl bg-stone-900 px-4 py-3 text-white shadow-2xl shadow-stone-900/30 active:scale-[0.99]">
                    <span class="relative flex h-10 w-10 items-center justify-center rounded-xl bg-orange-600 text-lg">
                        🛒
                        <span class="absolute -right-1.5 -top-1.5 flex h-5 min-w-5 items-center justify-center rounded-full bg-white px-1 text-[11px] font-bold text-orange-700">{{ $count }}</span>
                    </span>
                    <span class="flex-1 text-left">
                        <span class="block text-[11px] text-stone-400">Total pesanan</span>
                        <span class="block font-extrabold">{{ $rupiah($total) }}</span>
                    </span>
                    <span class="rounded-xl bg-orange-600 px-4 py-2.5 text-sm font-bold">Lihat pesanan</span>
                </button>
            </div>
        @endif

        {{-- ============ Lembar rincian pesanan ============ --}}
        <div x-show="open" x-cloak class="fixed inset-0 z-40" @keydown.escape.window="open = false">
            <div x-show="open" x-transition.opacity class="absolute inset-0 bg-stone-900/50" @click="open = false"></div>

            <div x-show="open"
                 x-transition:enter="transition duration-300 ease-out"
                 x-transition:enter-start="translate-y-full"
                 x-transition:enter-end="translate-y-0"
                 x-transition:leave="transition duration-200 ease-in"
                 x-transition:leave-start="translate-y-0"
                 x-transition:leave-end="translate-y-full"
                 class="absolute inset-x-0 bottom-0 mx-auto flex max-h-[90vh] max-w-md flex-col rounded-t-4xl bg-white">

                <div class="shrink-0 px-5 pt-3">
                    <div class="mx-auto h-1.5 w-10 rounded-full bg-stone-200"></div>
                    <div class="mt-3 flex items-center justify-between">
                        <div>
                            <h2 class="text-lg font-extrabold">Pesananmu</h2>
                            <p class="text-xs text-stone-500">Meja {{ $diningTable->number }}</p>
                        </div>
                        <button type="button" @click="open = false"
                                class="flex h-9 w-9 items-center justify-center rounded-full bg-stone-100 text-xl leading-none text-stone-500">×</button>
                    </div>
                </div>

                @if ($lines->isEmpty())
                    <p class="px-5 py-12 text-center text-stone-500">Keranjang masih kosong.</p>
                @else
                    <div class="flex-1 overflow-y-auto px-5">
                        <div class="divide-y divide-stone-100">
                            @foreach ($lines as $line)
                                @php($item = $line['item'])
                                <div class="py-4">
                                    <div class="flex gap-3">
                                        <div class="h-14 w-14 shrink-0 overflow-hidden rounded-xl bg-stone-100">
                                            @if ($item->image)
                                                <img src="{{ asset('storage/' . $item->image) }}" alt="" class="h-full w-full object-cover">
                                            @else
                                                <div class="flex h-full w-full items-center justify-center text-xl">🍽</div>
                                            @endif
                                        </div>

                                        <div class="min-w-0 flex-1">
                                            <div class="flex items-start justify-between gap-2">
                                                <div class="min-w-0">
                                                    <p class="font-bold leading-tight">{{ $item->name }}</p>
                                                    <p class="text-xs text-stone-500">{{ $rupiah($item->current_price) }}</p>
                                                </div>
                                                <span class="shrink-0 text-sm font-extrabold">{{ $rupiah($line['subtotal']) }}</span>
                                            </div>

                                            <div class="mt-2 flex items-center justify-between">
                                                <button type="button" wire:click="remove({{ $item->id }})"
                                                        class="text-xs font-semibold text-red-600">Hapus</button>
                                                <div class="flex items-center gap-1 rounded-full bg-stone-100 p-1">
                                                    <button type="button" wire:click="decrement({{ $item->id }})"
                                                            class="flex h-7 w-7 items-center justify-center rounded-full bg-white font-bold text-stone-700 shadow-sm active:scale-90">−</button>
                                                    <span class="w-6 text-center text-sm font-bold">{{ $line['qty'] }}</span>
                                                    <button type="button" wire:click="add({{ $item->id }})"
                                                            class="flex h-7 w-7 items-center justify-center rounded-full bg-orange-600 font-bold text-white shadow-sm active:scale-90">+</button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <input type="text" maxlength="120"
                                           wire:model.blur="cart.{{ $item->id }}.note"
                                           placeholder="Catatan (opsional)"
                                           class="mt-3 w-full rounded-xl border-0 bg-stone-50 px-3 py-2 text-sm outline-none ring-1 ring-stone-200 placeholder:text-stone-400 focus:ring-2 focus:ring-orange-500">
                                </div>
                            @endforeach
                        </div>

                        <div class="pb-4 pt-2">
                            <label class="text-sm font-semibold">Nama pemesan <span class="font-normal text-stone-400">(opsional)</span></label>
                            <input type="text" maxlength="60" wire:model="customerName"
                                   class="mt-1.5 w-full rounded-xl border-0 bg-stone-50 px-3 py-2.5 text-sm outline-none ring-1 ring-stone-200 placeholder:text-stone-400 focus:ring-2 focus:ring-orange-500">
                        </div>
                        <div class="pb-4">
                        <label class="text-sm font-semibold">Kode promo <span class="font-normal text-stone-400">(opsional)</span></label>

                        @if ($promo)
                            <div class="mt-1.5 flex items-center justify-between gap-3 rounded-xl px-3.5 py-2.5 ring-1 {{ $promoProblem ? 'bg-red-50 ring-red-200' : 'bg-emerald-50 ring-emerald-200' }}">
                                <div class="min-w-0">
                                    <p class="font-mono text-sm font-bold {{ $promoProblem ? 'text-red-700' : 'text-emerald-700' }}">🏷️ {{ $promo->code }}</p>
                                    <p class="text-xs {{ $promoProblem ? 'text-red-600' : 'text-emerald-600' }}">
                                        {{ $promoProblem ?? 'Hemat ' . $rupiah($promoDiscount) . ($promo->type === \App\Enums\PromoType::Percent ? ' (' . $promo->value . '%)' : '') }}
                                    </p>
                                </div>
                                <button type="button" wire:click="removePromo" class="shrink-0 text-xs font-semibold text-red-600">Hapus</button>
                            </div>
                        @else
                            <div class="mt-1.5 flex gap-2">
                                <input type="text" wire:model="promoInput" wire:keydown.enter="applyPromo"
                                    maxlength="30" autocomplete="off"
                                    x-on:input="const v = $el.value.toUpperCase().replace(/[^A-Z0-9_-]/g, ''); if (v !== $el.value) { $el.value = v; $el.dispatchEvent(new Event('input')) }"
                                    class="h-11 min-w-0 flex-1 rounded-xl border-0 bg-stone-50 px-3 text-sm font-semibold uppercase outline-none ring-1 ring-stone-200 placeholder:font-normal placeholder:normal-case placeholder:text-stone-400 focus:ring-2 focus:ring-orange-500">
                                <button type="button" wire:click="applyPromo" wire:loading.attr="disabled" wire:target="applyPromo"
                                        class="h-11 shrink-0 rounded-xl bg-stone-900 px-4 text-sm font-bold text-white active:scale-95 disabled:opacity-60">
                                    Pakai
                                </button>
                            </div>
                            @error('promo') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
                        @endif
                    </div>

                    <div class="shrink-0 border-t border-stone-100 px-5 pt-4"
                         style="padding-bottom: max(1rem, env(safe-area-inset-bottom));">
                        @error('cart')
                            <p class="mb-3 rounded-xl bg-red-50 px-3 py-2 text-sm text-red-700">{{ $message }}</p>
                        @enderror
                        @error('customerName')
                            <p class="mb-3 text-sm text-red-700">{{ $message }}</p>
                        @enderror

                        @if ($promoDiscount > 0)
                            <div class="mb-1 flex items-center justify-between text-sm text-stone-500">
                                <span>Subtotal</span><span>{{ $rupiah($subtotal) }}</span>
                            </div>
                            <div class="mb-2 flex items-center justify-between text-sm font-semibold text-emerald-600">
                                <span>Diskon ({{ $promo->code }})</span><span>− {{ $rupiah($promoDiscount) }}</span>
                            </div>
                        @endif

                        <div class="mb-3 flex items-center justify-between">
                            <span class="font-medium text-stone-600">Total</span>
                            <span class="text-xl font-extrabold">{{ $rupiah($total) }}</span>
                        </div>

                        <button type="button" wire:click="placeOrder" wire:loading.attr="disabled" wire:target="placeOrder"
                                class="w-full rounded-2xl bg-orange-600 py-3.5 font-bold text-white shadow-lg shadow-orange-600/30 active:scale-[0.99] disabled:opacity-60">
                            <span wire:loading.remove wire:target="placeOrder">Pesan sekarang</span>
                            <span wire:loading wire:target="placeOrder">Memproses…</span>
                        </button>
                        <p class="mt-2 text-center text-xs text-stone-400">Pembayaran dilakukan di kasir.</p>
                    </div>
                @endif
            </div>
        </div>
    @endif
</div>
