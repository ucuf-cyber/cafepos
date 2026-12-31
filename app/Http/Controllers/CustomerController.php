<?php

namespace App\Http\Controllers;

use App\Models\BankAccount;
use App\Models\Category;
use App\Models\MenuItem;
use App\Models\Notification;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PaymentSetting;
use App\Models\Table;
use App\Support\MenuArt;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CustomerController extends Controller
{
    public function menu(string $token)
    {
        $table = Table::where('qr_token', $token)->where('is_active', true)->firstOrFail();
        $categories = Category::where('is_active', true)->orderBy('sort_order')->get();
        $menus = MenuItem::with(['images', 'category'])
            ->whereIn('category_id', $categories->pluck('id'))
            ->orderBy('sort_order')
            ->get();

        $menuData = $menus->mapWithKeys(fn ($m) => [$m->id => [
            'name' => $m->name,
            'description' => $m->description,
            'price' => (float) $m->price,
            'category' => $m->category_id,
            'stock' => $m->is_available ? max(0, $m->stock_qty) : 0,
            'variants' => $m->variants ?? [],
            'photos' => $m->images->map(fn ($i) => asset('storage/' . $i->path))->all(),
            'tint' => MenuArt::tint($m->name, $m->category->icon),
        ]])->all();

        $settings = PaymentSetting::current();
        $methods = array_values(array_filter(['cash', 'transfer', 'qris'], fn ($m) => $settings->{$m . '_active'}));

        return view('customer.menu', compact('table', 'categories', 'menus', 'menuData', 'methods'));
    }

    public function store(Request $request, string $token)
    {
        $table = Table::where('qr_token', $token)->where('is_active', true)->firstOrFail();

        $data = $request->validate([
            'payment_method' => 'required|in:cash,transfer,qris',
            'notes' => 'nullable|string|max:1000',
            'items' => 'required|array|min:1',
            'items.*.menu_item_id' => 'required|exists:menu_items,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.variant' => 'nullable|array|max:10',
            'items.*.variant.*' => 'string|max:100',
            'items.*.notes' => 'nullable|string|max:500',
        ]);

        $settings = PaymentSetting::current();
        $methodActive = [
            'cash' => $settings->cash_active,
            'transfer' => $settings->transfer_active,
            'qris' => $settings->qris_active,
        ];
        if (!($methodActive[$data['payment_method']] ?? false)) {
            return back()->withErrors(['payment_method' => 'Metode pembayaran tidak aktif.']);
        }

        $order = DB::transaction(function () use ($data, $table) {
            $total = 0;
            $itemsPrepared = [];
            $wanted = [];
            foreach ($data['items'] as $row) {
                $menu = MenuItem::lockForUpdate()->findOrFail($row['menu_item_id']);
                // Menu yang sama bisa muncul beberapa kali dengan varian berbeda
                $wanted[$menu->id] = ($wanted[$menu->id] ?? 0) + $row['quantity'];
                if (!$menu->is_available || $menu->stock_qty < $wanted[$menu->id]) {
                    throw ValidationException::withMessages([
                        'items' => "Stok {$menu->name} tidak mencukupi. Kurangi jumlahnya atau pilih menu lain.",
                    ]);
                }
                $subtotal = $menu->price * $row['quantity'];
                $total += $subtotal;
                $itemsPrepared[] = [
                    'menu' => $menu,
                    'qty' => $row['quantity'],
                    'subtotal' => $subtotal,
                    'variant' => $row['variant'] ?? null,
                    'notes' => $row['notes'] ?? null,
                ];
            }

            $order = Order::create([
                'order_number' => 'tmp-' . Str::random(16),
                'table_id' => $table->id,
                'status' => 'menunggu_konfirmasi',
                'payment_method' => $data['payment_method'],
                'payment_status' => 'menunggu',
                'notes' => $data['notes'] ?? null,
                'total_amount' => $total,
            ]);
            // Nomor diambil dari id sendiri supaya dua pesanan bersamaan tidak bentrok
            $order->update(['order_number' => '#' . str_pad((string) $order->id, 4, '0', STR_PAD_LEFT)]);

            foreach ($itemsPrepared as $row) {
                OrderItem::create([
                    'order_id' => $order->id,
                    'menu_item_id' => $row['menu']->id,
                    'menu_name' => $row['menu']->name,
                    'unit_price' => $row['menu']->price,
                    'quantity' => $row['qty'],
                    'variant' => $row['variant'],
                    'notes' => $row['notes'],
                    'subtotal' => $row['subtotal'],
                ]);
            }

            Notification::create([
                'type' => 'pesanan_baru',
                'title' => 'Pesanan baru, Meja ' . $table->table_number,
                'message' => "{$order->order_number}, Rp " . number_format((float) $total, 0, ',', '.') . ', ' . strtoupper($data['payment_method']),
                'data' => ['order_id' => $order->id, 'table_id' => $table->id],
                'target_role' => 'kasir',
            ]);

            return $order;
        });

        return redirect()->route('customer.track', ['token' => $token, 'id' => $order->id])->with('order_placed', true);
    }

    public function track(string $token, int $id)
    {
        $table = Table::where('qr_token', $token)->firstOrFail();
        $order = Order::with('items')->where('table_id', $table->id)->findOrFail($id);
        $hasQris = PaymentSetting::current()->hasQrisImage();
        $banks = BankAccount::where('is_active', true)->orderBy('sort_order')->get();
        return view('customer.track', compact('table', 'order', 'banks', 'hasQris'));
    }

    public function status(string $token, int $id)
    {
        $table = Table::where('qr_token', $token)->firstOrFail();
        $order = Order::where('table_id', $table->id)->findOrFail($id);
        return response()->json([
            'status' => $order->status,
            'status_label' => $order->status_label,
            'payment_status' => $order->payment_status,
            'cancellation_reason' => $order->cancellation_reason,
            'updated_at' => $order->updated_at?->toIso8601String(),
        ]);
    }

    public function markPaid(string $token, int $id)
    {
        $table = Table::where('qr_token', $token)->firstOrFail();
        $order = Order::where('table_id', $table->id)->findOrFail($id);
        if ($order->payment_status === 'menunggu' && !$order->customer_paid_claim) {
            $order->update(['customer_paid_claim' => true]);
            Notification::create([
                'type' => 'pesanan_qris_notify',
                'title' => 'Pelanggan sudah bayar, Meja ' . $table->table_number,
                'message' => "Pesanan {$order->order_number}, cek mutasi " . ($order->payment_method === 'qris' ? 'QRIS' : 'rekening'),
                'data' => ['order_id' => $order->id],
                'target_role' => 'kasir',
            ]);
        }
        return back();
    }
}
