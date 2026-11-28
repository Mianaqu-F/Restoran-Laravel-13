<?php

namespace App\Livewire;

use App\Models\Bill;
use App\Models\User;
use App\Services\MidtransQris;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Livewire\Attributes\Locked;
use Livewire\Component;

class QrisPayment extends Component
{
    #[Locked]
    public int $billId;

    /** pending | paid | expired | changed | mismatch | error */
    public string $state = 'pending';

    public ?string $error = null;

    public function mount(int $billId): void
    {
        $this->authorizeStaff();

        $this->billId = $billId;
        $this->prepare();
    }

    protected function authorizeStaff(): void
    {
        abort_unless(User::currentHasRole('owner', 'cashier'), 403);
    }

    protected function bill(): Bill
    {
        return Bill::query()->findOrFail($this->billId);
    }

    protected function prepare(bool $force = false): void
    {
        $bill = $this->bill();
        $this->error = null;

        if ($bill->isPaid()) {
            $this->state = 'paid';

            return;
        }

        try {
            if ($force || ! MidtransQris::hasValidQr($bill)) {
                $result = MidtransQris::create($bill);
                $this->state = $result === 'created' ? 'pending' : $result;

                return;
            }

            $this->state = 'pending';
        } catch (\Throwable $e) {
            report($e);

            $this->state = 'error';
            $this->error = 'Gagal membuat QR. Periksa koneksi internet atau pengaturan Midtrans.';
        }
    }

    public function check(): void
    {
        $this->authorizeStaff();

        $bill = $this->bill();
        $result = MidtransQris::sync($bill);

        if ($result === 'paid') {
            $this->state = 'paid';
            $this->dispatch('bill-updated');

            return;
        }

        if ($result === 'mismatch') {
            $this->state = 'mismatch';

            return;
        }

        if (in_array($result, ['expired', 'failed', 'none'], true)) {
            $this->state = 'expired';

            return;
        }

        if ($result === 'pending') {
            $bill->refresh();

            if ((int) $bill->qris_amount !== (int) $bill->total) {
                $this->state = 'changed';
            } elseif ($bill->qris_expires_at?->isPast()) {
                $this->state = 'expired';
            }
        }
    }

    public function regenerate(): void
    {
        $this->authorizeStaff();
        $this->prepare(force: true);
    }

    protected function svg(string $qr): string
    {
        $renderer = new ImageRenderer(new RendererStyle(280, 2), new SvgImageBackEnd());
        $svg = (new Writer($renderer))->writeString($qr);

        $svg = preg_replace('/^<\?xml.*?\?>\s*/s', '', $svg);

        return str_replace('<svg ', '<svg style="width:100%;height:auto;display:block" ', $svg);
    }

    public function render()
    {
        $bill = $this->bill();

        return view('livewire.qris-payment', [
            'bill' => $bill,
            'svg' => ($this->state === 'pending' && $bill->qris_string) ? $this->svg($bill->qris_string) : null,
        ]);
    }
}
