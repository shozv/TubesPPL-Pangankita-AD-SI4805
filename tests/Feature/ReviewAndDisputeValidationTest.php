<?php

namespace Tests\Feature;

use App\Exceptions\ReviewDisputeException;
use App\Http\Requests\StoreDisputeRequest;
use App\Http\Requests\StoreReviewRequest;
use App\Models\Dispute;
use App\Models\Merchant;
use App\Models\Order;
use App\Models\Review;
use App\Models\User;
use App\Services\ReviewDisputeEligibilityService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Pengujian Commit 2 Tahap 1 PBI-12 — Aturan Validasi dan Kelayakan Ulasan & Dispute.
 */
class ReviewAndDisputeValidationTest extends TestCase
{
    use RefreshDatabase;

    private ReviewDisputeEligibilityService $eligibilityService;

    private User $buyer;

    private User $otherBuyer;

    private User $merchantUser;

    private Merchant $merchant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->eligibilityService = new ReviewDisputeEligibilityService;

        $this->buyer = User::factory()->create(['role' => User::ROLE_BUYER]);
        $this->otherBuyer = User::factory()->create(['role' => User::ROLE_BUYER]);
        $this->merchantUser = User::factory()->create(['role' => User::ROLE_MERCHANT]);

        $this->merchant = Merchant::create([
            'user_id' => $this->merchantUser->id,
            'store_name' => 'Toko Pangan Layak',
            'address' => 'Jl. Asia Afrika No. 88',
            'city' => 'Bandung',
            'district' => 'Sumur Bandung',
            'verification_status' => Merchant::STATUS_VERIFIED,
        ]);

        // Rute uji lokal khusus test untuk memverifikasi siklus penuh FormRequest tanpa menambah route produksi.
        Route::middleware(['web', 'auth'])->group(function (): void {
            Route::post('/_test/pbi-12/orders/{order}/review', function (StoreReviewRequest $request, Order $order) {
                return response()->json([
                    'order_id' => $order->id,
                    'validated' => $request->validated(),
                ]);
            });

            Route::post('/_test/pbi-12/orders/{order}/dispute', function (StoreDisputeRequest $request, Order $order) {
                return response()->json([
                    'order_id' => $order->id,
                    'validated' => [
                        'reason' => $request->validated('reason'),
                        'description' => $request->validated('description'),
                        'has_evidence' => $request->hasFile('evidence'),
                    ],
                ]);
            });
        });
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

    // ── Eligibility Service & Order Model Helpers ─────────────────────────────

    public function test_order_completed_milik_pembeli_layak_diulas_dan_diajukan_dispute(): void
    {
        $order = $this->createOrder(Order::STATUS_COMPLETED);

        $this->assertTrue($order->isOwnedBy($this->buyer));
        $this->assertTrue($order->canBeReviewedBy($this->buyer));
        $this->assertTrue($order->canBeDisputedBy($this->buyer));
        $this->assertTrue($this->eligibilityService->canReview($order, $this->buyer));
        $this->assertTrue($this->eligibilityService->canDispute($order, $this->buyer));

        $this->eligibilityService->ensureCanReview($order, $this->buyer);
        $this->eligibilityService->ensureCanDispute($order, $this->buyer);
    }

    public function test_bukan_pemilik_order_ditolak_saat_cek_kelayakan_review_dan_dispute(): void
    {
        $order = $this->createOrder(Order::STATUS_COMPLETED);

        $this->assertFalse($order->canBeReviewedBy($this->otherBuyer));
        $this->assertFalse($order->canBeDisputedBy($this->otherBuyer));
        $this->assertFalse($this->eligibilityService->canReview($order, $this->otherBuyer));
        $this->assertFalse($this->eligibilityService->canDispute($order, $this->merchantUser));

        try {
            $this->eligibilityService->ensureCanReview($order, $this->otherBuyer);
            $this->fail('Seharusnya melempar ReviewDisputeException untuk bukan pemilik order.');
        } catch (ReviewDisputeException $e) {
            $this->assertSame(ReviewDisputeException::NOT_ORDER_OWNER, $e->errorCode());
            $this->assertSame(403, $e->statusCode());
        }

        try {
            $this->eligibilityService->ensureCanDispute($order, $this->otherBuyer);
            $this->fail('Seharusnya melempar ReviewDisputeException untuk bukan pemilik order.');
        } catch (ReviewDisputeException $e) {
            $this->assertSame(ReviewDisputeException::NOT_ORDER_OWNER, $e->errorCode());
            $this->assertSame(403, $e->statusCode());
        }
    }

    #[DataProvider('nonCompletedOrderStatuses')]
    public function test_order_selain_completed_ditolak_untuk_review_dan_dispute(string $status): void
    {
        $order = $this->createOrder($status);

        $this->assertFalse($order->canBeReviewedBy($this->buyer));
        $this->assertFalse($order->canBeDisputedBy($this->buyer));
        $this->assertFalse($this->eligibilityService->canReview($order, $this->buyer));
        $this->assertFalse($this->eligibilityService->canDispute($order, $this->buyer));

        try {
            $this->eligibilityService->ensureCanReview($order, $this->buyer);
            $this->fail("Seharusnya menolak ulasan untuk status {$status}.");
        } catch (ReviewDisputeException $e) {
            $this->assertSame(ReviewDisputeException::ORDER_NOT_COMPLETED, $e->errorCode());
            $this->assertSame(422, $e->statusCode());
        }

        try {
            $this->eligibilityService->ensureCanDispute($order, $this->buyer);
            $this->fail("Seharusnya menolak dispute untuk status {$status}.");
        } catch (ReviewDisputeException $e) {
            $this->assertSame(ReviewDisputeException::ORDER_NOT_COMPLETED, $e->errorCode());
            $this->assertSame(422, $e->statusCode());
        }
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

    public function test_duplikasi_review_ditolak_namun_order_tetap_bisa_diajukan_dispute(): void
    {
        $order = $this->createOrder(Order::STATUS_COMPLETED);

        Review::create([
            'order_id' => $order->id,
            'user_id' => $this->buyer->id,
            'merchant_id' => $this->merchant->id,
            'rating' => 4,
            'comment' => 'Awalnya terlihat baik.',
        ]);

        $this->assertFalse($order->canBeReviewedBy($this->buyer));
        $this->assertFalse($this->eligibilityService->canReview($order, $this->buyer));
        $this->assertTrue($order->canBeDisputedBy($this->buyer));
        $this->assertTrue($this->eligibilityService->canDispute($order, $this->buyer));

        try {
            $this->eligibilityService->ensureCanReview($order, $this->buyer);
            $this->fail('Seharusnya menolak duplikasi review.');
        } catch (ReviewDisputeException $e) {
            $this->assertSame(ReviewDisputeException::REVIEW_ALREADY_EXISTS, $e->errorCode());
            $this->assertSame(422, $e->statusCode());
        }
    }

    public function test_duplikasi_dispute_ditolak_baik_saat_completed_maupun_sudah_disputed(): void
    {
        $order = $this->createOrder(Order::STATUS_COMPLETED);

        Dispute::create([
            'order_id' => $order->id,
            'user_id' => $this->buyer->id,
            'merchant_id' => $this->merchant->id,
            'reason' => 'Produk rusak',
        ]);

        $this->assertFalse($order->canBeDisputedBy($this->buyer));
        $this->assertFalse($this->eligibilityService->canDispute($order, $this->buyer));

        try {
            $this->eligibilityService->ensureCanDispute($order, $this->buyer);
            $this->fail('Seharusnya menolak duplikasi dispute.');
        } catch (ReviewDisputeException $e) {
            $this->assertSame(ReviewDisputeException::DISPUTE_ALREADY_EXISTS, $e->errorCode());
            $this->assertSame(422, $e->statusCode());
        }

        // Walau status order sudah berubah ke disputed, pengecekan tetap melaporkan duplikasi dispute.
        $order->update(['status' => Order::STATUS_DISPUTED]);

        try {
            $this->eligibilityService->ensureCanDispute($order->fresh(), $this->buyer);
            $this->fail('Seharusnya tetap melaporkan DISPUTE_ALREADY_EXISTS.');
        } catch (ReviewDisputeException $e) {
            $this->assertSame(ReviewDisputeException::DISPUTE_ALREADY_EXISTS, $e->errorCode());
            $this->assertSame(422, $e->statusCode());
        }
    }

    // ── StoreReviewRequest ────────────────────────────────────────────────────

    public function test_store_review_request_menerima_payload_valid_dan_menormalkan_komentar_kosong(): void
    {
        $order = $this->createOrder(Order::STATUS_COMPLETED);

        $this->actingAs($this->buyer)
            ->postJson("/_test/pbi-12/orders/{$order->id}/review", [
                'rating' => Review::MAX_RATING,
                'comment' => '   Pangan segar dan sesuai deskripsi.   ',
            ])
            ->assertOk()
            ->assertJsonPath('validated.rating', 5)
            ->assertJsonPath('validated.comment', 'Pangan segar dan sesuai deskripsi.');

        $this->actingAs($this->buyer)
            ->postJson("/_test/pbi-12/orders/{$order->id}/review", [
                'rating' => Review::MIN_RATING,
                'comment' => '   ',
            ])
            ->assertOk()
            ->assertJsonPath('validated.rating', 1)
            ->assertJsonPath('validated.comment', null);
    }

    public function test_store_review_request_menolak_rating_dan_komentar_tidak_valid(): void
    {
        $order = $this->createOrder(Order::STATUS_COMPLETED);

        // Rating kosong
        $this->actingAs($this->buyer)
            ->postJson("/_test/pbi-12/orders/{$order->id}/review", [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['rating']);

        // Rating di bawah batas minimum (0) dan di atas maksimum (6)
        foreach ([0, 6, '4.5', 'bagus'] as $invalidRating) {
            $this->actingAs($this->buyer)
                ->postJson("/_test/pbi-12/orders/{$order->id}/review", [
                    'rating' => $invalidRating,
                ])
                ->assertUnprocessable()
                ->assertJsonValidationErrors(['rating']);
        }

        // Komentar melebihi batas panjang
        $this->actingAs($this->buyer)
            ->postJson("/_test/pbi-12/orders/{$order->id}/review", [
                'rating' => 5,
                'comment' => str_repeat('a', StoreReviewRequest::MAX_COMMENT_LENGTH + 1),
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['comment']);
    }

    public function test_store_review_request_menolak_bukan_pemilik_order_non_completed_dan_duplikasi(): void
    {
        $completedOrder = $this->createOrder(Order::STATUS_COMPLETED);
        $paidOrder = $this->createOrder(Order::STATUS_PAID);

        // Bukan pemilik -> 403
        $this->actingAs($this->otherBuyer)
            ->postJson("/_test/pbi-12/orders/{$completedOrder->id}/review", [
                'rating' => 5,
            ])
            ->assertForbidden();

        // Order belum completed -> 422 pada key order
        $this->actingAs($this->buyer)
            ->postJson("/_test/pbi-12/orders/{$paidOrder->id}/review", [
                'rating' => 5,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['order']);

        // Duplikasi ulasan -> 422 pada key order
        Review::create([
            'order_id' => $completedOrder->id,
            'user_id' => $this->buyer->id,
            'merchant_id' => $this->merchant->id,
            'rating' => 5,
        ]);

        $this->actingAs($this->buyer)
            ->postJson("/_test/pbi-12/orders/{$completedOrder->id}/review", [
                'rating' => 4,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['order']);
    }

    // ── StoreDisputeRequest ───────────────────────────────────────────────────

    public function test_store_dispute_request_menerima_payload_valid_dengan_dan_tanpa_bukti(): void
    {
        $order = $this->createOrder(Order::STATUS_COMPLETED);

        // Tanpa deskripsi & tanpa bukti foto
        $this->actingAs($this->buyer)
            ->postJson("/_test/pbi-12/orders/{$order->id}/dispute", [
                'reason' => '  Produk tidak sesuai pesanan  ',
                'description' => '   ',
            ])
            ->assertOk()
            ->assertJsonPath('validated.reason', 'Produk tidak sesuai pesanan')
            ->assertJsonPath('validated.description', null)
            ->assertJsonPath('validated.has_evidence', false);

        // Dengan deskripsi & bukti foto JPG valid
        $this->actingAs($this->buyer)
            ->post("/_test/pbi-12/orders/{$order->id}/dispute", [
                'reason' => 'Kemasan rusak saat diterima',
                'description' => 'Segel botol bocor ketika diperiksa setelah serah terima.',
                'evidence' => UploadedFile::fake()->create('bukti.jpg', 512, 'image/jpeg'),
            ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('validated.has_evidence', true);
    }

    public function test_store_dispute_request_menolak_alasan_deskripsi_dan_bukti_tidak_valid(): void
    {
        $order = $this->createOrder(Order::STATUS_COMPLETED);

        // Reason kosong / hanya spasi
        $this->actingAs($this->buyer)
            ->postJson("/_test/pbi-12/orders/{$order->id}/dispute", [
                'reason' => '    ',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['reason']);

        // Reason dan description melebihi batas
        $this->actingAs($this->buyer)
            ->postJson("/_test/pbi-12/orders/{$order->id}/dispute", [
                'reason' => str_repeat('r', StoreDisputeRequest::MAX_REASON_LENGTH + 1),
                'description' => str_repeat('d', StoreDisputeRequest::MAX_DESCRIPTION_LENGTH + 1),
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['reason', 'description']);

        // Format bukti bukan gambar yang diizinkan
        $this->actingAs($this->buyer)
            ->post("/_test/pbi-12/orders/{$order->id}/dispute", [
                'reason' => 'Barang rusak',
                'evidence' => UploadedFile::fake()->create('lampiran.pdf', 200, 'application/pdf'),
            ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['evidence']);

        // Ukuran bukti melebihi 5 MB (5120 KB)
        $this->actingAs($this->buyer)
            ->post("/_test/pbi-12/orders/{$order->id}/dispute", [
                'reason' => 'Barang rusak',
                'evidence' => UploadedFile::fake()->create('besar.jpg', StoreDisputeRequest::MAX_EVIDENCE_KB + 1, 'image/jpeg'),
            ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['evidence']);
    }

    public function test_store_dispute_request_menolak_bukan_pemilik_order_non_completed_dan_duplikasi(): void
    {
        $completedOrder = $this->createOrder(Order::STATUS_COMPLETED);
        $pendingOrder = $this->createOrder(Order::STATUS_PENDING_PAYMENT);

        // Bukan pemilik -> 403
        $this->actingAs($this->otherBuyer)
            ->postJson("/_test/pbi-12/orders/{$completedOrder->id}/dispute", [
                'reason' => 'Barang rusak',
            ])
            ->assertForbidden();

        // Order belum completed -> 422 pada key order
        $this->actingAs($this->buyer)
            ->postJson("/_test/pbi-12/orders/{$pendingOrder->id}/dispute", [
                'reason' => 'Barang rusak',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['order']);

        // Duplikasi dispute -> 422 pada key order
        Dispute::create([
            'order_id' => $completedOrder->id,
            'user_id' => $this->buyer->id,
            'merchant_id' => $this->merchant->id,
            'reason' => 'Barang rusak',
        ]);

        $this->actingAs($this->buyer)
            ->postJson("/_test/pbi-12/orders/{$completedOrder->id}/dispute", [
                'reason' => 'Ajukan ulang',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['order']);
    }
}
