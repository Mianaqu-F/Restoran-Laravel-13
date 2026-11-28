<div @if ($state === 'pending') wire:poll.3s="check" @endif
     style="display:flex;flex-direction:column;align-items:center;gap:16px;text-align:center;">
    @php
        $rupiah = fn ($n) => 'Rp ' . number_format((int) $n, 0, ',', '.');
    @endphp

    @if ($state === 'paid')
        <div style="width:72px;height:72px;border-radius:9999px;background:#10b981;color:#fff;display:flex;align-items:center;justify-content:center;font-size:36px;font-weight:700;">✓</div>
        <div>
            <p style="font-size:20px;font-weight:700;margin:0;">Pembayaran diterima</p>
            <p style="margin:6px 0 0;opacity:.7;font-size:14px;">Tagihan {{ $bill->code }} lunas via QRIS ({{ $rupiah($bill->total) }}).</p>
        </div>

    @elseif ($state === 'pending')
        <p style="font-size:28px;font-weight:800;margin:0;">{{ $rupiah($bill->total) }}</p>

        <div style="background:#fff;padding:16px;border-radius:16px;width:300px;max-width:100%;box-sizing:border-box;line-height:0;">
            {!! $svg !!}
        </div>

        <p wire:key="timer-{{ $bill->midtrans_order_id }}"
           x-data="{
               end: {{ $bill->qris_expires_at?->timestamp ?? 0 }},
               left: 0,
               tick() { this.left = Math.max(0, this.end - Math.floor(Date.now() / 1000)) },
           }"
           x-init="tick(); setInterval(() => tick(), 1000)"
           style="margin:0;font-size:14px;opacity:.85;">
            <span x-show="left > 0">Berlaku <b x-text="String(Math.floor(left / 60)).padStart(2, '0') + ':' + String(left % 60).padStart(2, '0')"></b></span>
            <span x-show="left === 0" x-cloak>QR kedaluwarsa</span>
        </p>

        <p style="margin:0;font-size:14px;opacity:.7;">Minta pelanggan memindai dengan aplikasi e-wallet atau mobile banking. Tagihan otomatis jadi Lunas setelah dibayar.</p>

        @unless (config('midtrans.is_production'))
            <p style="margin:0;font-size:12px;font-weight:600;color:#f59e0b;background:rgba(245,158,11,.15);padding:4px 10px;border-radius:9999px;">MODE UJI (sandbox): pembayaran simulasi</p>
        @endunless

        <x-filament::button color="gray" size="sm" wire:click="regenerate">Buat QR baru</x-filament::button>

    @elseif ($state === 'changed')
        <div style="background:rgba(245,158,11,.15);color:#f59e0b;padding:14px 16px;border-radius:12px;font-size:14px;">
            Total tagihan berubah menjadi <b>{{ $rupiah($bill->total) }}</b> (QR lama {{ $rupiah($bill->qris_amount) }}). Buat QR baru supaya nominalnya sesuai.
        </div>
        <x-filament::button wire:click="regenerate">Buat QR baru</x-filament::button>

    @elseif ($state === 'expired')
        <div style="background:rgba(245,158,11,.15);color:#f59e0b;padding:14px 16px;border-radius:12px;font-size:14px;">
            QR sudah kedaluwarsa atau dibatalkan. Buat QR baru untuk melanjutkan.
        </div>
        <x-filament::button wire:click="regenerate">Buat QR baru</x-filament::button>

    @elseif ($state === 'mismatch')
        <div style="background:rgba(239,68,68,.15);color:#ef4444;padding:14px 16px;border-radius:12px;font-size:14px;text-align:left;">
            <b>Pembayaran QRIS {{ $rupiah($bill->qris_amount) }} sudah diterima</b>, tetapi total tagihan sekarang {{ $rupiah($bill->total) }}.
            Tagihan tidak dilunasi otomatis. Tutup jendela ini, lalu gunakan <b>Terima pembayaran</b> (metode QRIS) dengan nomor referensi
            <b>{{ $bill->midtrans_order_id }}</b>, atau hubungi pemilik.
        </div>

    @else
        <div style="background:rgba(239,68,68,.15);color:#ef4444;padding:14px 16px;border-radius:12px;font-size:14px;">
            {{ $error ?? 'Terjadi kesalahan.' }}
        </div>
        <x-filament::button wire:click="regenerate">Coba lagi</x-filament::button>
    @endif
</div>
