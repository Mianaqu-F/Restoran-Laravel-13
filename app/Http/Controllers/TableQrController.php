<?php

namespace App\Http\Controllers;

use App\Models\DiningTable;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Collection;

class TableQrController extends Controller
{
    public function show(DiningTable $table)
    {
        $this->authorizeStaff();

        return view('print.table-qr', [
            'items' => $this->build(collect([$table])),
            'single' => true,
        ]);
    }

    public function all()
    {
        $this->authorizeStaff();

        $tables = DiningTable::query()
            ->where('is_active', true)
            ->orderBy('number')
            ->get();

        return view('print.table-qr', [
            'items' => $this->build($tables),
            'single' => false,
        ]);
    }

    private function authorizeStaff(): void
    {
        abort_unless(
            in_array(request()->user()?->role, ['owner', 'cashier'], true),
            403
        );
    }

    private function build(Collection $tables): Collection
    {
        $writer = new Writer(
            new ImageRenderer(new RendererStyle(400, 1), new SvgImageBackEnd())
        );

        return $tables->map(fn ($table) => [
            'table' => $table,
            'svg' => $writer->writeString(route('customer.menu', $table->qr_token)),
        ]);
    }
}
