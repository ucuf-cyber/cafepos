<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\MenuImage;
use App\Models\MenuItem;
use App\Models\Notification;
use App\Models\Order;
use App\Models\StockHistory;
use App\Models\Table;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CafePosTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function user(string $role): User
    {
        return User::where('role', $role)->firstOrFail();
    }

    private function order(array $items, string $method = 'cash')
    {
        return $this->post('/table/' . Table::first()->qr_token . '/order', ['payment_method' => $method, 'items' => $items]);
    }

    private function menu(string $name = 'Americano'): MenuItem
    {
        return MenuItem::where('name', $name)->firstOrFail();
    }

    private function menuPayload(MenuItem $m, array $extra = []): array
    {
        return $extra + ['name' => $m->name, 'category_id' => $m->category_id, 'price' => 30000, 'stock_qty' => $m->stock_qty, 'stock_alert_min' => 10, 'is_available' => 1];
    }

    public function test_semua_halaman_terbuka(): void
    {
        $this->order([['menu_item_id' => $this->menu()->id, 'quantity' => 1]]);
        $o = Order::first();
        $t = Table::first();
        $this->get("/table/{$t->qr_token}")->assertOk()->assertSee('Americano');
        $this->get("/table/{$t->qr_token}/order/{$o->id}/track")->assertOk();
        $this->get('/table/salah')->assertNotFound()->assertSee('Halaman tidak ditemukan');
        $this->get('/login')->assertOk();

        $this->actingAs($this->user('admin'));
        $m = $this->menu()->id;
        $c = Category::first()->id;
        $u = User::first()->id;
        foreach (['/kasir/dashboard', "/kasir/orders/{$o->id}", '/notifications', '/admin/dashboard', '/admin/menu', '/admin/menu/create', "/admin/menu/$m/edit",
            '/admin/categories', '/admin/categories/create', "/admin/categories/$c/edit", '/admin/tables', '/admin/tables/create', "/admin/tables/{$t->id}/edit",
            "/admin/tables/{$t->id}/print", '/admin/stock', '/admin/users', '/admin/users/create', "/admin/users/$u/edit", '/admin/settings/payment',
            '/admin/settings/bank-accounts/create', '/admin/settings/bank-accounts/1/edit'] as $url) {
            $this->assertSame(200, $this->get($url)->baseResponse->getStatusCode(), $url);
        }
        $this->get('/owner/dashboard')->assertForbidden();

        $this->actingAs($this->user('owner'));
        foreach (['/owner/dashboard', '/owner/dashboard/chart-data', '/owner/stock', '/owner/reports/export?format=pdf', '/owner/reports/export?format=excel', '/owner/reports/export?format=csv'] as $url) {
            $this->assertSame(200, $this->get($url)->baseResponse->getStatusCode(), $url);
        }
    }

    public function test_pesan_dengan_varian_sampai_selesai(): void
    {
        $m = $this->menu('Caramel Latte');
        $this->order([['menu_item_id' => $m->id, 'quantity' => 2, 'variant' => ['Ukuran' => 'L', 'Suhu' => 'Dingin'], 'notes' => 'gula sedikit']])->assertRedirect()->assertSessionHas('order_placed');
        $o = Order::first();
        $this->assertSame('#0001', $o->order_number);
        $this->assertSame('L, Dingin, gula sedikit', $o->items->first()->detail_text);
        $this->assertEquals(90000, $o->total_amount);

        $this->actingAs($this->user('kasir'));
        $before = $this->getJson('/kasir/orders/check-new?last_id=0')->assertJsonCount(1, 'orders')->json('version');
        $this->patch("/kasir/orders/{$o->id}/confirm");
        $this->assertSame(48, $m->fresh()->stock_qty);
        $this->patch("/kasir/orders/{$o->id}/confirm")->assertSessionHasErrors();
        $this->assertSame(48, $m->fresh()->stock_qty);
        $this->assertNotSame($before, $this->getJson('/kasir/orders/check-new')->json('version'));

        $this->patch("/kasir/orders/{$o->id}/status", ['status' => 'selesai'])->assertSessionHas('error');
        $this->patch("/kasir/orders/{$o->id}/status", ['status' => 'siap']);
        $this->patch("/kasir/orders/{$o->id}/status", ['status' => 'selesai']);
        $this->assertSame('selesai', $o->fresh()->status);
    }

    public function test_batal_setelah_bayar_mengembalikan_stok(): void
    {
        $m = $this->menu('Croissant Butter');
        $this->order([['menu_item_id' => $m->id, 'quantity' => 3]]);
        $o = Order::first();
        $this->actingAs($this->user('kasir'));
        $this->patch("/kasir/orders/{$o->id}/confirm");
        $this->assertSame([0, false], [$m->fresh()->stock_qty, $m->fresh()->is_available]);
        $this->patch("/kasir/orders/{$o->id}/cancel", ['reason' => 'Lainnya']);
        $this->assertSame([3, true], [$m->fresh()->stock_qty, $m->fresh()->is_available]);
        $this->patch("/kasir/orders/{$o->id}/cancel", ['reason' => 'Lainnya'])->assertSessionHasErrors();
        $this->assertSame(3, $m->fresh()->stock_qty);
        $this->patch("/kasir/orders/{$o->id}/status", ['status' => 'siap']);
        $this->assertSame('dibatalkan', $o->fresh()->status);
    }

    public function test_stok_dihitung_gabungan_dan_dicek_lagi_saat_konfirmasi(): void
    {
        $m = $this->menu('Croissant Butter'); // stok 3
        $this->order([['menu_item_id' => $m->id, 'quantity' => 2], ['menu_item_id' => $m->id, 'quantity' => 2]])->assertSessionHasErrors('items');
        $this->assertSame(0, Order::count());
        $this->order([['menu_item_id' => $m->id, 'quantity' => 2]]);
        $this->order([['menu_item_id' => $m->id, 'quantity' => 2]]);
        $this->actingAs($this->user('kasir'));
        [$a, $b] = Order::orderBy('id')->get();
        $this->patch("/kasir/orders/{$a->id}/confirm");
        $this->patch("/kasir/orders/{$b->id}/confirm")->assertSessionHasErrors();
        $this->assertSame([1, 'menunggu_konfirmasi'], [$m->fresh()->stock_qty, $b->fresh()->status]);
    }

    public function test_nonaktif_benar_benar_tersimpan(): void
    {
        $this->actingAs($this->user('admin'));
        $c = Category::first();
        $this->put("/admin/categories/{$c->id}", ['name' => $c->name, 'icon' => 'coffee', 'is_active' => '0']);
        $this->assertFalse($c->fresh()->is_active);
        $kasir = $this->user('kasir');
        $this->put("/admin/users/{$kasir->id}", ['name' => 'K', 'email' => $kasir->email, 'role' => 'kasir', 'is_active' => '0']);
        $this->assertFalse($kasir->fresh()->is_active);
        $this->actingAs($kasir->fresh())->get('/kasir/dashboard')->assertRedirect('/login');
    }

    public function test_admin_tidak_bisa_mengunci_diri_sendiri(): void
    {
        $a = $this->user('admin');
        $this->actingAs($a)->put("/admin/users/{$a->id}", ['name' => 'Baru', 'email' => $a->email, 'role' => 'kasir', 'is_active' => '0']);
        $this->assertSame(['Baru', 'admin', true], [$a->fresh()->name, $a->fresh()->role, $a->fresh()->is_active]);
    }

    public function test_form_hapus_foto_tidak_bersarang_di_form_menu(): void
    {
        $m = $this->menu();
        MenuImage::create(['menu_item_id' => $m->id, 'path' => 'menu-images/a.jpg', 'sort_order' => 0, 'is_primary' => true]);
        $html = $this->actingAs($this->user('admin'))->get("/admin/menu/{$m->id}/edit")->getContent();
        $depth = 0;
        preg_match_all('/<(\/?)form\b/', $html, $tags);
        foreach ($tags[1] as $close) {
            $depth += $close ? -1 : 1;
            $this->assertLessThanOrEqual(1, $depth);
        }
    }

    public function test_foto_menu(): void
    {
        Storage::fake('public');
        $m = $this->menu();
        $this->actingAs($this->user('admin'));
        $this->put("/admin/menu/{$m->id}", $this->menuPayload($m, ['images' => [UploadedFile::fake()->create('shell.php', 5)]]))->assertSessionHasErrors();
        $this->put("/admin/menu/{$m->id}", $this->menuPayload($m, ['images' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.jpg')]]))->assertSessionHasNoErrors();
        [$a, $b] = $m->images()->get();
        $this->assertTrue($a->is_primary);
        $this->delete("/admin/menu/{$m->id}/images/{$a->id}");
        $this->assertTrue($b->fresh()->is_primary);
        $this->assertNotNull($m->fresh());
    }

    public function test_varian_label_dan_riwayat_stok_dari_form_menu(): void
    {
        $m = $this->menu('Cappuccino');
        $this->actingAs($this->user('admin'))->put("/admin/menu/{$m->id}", $this->menuPayload($m, [
            'stock_qty' => 55, 'labels' => [''], 'variants_present' => 1, 'variants' => [['name' => 'Suhu', 'options' => 'Panas, Dingin, '], ['name' => '', 'options' => '']],
        ]))->assertSessionHasNoErrors();
        $m->refresh();
        $this->assertSame([], $m->labels);
        $this->assertSame([['name' => 'Suhu', 'options' => ['Panas', 'Dingin']]], $m->variants);
        $this->assertSame([40, 15, 55], StockHistory::first()->only(['qty_before', 'qty_change', 'qty_after']) ? array_values(StockHistory::first()->only(['qty_before', 'qty_change', 'qty_after'])) : []);
    }

    public function test_data_yang_punya_riwayat_tidak_bisa_dihapus(): void
    {
        $m = $this->menu();
        $this->order([['menu_item_id' => $m->id, 'quantity' => 1]]);
        $o = Order::first();
        $this->actingAs($this->user('kasir'))->patch("/kasir/orders/{$o->id}/confirm");
        $this->actingAs($this->user('admin'));
        foreach (["/admin/menu/{$m->id}", "/admin/categories/{$m->category_id}", "/admin/tables/{$o->table_id}", "/admin/users/{$this->user('kasir')->id}"] as $url) {
            $this->delete($url)->assertSessionHas('error');
        }
        $this->assertNotNull($m->fresh());
        $this->delete('/admin/menu/' . $this->menu('Tiramisu')->id)->assertSessionHas('success');
    }

    public function test_qr_png_tanpa_imagick(): void
    {
        $r = $this->actingAs($this->user('admin'))->get('/admin/tables/' . Table::first()->id . '/qr')->assertOk();
        $this->assertSame(IMAGETYPE_PNG, getimagesizefromstring($r->getContent())[2]);
    }

    public function test_notifikasi_per_peran(): void
    {
        $this->order([['menu_item_id' => $this->menu()->id, 'quantity' => 1]], 'qris');
        $o = Order::first();
        $paid = '/table/' . Table::first()->qr_token . "/order/{$o->id}/paid";
        $this->post($paid);
        $this->post($paid);
        $this->assertSame(2, Notification::count());
        $this->actingAs($this->user('admin'))->getJson('/notifications')->assertJson(['unread' => 0]);
        $this->actingAs($this->user('kasir'))->getJson('/notifications')->assertJson(['unread' => 2]);
        $this->postJson('/notifications/read')->assertOk();
        $this->getJson('/notifications')->assertJson(['unread' => 0]);
    }
}
