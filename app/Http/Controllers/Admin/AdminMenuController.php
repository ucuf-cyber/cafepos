<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\MenuImage;
use App\Models\MenuItem;
use App\Models\StockHistory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class AdminMenuController extends Controller
{
    public function index(Request $request)
    {
        $q = MenuItem::with(['category', 'primaryImage']);
        if ($request->filled('search')) {
            $q->where('name', 'like', '%' . $request->search . '%');
        }
        if ($request->filled('category_id')) {
            $q->where('category_id', $request->category_id);
        }
        $menus = $q->orderBy('sort_order')->paginate(20)->withQueryString();
        $categories = Category::orderBy('sort_order')->get();
        return view('admin.menu.index', compact('menus', 'categories'));
    }

    public function create()
    {
        $categories = Category::where('is_active', true)->orderBy('sort_order')->get();
        return view('admin.menu.create', compact('categories'));
    }

    public function store(Request $request)
    {
        $data = $this->validateMenu($request);
        $menu = MenuItem::create($data);
        $this->saveImages($request, $menu);
        return redirect()->route('admin.menu.index')->with('success', 'Menu ditambahkan.');
    }

    public function edit(int $id)
    {
        $menu = MenuItem::with('images')->findOrFail($id);
        $categories = Category::where('is_active', true)->orderBy('sort_order')->get();
        return view('admin.menu.edit', compact('menu', 'categories'));
    }

    public function update(Request $request, int $id)
    {
        $menu = MenuItem::findOrFail($id);
        $data = $this->validateMenu($request);
        $before = $menu->stock_qty;
        $menu->update($data);
        if ($menu->stock_qty !== $before) {
            $this->logStock($menu, $before, $menu->stock_qty - $before, 'koreksi');
        }
        $this->saveImages($request, $menu);
        return redirect()->route('admin.menu.index')->with('success', 'Menu diperbarui.');
    }

    public function destroy(int $id)
    {
        $menu = MenuItem::findOrFail($id);
        $used = DB::table('order_items')->where('menu_item_id', $id)->exists()
            || StockHistory::where('menu_item_id', $id)->exists();
        if ($used) {
            return back()->with('error', "{$menu->name} sudah punya riwayat pesanan atau stok, jadi tidak bisa dihapus. Sembunyikan lewat Edit.");
        }
        $paths = $menu->images->pluck('path')->all();
        $menu->delete();
        Storage::disk('public')->delete($paths);
        return back()->with('success', 'Menu dihapus.');
    }

    public function uploadImages(Request $request, int $id)
    {
        $menu = MenuItem::findOrFail($id);
        $request->validate($this->imageRules());
        $this->saveImages($request, $menu);
        return back()->with('success', 'Foto diunggah.');
    }

    public function deleteImage(int $id, int $imageId)
    {
        $img = MenuImage::where('menu_item_id', $id)->findOrFail($imageId);
        Storage::disk('public')->delete($img->path);
        $img->delete();
        // Foto utama terhapus: foto berikutnya naik
        if ($img->is_primary) {
            MenuImage::where('menu_item_id', $id)->orderBy('sort_order')->first()?->update(['is_primary' => true]);
        }
        return back()->with('success', 'Foto dihapus.');
    }

    public function updateStock(Request $request, int $id)
    {
        $data = $request->validate([
            'qty_change' => 'required|integer',
            'reason' => 'required|in:restock,koreksi',
        ]);
        $menu = MenuItem::findOrFail($id);
        $before = $menu->stock_qty;
        $after = max(0, $before + $data['qty_change']);
        $menu->stock_qty = $after;
        if ($after > 0) $menu->is_available = true;
        $menu->save();
        $this->logStock($menu, $before, $after - $before, $data['reason']);
        return back()->with('success', 'Stok diperbarui.');
    }

    private function validateMenu(Request $request): array
    {
        $data = $request->validate($this->imageRules() + [
            'category_id' => 'required|exists:categories,id',
            'name' => 'required|string|max:150',
            'description' => 'nullable|string|max:1000',
            'price' => 'required|numeric|min:0',
            'is_available' => 'nullable|boolean',
            'stock_qty' => 'required|integer|min:0',
            'stock_alert_min' => 'required|integer|min:0',
            'labels' => 'nullable|array',
            'labels.*' => 'nullable|in:baru,favorit,pedas',
            'variants' => 'nullable|array',
            'variants.*.name' => 'nullable|string|max:50',
            'variants.*.options' => 'nullable|string|max:300',
            'sort_order' => 'nullable|integer',
        ]);
        unset($data['images']);
        $data['is_available'] = $request->boolean('is_available', true);
        $data['sort_order'] ??= 0;
        if ($request->has('labels')) {
            $data['labels'] = array_values(array_filter($request->input('labels', [])));
        }
        unset($data['variants']);
        if ($request->boolean('variants_present')) {
            $data['variants'] = collect($request->input('variants', []))
                ->map(fn ($v) => [
                    'name' => trim($v['name'] ?? ''),
                    'options' => collect(explode(',', $v['options'] ?? ''))->map(fn ($o) => trim($o))->filter()->unique()->values()->all(),
                ])
                ->filter(fn ($v) => $v['name'] !== '' && $v['options'])->unique('name')->values()->all();
        }

        return $data;
    }

    private function imageRules(): array
    {
        return [
            'images' => 'nullable|array|max:5',
            'images.*' => 'image|mimes:jpg,jpeg,png,webp|max:4096',
        ];
    }

    private function logStock(MenuItem $menu, int $before, int $change, string $reason): void
    {
        StockHistory::create([
            'menu_item_id' => $menu->id,
            'menu_name' => $menu->name,
            'qty_before' => $before,
            'qty_change' => $change,
            'qty_after' => $before + $change,
            'reason' => $reason,
            'changed_by' => Auth::id(),
        ]);
    }

    private function saveImages(Request $request, MenuItem $menu): void
    {
        if (!$request->hasFile('images')) return;
        $existing = $menu->images()->count();
        $hasPrimary = $menu->images()->where('is_primary', true)->exists();
        $order = (int) $menu->images()->max('sort_order');
        foreach ($request->file('images') as $i => $file) {
            if ($existing + $i >= 5) break;
            $path = $file->store('menu-images', 'public');
            MenuImage::create([
                'menu_item_id' => $menu->id,
                'path' => $path,
                'sort_order' => $order + $i + 1,
                'is_primary' => !$hasPrimary && $i === 0,
            ]);
        }
    }
}
