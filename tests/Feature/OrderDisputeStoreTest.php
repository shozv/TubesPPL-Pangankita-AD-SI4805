<?php

namespace Tests\Feature;

use App\Exceptions\ReviewDisputeException;
use App\Models\Dispute;
use App\Models\Merchant;
use App\Models\Order;
use App\Models\User;
use App\Services\DisputeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Pengujian Commit 4 PBI-12 — Alur Pengajuan Dispute/Komplain Pembeli (Service, Controller, Route).
 */
class OrderDisputeStoreTest extends TestCase
{
    use RefreshDatabase;

    private User $buyer;

    private User $otherBuyer;

    private User $merchantUser;

    private User $admin;

    private Merchant $merchant;

    private Merchant $otherMerchant;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(DisputeService::EVIDENCE_DISK);

        $this->buyer = User::factory()->create(['role' => User::ROLE_BUYER]);
        $this->otherBuyer = User::factory()->create(['role' => User::ROLE_BUYER]);
        $this->merchantUser = User::factory()->create(['role' => User::ROLE_MERCHANT]);
        $this->admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->merchant = Merchant::create([
            'user_id' => $this->merchantUser->id,
            'store_name' => 'Toko Pangan Sejahtera',
            'address' => 'Jl. Merdeka No. 21',
            'city' => 'Bandung',
            'district' => 'Sumur Bandung',
            'verification_status' => Merchant::STATUS_VERIFIED,
        ]);

        $otherMerchantUser = User::factory()->create(['role' => User::ROLE_MERCHANT]);
        $this->otherMerchant = Merchant::create([
            'user_id' => $otherMerchantUser->id,
            'store_name' => 'Toko Lain',
            'address' => 'Jl. Dago No. 3',
            'city' => 'Bandung',
            'district' => 'Coblong',
            'verification_status' => Merchant::STATUS_VERIFIED,
        ]);
    }

    private function createOrder(string $status = Order::STATUS_COMPLETED, ?User $owner = null): Order
    {
        return Order::create([
            'user_id' => ($owner ?? $this->buyer)->id,
            'merchant_id' => $this->merchant->id,
            'status' => $status,
            'completed_at' => $status === Order::STATUS_COMPLETED ? Carbon::now('Asia/Jakarta') : null,
        ]);
    }

    public function test_pembeli_pemilik_order_completed_berhasil_mengajukan_dispute_tanpa_bukti_via_web(): void
    {
        $order = $this->createOrder(Order::STATUS_COMPLETED);

        $response = $this->actingAs($this->buyer)
            ->post(route('orders.dispute.store', $order), [
                'reason' => '  Produk tidak sesuai pesanan  ',
                'description' => '   ',
            ]);

        $response->assertRedirect(route('orders.show', $order))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('disputes', [
            'order_id' => $order->id,
            'user_id' => $this->buyer->id,
            'merchant_id' => $this->merchant->id,
            'reason' => 'Produk tidak sesuai pesanan',
            'description' => null,
            'evidence_path' => null,
            'status' => Dispute::STATUS_OPEN,
        ]);

        $this->assertSame([], Storage::disk(DisputeService::EVIDENCE_DISK)->allFiles());
    }

    public function test_pembeli_pemilik_order_completed_berhasil_mengajukan_dispute_dengan_bukti_via_json_dan_abaikan_spoofing(): void
    {
        $order = $this->createOrder(Order::STATUS_COMPLETED);
        $evidence = UploadedFile::fake()->create('bukti-rusak.jpg', 320, 'image/jpeg');

        $response = $this->actingAs($this->buyer)
            ->post(route('orders.dispute.store', $order), [
                'reason' => 'Kemasan bocor dan produk rusak',
                'description' => '  Botol susu pecah dan bocor saat diperiksa di lokasi.  ',
                'evidence' => $evidence,
                // Input sensitif yang disisipkan klien wajib diabaikan oleh server.
                'user_id' => $this->otherBuyer->id,
                'merchant_id' => $this->otherMerchant->id,
                'status' => Dispute::STATUS_RESOLVED,
                'admin_note' => 'Disetujui sepihak',
            ], ['Accept' => 'application/json']);

        $response->assertCreated()
            ->assertJsonPath('dispute.order_id', $order->id)
            ->assertJsonPath('dispute.user_id', $this->buyer->id)
            ->assertJsonPath('dispute.merchant_id', $this->merchant->id)
            ->assertJsonPath('dispute.reason', 'Kemasan bocor dan produk rusak')
            ->assertJsonPath('dispute.description', 'Botol susu pecah dan bocor saat diperiksa di lokasi.')
            ->assertJsonPath('dispute.status', Dispute::STATUS_OPEN);

        $savedDispute = Dispute::where('order_id', $order->id)->firstOrFail();

        $this->assertNotNull($savedDispute->evidence_path);
        $this->assertStringStartsWith(DisputeService::EVIDENCE_DIRECTORY.'/', $savedDispute->evidence_path);
        $this->assertNull($savedDispute->admin_note);
        $this->assertNull($savedDispute->resolved_at);
        $this->assertNull($savedDispute->resolved_by);

        Storage::disk(DisputeService::EVIDENCE_DISK)->assertExists($savedDispute->evidence_path);
    }

    public function test_bukan_pemilik_order_ditolak_403_dan_tidak_menyimpan_file_bukti(): void
    {
        $order = $this->createOrder(Order::STATUS_COMPLETED);

        $this->actingAs($this->otherBuyer)
            ->post(route('orders.dispute.store', $order), [
                'reason' => 'Coba komplain pesanan orang lain',
                'evidence' => UploadedFile::fake()->create('bukti.jpg', 100, 'image/jpeg'),
            ], ['Accept' => 'application/json'])
            ->assertForbidden();

        $this->actingAs($this->otherBuyer)
            ->post(route('orders.dispute.store', $order), [
                'reason' => 'Coba komplain lewat web',
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('disputes', 0);
        $this->assertSame([], Storage::disk(DisputeService::EVIDENCE_DISK)->allFiles());
    }

    public function test_tamu_merchant_dan_admin_tidak_dapat_mengakses_endpoint_ajukan_dispute(): void
    {
        $order = $this->createOrder(Order::STATUS_COMPLETED);

        $this->post(route('orders.dispute.store', $order), ['reason' => 'Barang rusak'])
            ->assertRedirect(route('login'));

        $this->postJson(route('orders.dispute.store', $order), ['reason' => 'Barang rusak'])
            ->assertUnauthorized();

        $this->actingAs($this->merchantUser)
            ->postJson(route('orders.dispute.store', $order), ['reason' => 'Barang rusak'])
            ->assertForbidden();

        $this->actingAs($this->admin)
            ->postJson(route('orders.dispute.store', $order), ['reason' => 'Barang rusak'])
            ->assertForbidden();

        $this->assertDatabaseCount('disputes', 0);
    }

    #[DataProvider('nonCompletedOrderStatuses')]
    public function test_order_belum_completed_ditolak_422_saat_mengajukan_dispute(string $status): void
    {
        $order = $this->createOrder($status);

        $this->actingAs($this->buyer)
            ->post(route('orders.dispute.store', $order), [
                'reason' => 'Belum selesai sudah komplain',
                'evidence' => UploadedFile::fake()->create('bukti.png', 150, 'image/png'),
            ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['order']);

        $this->assertDatabaseCount('disputes', 0);
        $this->assertSame([], Storage::disk(DisputeService::EVIDENCE_DISK)->allFiles());
    }

    /** @return array<string, array{0: string}> */
    public static function nonCompletedOrderStatuses(): array
    {
        return [
            'pending_payment' => [Order::STATUS_PENDING_PAYMENT],
            'paid' => [Order::STATUS_PAID],
            'cancelled' => [Order::STATUS_CANCELLED],
            'disputed' => [Order::STATUS_DISPUTED],
        ];
    }

    public function test_duplikasi_dispute_pada_order_yang_sama_ditolak_422_tanpa_menyimpan_file_kedua(): void
    {
        $order = $this->createOrder(Order::STATUS_COMPLETED);

        $this->actingAs($this->buyer)
            ->post(route('orders.dispute.store', $order), [
                'reason' => 'Pengajuan pertama',
                'evidence' => UploadedFile::fake()->create('bukti-1.jpg', 200, 'image/jpeg'),
            ], ['Accept' => 'application/json'])
            ->assertCreated();

        $this->actingAs($this->buyer)
            ->post(route('orders.dispute.store', $order), [
                'reason' => 'Pengajuan kedua yang harus ditolak',
                'evidence' => UploadedFile::fake()->create('bukti-2.jpg', 200, 'image/jpeg'),
            ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['order']);

        $this->assertDatabaseCount('disputes', 1);
        $this->assertDatabaseHas('disputes', [
            'order_id' => $order->id,
            'reason' => 'Pengajuan pertama',
            'status' => Dispute::STATUS_OPEN,
        ]);
        $this->assertCount(1, Storage::disk(DisputeService::EVIDENCE_DISK)->allFiles());
    }

    public function test_dispute_service_menegakkan_kelayakan_dan_mencegah_duplikasi_secara_langsung(): void
    {
        $service = app(DisputeService::class);
        $completedOrder = $this->createOrder(Order::STATUS_COMPLETED);
        $paidOrder = $this->createOrder(Order::STATUS_PAID);

        // Bukan pemilik -> 403
        try {
            $service->submitDispute(
                $completedOrder,
                $this->otherBuyer,
                'Komplain ilegal',
                null,
                UploadedFile::fake()->create('ilegal.jpg', 100, 'image/jpeg')
            );
            $this->fail('Seharusnya menolak bukan pemilik order.');
        } catch (ReviewDisputeException $e) {
            $this->assertSame(ReviewDisputeException::NOT_ORDER_OWNER, $e->errorCode());
            $this->assertSame(403, $e->statusCode());
        }

        // Order belum completed -> 422
        try {
            $service->submitDispute($paidOrder, $this->buyer, 'Belum selesai');
            $this->fail('Seharusnya menolak order belum completed.');
        } catch (ReviewDisputeException $e) {
            $this->assertSame(ReviewDisputeException::ORDER_NOT_COMPLETED, $e->errorCode());
            $this->assertSame(422, $e->statusCode());
        }

        $this->assertSame([], Storage::disk(DisputeService::EVIDENCE_DISK)->allFiles());

        // Simpan valid dengan bukti
        $saved = $service->submitDispute(
            $completedOrder,
            $this->buyer,
            '  Produk basi saat diterima  ',
            '  Aroma tidak layak konsumsi.  ',
            UploadedFile::fake()->create('valid.webp', 180, 'image/webp')
        );

        $this->assertInstanceOf(Dispute::class, $saved);
        $this->assertSame($completedOrder->id, $saved->order_id);
        $this->assertSame($this->buyer->id, $saved->user_id);
        $this->assertSame($this->merchant->id, $saved->merchant_id);
        $this->assertSame('Produk basi saat diterima', $saved->reason);
        $this->assertSame('Aroma tidak layak konsumsi.', $saved->description);
        $this->assertSame(Dispute::STATUS_OPEN, $saved->status);
        $this->assertNotNull($saved->evidence_path);
        Storage::disk(DisputeService::EVIDENCE_DISK)->assertExists($saved->evidence_path);

        // Duplikasi via service langsung -> 422 dan tidak meninggalkan file yatim
        try {
            $service->submitDispute(
                $completedOrder,
                $this->buyer,
                'Duplikat',
                null,
                UploadedFile::fake()->create('duplikat.jpg', 100, 'image/jpeg')
            );
            $this->fail('Seharusnya menolak duplikasi dispute.');
        } catch (ReviewDisputeException $e) {
            $this->assertSame(ReviewDisputeException::DISPUTE_ALREADY_EXISTS, $e->errorCode());
            $this->assertSame(422, $e->statusCode());
        }

        $this->assertCount(1, Storage::disk(DisputeService::EVIDENCE_DISK)->allFiles());
    }
}
