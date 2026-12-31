<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Table;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Encoder\Encoder;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class AdminTableController extends Controller
{
    public function index()
    {
        $tables = Table::all()->sortBy('table_number', SORT_NATURAL)->values();
        $qr = $tables->mapWithKeys(fn ($t) => [$t->id => $this->svg($t->qr_url, 200)]);
        return view('admin.tables.index', compact('tables', 'qr'));
    }

    public function create() { return view('admin.tables.create'); }

    public function store(Request $request)
    {
        $data = $request->validate([
            'table_number' => 'required|string|max:20|unique:tables,table_number',
            'capacity' => 'required|integer|min:1|max:50',
            'is_active' => 'nullable|boolean',
        ]);
        $data['qr_token'] = Str::random(16);
        $data['is_active'] = $request->boolean('is_active', true);
        Table::create($data);
        return redirect()->route('admin.tables.index')->with('success', 'Meja ditambahkan.');
    }

    public function edit(int $id)
    {
        $table = Table::findOrFail($id);
        return view('admin.tables.edit', compact('table'));
    }

    public function update(Request $request, int $id)
    {
        $table = Table::findOrFail($id);
        $data = $request->validate([
            'table_number' => 'required|string|max:20|unique:tables,table_number,' . $id,
            'capacity' => 'required|integer|min:1|max:50',
            'is_active' => 'nullable|boolean',
        ]);
        $data['is_active'] = $request->boolean('is_active', true);
        $table->update($data);
        return redirect()->route('admin.tables.index')->with('success', 'Meja diperbarui.');
    }

    public function destroy(int $id)
    {
        $table = Table::withCount('orders')->findOrFail($id);
        if ($table->orders_count > 0) {
            return back()->with('error', "Meja {$table->table_number} sudah punya riwayat pesanan, jadi tidak bisa dihapus. Nonaktifkan lewat Edit.");
        }
        $table->delete();
        return back()->with('success', 'Meja dihapus.');
    }

    public function downloadQr(int $id)
    {
        $table = Table::findOrFail($id);
        return response($this->png($table->qr_url))
            ->header('Content-Type', 'image/png')
            ->header('Content-Disposition', 'attachment; filename="QR-Meja-' . $table->table_number . '.png"');
    }

    public function printQr(int $id)
    {
        $table = Table::findOrFail($id);
        $url = url('/table/' . $table->qr_token);
        $qrSvg = $this->svg($url, 300);
        return view('admin.tables.print', compact('table', 'qrSvg', 'url'));
    }

    /** SVG tanpa deklarasi XML supaya bisa ditanam langsung di HTML. */
    private function svg(string $url, int $size): string
    {
        $svg = (string) QrCode::format('svg')->size($size)->margin(1)->errorCorrection('M')->generate($url);
        return preg_replace('/^<\?xml[^>]*\?>\s*/', '', $svg);
    }

    /** Digambar dengan GD, karena format PNG bawaan simple-qrcode butuh ekstensi Imagick. */
    private function png(string $url): string
    {
        $matrix = Encoder::encode($url, ErrorCorrectionLevel::M())->getMatrix();
        $scale = 20;
        $margin = 4;
        $side = ($matrix->getWidth() + $margin * 2) * $scale;
        $img = imagecreate($side, $side);
        imagecolorallocate($img, 255, 255, 255);
        $black = imagecolorallocate($img, 0, 0, 0);
        for ($y = 0; $y < $matrix->getHeight(); $y++) {
            for ($x = 0; $x < $matrix->getWidth(); $x++) {
                if ($matrix->get($x, $y) === 1) {
                    $px = ($x + $margin) * $scale;
                    $py = ($y + $margin) * $scale;
                    imagefilledrectangle($img, $px, $py, $px + $scale - 1, $py + $scale - 1, $black);
                }
            }
        }
        ob_start();
        imagepng($img);
        return ob_get_clean();
    }
}
