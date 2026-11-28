<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Cetak QR Meja</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: system-ui, sans-serif; margin: 0; padding: 24px; background: #f3f4f6; }
        .toolbar { text-align: center; margin-bottom: 24px; }
        .toolbar button { padding: 10px 24px; font-size: 16px; border: 0; border-radius: 8px;
            background: #16a34a; color: #fff; cursor: pointer; }
        .grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px; max-width: 800px; margin: 0 auto; }
        .grid.single { grid-template-columns: 1fr; max-width: 420px; }
        .card { background: #fff; border: 2px dashed #9ca3af; border-radius: 16px; padding: 28px;
            text-align: center; page-break-inside: avoid; break-inside: avoid; }
        .brand { font-size: 22px; font-weight: 700; margin-bottom: 12px; }
        .qr svg { width: 100%; height: auto; display: block; }
        .num { font-size: 44px; font-weight: 800; margin-top: 12px; }
        .hint { font-size: 15px; color: #4b5563; margin-top: 6px; }
        @media print {
            body { background: #fff; padding: 0; }
            .toolbar { display: none; }
            .card { border: 1px dashed #9ca3af; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <button onclick="window.print()">Cetak</button>
    </div>

    <div class="grid {{ $single ? 'single' : '' }}">
        @foreach ($items as $item)
            <section class="card">
                <div class="brand">{{ config('app.name') }}</div>
                <div class="qr">{!! $item['svg'] !!}</div>
                <div class="num">Meja {{ $item['table']->number }}</div>
                <div class="hint">Scan untuk melihat menu dan memesan</div>
            </section>
        @endforeach
    </div>
</body>
</html>
