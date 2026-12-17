<?php

namespace Tests\Feature;

use App\Jobs\RefreshBatchStatuses;
use App\Models\Batch;
use App\Models\Category;
use App\Models\Merchant;
use App\Models\Notification;
use App\Models\Product;
use App\Models\User;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Bus;
use Tests\TestCase;

/**
 * PBI-03 — notifikasi peringatan dini kedaluwarsa.
 */
class ExpiryNotificationTest extends TestCase
{
    use RefreshDatabase;

    private User $merchantUser;

    private Merchant $merchant;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->merchantUser = User::factory()->create(['role' => User::ROLE_MERCHANT]);

        $this->merchant = Merchant::create([
            'user_id' => $this->merchantUser->id,
            'store_name' => 'Toko Notif',
            'address' => 'Jl. Uji 3',
            'city' => 'Bandung',
            'district' => 'Coblong',
            'verification_status' => Merchant::STATUS_VERIFIED,
            'verified_at' => Carbon::now(),
        ]);

        $this->product = Product::create([
            'merchant_id' => $this->merchant->id,
            'category_id' => Category::create(['name' => 'Bakery'])->id,
            'name' => 'Roti Notif',
            'unit' => 'pack',
            'weight_kg_per_unit' => 0.4,
        ]);
    }

    private function batch(string $lot, int $daysLeft, float $qty = 10, string $status = 'normal'): Batch
    {
        return Batch::create([
            'product_id' => $this->product->id,
            'lot_number' => $lot,
            'qty_available' => $qty,
            'cost_price' => 8000,
            'normal_price' => 12000,
            'expiry_date' => Carbon::today()->addDays($daysLeft),
            'status' => $status,
        ]);
    }

    public function test_command_melempar_pekerjaan_ke_queue(): void
    {
        Bus::fake();

        $this->artisan('batches:refresh-status')->assertSuccessful();

        Bus::assertDispatched(RefreshBatchStatuses::class);
    }

    public function test_command_sync_menyegarkan_status_batch(): void
    {
        $aman = $this->batch('LOT-AMAN', 20, 10, 'critical');
        $warning = $this->batch('LOT-WARNING', 5, 10, 'normal');
        $critical = $this->batch('LOT-KRITIS', 2, 10, 'normal');
        $lewat = $this->batch('LOT-LEWAT', -2, 10, 'normal');

        $this->artisan('batches:refresh-status --sync')->assertSuccessful();

        $this->assertSame('normal', $aman->fresh()->status);
        $this->assertSame('warning', $warning->fresh()->status);
        $this->assertSame('critical', $critical->fresh()->status);
        $this->assertSame('expired', $lewat->fresh()->status);
    }

    public function test_batch_habis_ditandai_sold(): void
    {
        $habis = $this->batch('LOT-HABIS', 10, 0, 'normal');

        $this->artisan('batches:refresh-status --sync')->assertSuccessful();

        $this->assertSame('sold', $habis->fresh()->status);
    }

    public function test_batch_sold_tetap_sold_setelah_lewat_tanggal(): void
    {
        $terjual = $this->batch('LOT-TERJUAL', -1, 0, 'sold');

        $this->artisan('batches:refresh-status --sync')->assertSuccessful();

        $this->assertSame('sold', $terjual->fresh()->status);
    }

    public function test_batch_tanpa_stok_tidak_mendapat_notifikasi(): void
    {
        $this->batch('LOT-SOLD', 3, 0, 'sold');
        $this->batch('LOT-BARU-HABIS', 3, 0, 'critical');

        $this->artisan('batches:refresh-status --sync')->assertSuccessful();

        $this->assertSame(0, Notification::count());
    }

    public function test_notifikasi_dibuat_tepat_pada_h7_h3_h1(): void
    {
        $this->batch('LOT-H7', 7);
        $this->batch('LOT-H3', 3);
        $this->batch('LOT-H1', 1);
        $this->batch('LOT-H6', 6);
        $this->batch('LOT-H2', 2);
        $this->batch('LOT-H10', 10);

        $this->artisan('batches:refresh-status --sync')->assertSuccessful();

        $this->assertSame(3, Notification::count());
        $this->assertDatabaseHas('notifications', ['type' => 'expiry_h7', 'user_id' => $this->merchantUser->id]);
        $this->assertDatabaseHas('notifications', ['type' => 'expiry_h3']);
        $this->assertDatabaseHas('notifications', ['type' => 'expiry_h1']);
    }

    public function test_notifikasi_tidak_dobel_walau_command_dijalankan_berkali(): void
    {
        $this->batch('LOT-H7', 7);

        $this->artisan('batches:refresh-status --sync')->assertSuccessful();
        $this->artisan('batches:refresh-status --sync')->assertSuccessful();
        $this->artisan('batches:refresh-status --sync')->assertSuccessful();

        $this->assertSame(1, Notification::count());
    }

    public function test_batch_kedaluwarsa_tidak_mendapat_notifikasi_baru(): void
    {
        $this->batch('LOT-LEWAT', -1);

        $this->artisan('batches:refresh-status --sync')->assertSuccessful();

        $this->assertSame(0, Notification::count());
    }

    public function test_notifikasi_menyimpan_batch_user_type_dan_is_read(): void
    {
        $batch = $this->batch('LOT-H3', 3);

        $this->artisan('batches:refresh-status --sync')->assertSuccessful();

        $notification = Notification::firstOrFail();
        $this->assertSame($this->merchantUser->id, $notification->user_id);
        $this->assertSame($batch->id, $notification->batch_id);
        $this->assertSame('expiry_h3', $notification->type);
        $this->assertFalse($notification->is_read);
        $this->assertStringContainsString('H-3', $notification->title);
    }

    public function test_merchant_bisa_menandai_notifikasi_dibaca(): void
    {
        $this->batch('LOT-H1', 1);
        $this->artisan('batches:refresh-status --sync')->assertSuccessful();

        $notification = Notification::firstOrFail();

        $this->actingAs($this->merchantUser)
            ->postJson("/notifikasi/{$notification->id}/baca")
            ->assertOk()
            ->assertJson(['is_read' => true]);

        $this->assertTrue($notification->fresh()->is_read);
    }

    public function test_merchant_bisa_menandai_semua_dibaca(): void
    {
        $this->batch('LOT-H7', 7);
        $this->batch('LOT-H3', 3);
        $this->artisan('batches:refresh-status --sync')->assertSuccessful();

        $this->actingAs($this->merchantUser)
            ->postJson('/notifikasi/baca-semua')
            ->assertOk()
            ->assertJson(['marked' => 2]);

        $this->assertSame(0, Notification::where('is_read', false)->count());
    }

    public function test_daftar_notifikasi_menampilkan_jumlah_belum_dibaca(): void
    {
        $this->batch('LOT-H7', 7);
        $this->artisan('batches:refresh-status --sync')->assertSuccessful();

        $this->actingAs($this->merchantUser)
            ->getJson('/notifikasi')
            ->assertOk()
            ->assertJsonPath('unread', 1)
            ->assertJsonCount(1, 'notifications');
    }

    public function test_notifikasi_orang_lain_tidak_bisa_ditandai(): void
    {
        $this->batch('LOT-H1', 1);
        $this->artisan('batches:refresh-status --sync')->assertSuccessful();

        $notification = Notification::firstOrFail();
        $buyer = User::factory()->create(['role' => User::ROLE_BUYER]);

        $this->actingAs($buyer)
            ->postJson("/notifikasi/{$notification->id}/baca")
            ->assertNotFound();

        $this->assertFalse($notification->fresh()->is_read);
    }

    public function test_tamu_tidak_bisa_membuka_notifikasi(): void
    {
        $this->getJson('/notifikasi')->assertUnauthorized();
    }

    public function test_scheduler_terdaftar_setiap_hari(): void
    {
        $events = collect(app(Schedule::class)->events());

        $event = $events->first(fn ($e) => str_contains($e->command, 'batches:refresh-status'));

        $this->assertNotNull($event, 'Command batches:refresh-status belum terjadwal.');
        $this->assertSame('5 0 * * *', $event->expression);
        $this->assertSame('Asia/Jakarta', $event->timezone);
    }

    public function test_halaman_notifikasi_bisa_dibuka_merchant_dan_menampilkan_view(): void
    {
        $this->batch('LOT-H3', 3);
        $this->artisan('batches:refresh-status --sync')->assertSuccessful();

        $this->actingAs($this->merchantUser)
            ->get('/notifikasi')
            ->assertOk()
            ->assertViewIs('merchant.notifications.index')
            ->assertSee('Notifikasi Kedaluwarsa')
            ->assertSee('LOT-H3')
            ->assertSee('H-3');
    }

    public function test_pembeli_melihat_menu_dan_notifikasi_pembatalan_pesanannya(): void
    {
        $buyer = User::factory()->create(['role' => User::ROLE_BUYER]);
        Notification::create([
            'user_id' => $buyer->id,
            'type' => 'order_cancelled_1',
            'title' => 'Pesanan Dibatalkan Otomatis',
            'body' => 'Pesanan PK-1 dibatalkan karena batas waktu pembayaran habis.',
        ]);

        $this->actingAs($buyer)->get('/katalog-clearance')
            ->assertOk()
            ->assertSee(route('notifications.index'), false)
            ->assertSee('1 belum dibaca', false);

        $this->actingAs($buyer)->get('/notifikasi')
            ->assertOk()
            ->assertSee('Kabar tentang pesanan Anda')
            ->assertSee('Pesanan dibatalkan')
            ->assertSee('Lihat pesanan')
            ->assertDontSee('Cek di Inventaris')
            ->assertDontSee('order_cancelled_1');
    }

    /**
     * Batch yang diinput setelah jadwal harian 00:05 tetap harus mendapat peringatan hari itu.
     * Partisi sisa hari: tepat di ambang (7, 3, 1) dan di luar ambang (0, 2, 4, 8).
     */
    public function test_batch_baru_tepat_di_ambang_langsung_mendapat_notifikasi(): void
    {
        $harapan = [0 => null, 1 => 'expiry_h1', 2 => null, 3 => 'expiry_h3', 4 => null, 7 => 'expiry_h7', 8 => null];

        foreach ($harapan as $sisaHari => $type) {
            $this->actingAs($this->merchantUser)->post('/merchant/inventaris', [
                'product_id' => $this->product->id,
                'qty_available' => 5,
                'cost_price' => 8000,
                'normal_price' => 12000,
                'expiry_date' => Carbon::today()->addDays($sisaHari)->toDateString(),
            ])->assertSessionHasNoErrors();

            $batch = Batch::latest('id')->first();
            $this->assertSame($type ? [$type] : [], Notification::where('batch_id', $batch->id)->pluck('type')->all(), "H-{$sisaHari}");
        }

        // Jadwal harian sesudahnya tidak membuat notifikasi ganda.
        $this->artisan('batches:refresh-status')->assertSuccessful();
        $this->assertSame(3, Notification::count());
    }

    public function test_tanggal_batch_diubah_ke_ambang_langsung_mendapat_notifikasi(): void
    {
        $batch = $this->batch('LOT-UBAH', 20);

        $this->actingAs($this->merchantUser)->put("/merchant/inventaris/{$batch->id}", [
            'qty_available' => 10,
            'cost_price' => 8000,
            'normal_price' => 12000,
            'expiry_date' => Carbon::today()->addDays(3)->toDateString(),
        ])->assertSessionHasNoErrors();

        $this->assertSame(['expiry_h3'], Notification::where('batch_id', $batch->id)->pluck('type')->all());
    }
}
