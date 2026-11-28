<div wire:poll.10s>
    @if ($bill)
        <div wire:key="review-{{ $bill->code }}"
             x-data="{ code: '{{ $bill->code }}', hidden: false }"
             x-init="try { hidden = localStorage.getItem('review-dismissed-' + code) === '1' } catch (e) {}"
             x-show="! hidden" x-cloak
             class="relative mx-4 mt-4">
            <a href="{{ route('review.create', ['bill' => $bill->code]) }}"
               class="block rounded-2xl bg-white py-3.5 pl-4 pr-12 shadow-[0_2px_12px_rgba(0,0,0,0.06)] ring-1 ring-amber-200 active:scale-[0.99]">
                <span class="block font-bold leading-tight">Terima kasih sudah makan di sini!</span>
                <span class="mt-0.5 block text-sm text-stone-500">Ketuk untuk memberi ulasan.</span>
            </a>

            <button type="button" aria-label="Tutup"
                    @click="hidden = true; try { localStorage.setItem('review-dismissed-' + code, '1') } catch (e) {}"
                    class="absolute right-2.5 top-2.5 flex h-8 w-8 items-center justify-center rounded-full bg-stone-100 text-lg leading-none text-stone-500 active:scale-90">×</button>
        </div>
    @endif
</div>
