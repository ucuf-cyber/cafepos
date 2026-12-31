<?php

namespace App\Http\Controllers;

use App\Models\MenuItem;
use App\Models\Notification;
use App\Models\Order;
use App\Models\StockHistory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class KasirController extends Controller
{
    public function dashboard(Request $request)
    {
        $pending = Order::with(['table', 'items'])
            ->where('status', 'menunggu_konfirmasi')
            ->orderBy('created_at')->get();

        $active = Order::with(['table', 'items'])
            ->whereIn('status', ['dikonfirmasi', 'diproses', 'siap'])
            ->orderBy('created_at')->get();

        $done = Order::with(['table'])
            ->whereDate('updated_at', today())
            ->whereIn('status', ['selesai', 'dibatalkan'])
            ->orderByDesc('updated_at')->limit(30)->get();

        $lastId = (int) Order::max('id');
        $version = $this->boardVersion();

        return view('kasir.dashboard', compact('pending', 'active', 'done', 'lastId', 'version'));
    }

    /** Berubah setiap kali ada pesanan masuk, pindah status, atau klaim bayar. */
    private function boardVersion(): string
    {
        $open = Order::whereIn('status', ['menunggu_konfirmasi', 'dikonfirmasi', 'diproses', 'siap'])
            ->orderBy('id')->get(['id', 'status', 'customer_paid_claim'])
            ->map(fn ($o) => $o->id . $o->status . (int) $o->customer_paid_claim)->join('|');

        return md5(today()->toDateString() . $open);
    }

    public function show(int $id)
    {
        $order = Order::with(['table', 'items', 'confirmedBy'])->findOrFail($id);
        return view('kasir.show', compact('order'));
    }

    public function checkNew(Request $request)
    {
        $lastId = (int) $request->input('last_id', 0);
        $orders = Order::with('table')
            ->where('id', '>', $lastId)
            ->where('status', 'menunggu_konfirmasi')
            ->orderBy('id')->get();
        return response()->json([
            'version' => $this->boardVersion(),
            'orders' => $orders->map(fn($o) => [
                'id' => $o->id,
                'order_number' => $o->order_number,
                'table_number' => $o->table->table_number,
                'total' => (float) $o->total_amount,
                'method' => $o->payment_method,
            ]),
        ]);
    }

    public function confirm(int $id)
    {
        DB::transaction(function () use ($id) {
            // Dikunci supaya dua kasir yang menekan bersamaan tidak memotong stok dua kali
            $order = Order::with('items')->lockForUpdate()->findOrFail($id);
            if ($order->status !== 'menunggu_konfirmasi') {
                throw ValidationException::withMessages(['order' => 'Pesanan ini sudah diproses.']);
            }
            // decrement stock
            foreach ($order->items as $item) {
                $menu = MenuItem::lockForUpdate()->find($item->menu_item_id);
                if (!$menu) continue;
                $before = $menu->stock_qty;
                if ($before < $item->quantity) {
                    throw ValidationException::withMessages([
                        'order' => "Stok {$menu->name} tinggal {$before}, pesanan {$order->order_number} butuh {$item->quantity}. Restock dulu atau batalkan pesanan.",
                    ]);
                }
                $menu->decrement('stock_qty', $item->quantity);
                $menu->refresh();
                if ($menu->stock_qty <= 0) {
                    $menu->update(['stock_qty' => 0, 'is_available' => false]);
                    Notification::create([
                        'type' => 'stok_habis',
                        'title' => 'Stok habis: ' . $menu->name,
                        'message' => 'Menu otomatis dinonaktifkan',
                        'data' => ['menu_id' => $menu->id],
                        'target_role' => 'admin',
                    ]);
                } elseif ($menu->stock_qty <= $menu->stock_alert_min) {
                    Notification::create([
                        'type' => 'stok_kritis',
                        'title' => 'Stok kritis: ' . $menu->name,
                        'message' => 'Sisa ' . $menu->stock_qty,
                        'data' => ['menu_id' => $menu->id],
                        'target_role' => 'admin',
                    ]);
                }
                StockHistory::create([
                    'menu_item_id' => $menu->id,
                    'menu_name' => $menu->name,
                    'qty_before' => $before,
                    'qty_change' => -$item->quantity,
                    'qty_after' => $menu->stock_qty,
                    'reason' => 'pesanan',
                    'order_id' => $order->id,
                    'changed_by' => Auth::id(),
                ]);
            }
            $order->update([
                'status' => 'diproses',
                'payment_status' => 'dikonfirmasi',
                'payment_confirmed_by' => Auth::id(),
                'payment_confirmed_at' => now(),
            ]);
        });
        return back()->with('success', 'Pembayaran dikonfirmasi.');
    }

    public function updateStatus(Request $request, int $id)
    {
        $data = $request->validate([
            'status' => 'required|in:diproses,siap,selesai',
        ]);
        // Status hanya boleh maju satu langkah; pesanan batal tidak bisa dihidupkan lagi
        $from = ['diproses' => 'dikonfirmasi', 'siap' => 'diproses', 'selesai' => 'siap'][$data['status']];
        $moved = Order::whereKey($id)->where('status', $from)->update(['status' => $data['status']]);
        if (!$moved) {
            return back()->with('error', 'Status pesanan sudah berubah. Cek lagi papan pesanan.');
        }
        return back()->with('success', 'Status diperbarui.');
    }

    public function cancel(Request $request, int $id)
    {
        $data = $request->validate([
            'reason' => 'required|string|max:200',
        ]);
        DB::transaction(function () use ($id, $data) {
            $order = Order::with('items')->lockForUpdate()->findOrFail($id);
            if (in_array($order->status, ['selesai', 'dibatalkan'])) {
                throw ValidationException::withMessages(['order' => 'Pesanan ini tidak bisa dibatalkan lagi.']);
            }
            // Stok sudah dipotong saat pembayaran dikonfirmasi, jadi dikembalikan
            if ($order->payment_status === 'dikonfirmasi') {
                foreach ($order->items as $item) {
                    $menu = MenuItem::lockForUpdate()->find($item->menu_item_id);
                    if (!$menu) continue;
                    $before = $menu->stock_qty;
                    $menu->stock_qty = $before + $item->quantity;
                    if ($before <= 0) $menu->is_available = true;
                    $menu->save();
                    StockHistory::create([
                        'menu_item_id' => $menu->id,
                        'menu_name' => $menu->name,
                        'qty_before' => $before,
                        'qty_change' => $item->quantity,
                        'qty_after' => $menu->stock_qty,
                        'reason' => 'koreksi',
                        'order_id' => $order->id,
                        'changed_by' => Auth::id(),
                    ]);
                }
            }
            $order->update([
                'status' => 'dibatalkan',
                'payment_status' => 'dibatalkan',
                'cancellation_reason' => $data['reason'],
            ]);
        });
        return back()->with('success', 'Pesanan dibatalkan.');
    }
}
