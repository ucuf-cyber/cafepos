<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>QR Meja {{ $table->table_number }}</title>
@vite(['resources/css/app.css'])
<style>
    @page { size: 10cm 14cm; margin: 0; }
    html, body { background: #fff !important; color: #12231d !important; }
    body { min-height: 0; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    .sheet { width: 10cm; height: 14cm; margin: 0 auto; display: flex; flex-direction: column; text-align: center; background: #0B382C; color: #fff; }
    .qr { background: #fff; width: 6.6cm; height: 6.6cm; padding: .3cm; margin: 0 auto; border-radius: .4cm; }
    .qr svg { width: 100%; height: 100%; }
    @media screen { .sheet { margin: 1cm auto .6cm; } }
</style>
</head>
<body>
<div class="sheet tegel">
    <div style="padding:.9cm 0 .5cm"><x-logo class="text-2xl" /></div>
    <div class="qr">{!! $qrSvg !!}</div>
    <div style="font-size:30pt;margin-top:.5cm;line-height:1.1" class="font-display font-bold">Meja {{ $table->table_number }}</div>
    <div style="font-size:13pt;margin-top:.15cm">Pindai untuk melihat menu dan memesan</div>
</div>
<div class="no-print" style="text-align:center"><button onclick="window.print()" class="btn-primary"><x-icon name="printer" />Cetak</button></div>
</body>
</html>
