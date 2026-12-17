<?php

namespace Tests\Feature;

use App\Exceptions\ReviewDisputeException;
use App\Models\Merchant;
use App\Models\Order;
use App\Models\Review;
use App\Models\User;
use App\Services\ReviewService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Pengujian Commit 3 PBI-12 — Alur Penyimpanan Ulasan Pembeli (Service, Controller, Route).
 */
class OrderReviewStoreTest extends TestCase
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

        $this->buyer = User::factory()->create(['role' => User::ROLE_BUYER]);
        $this->otherBuyer = User::factory()->create(['role' => User::ROLE_BUYER]);
        $this->merchantUser = User::factory()->create(['role' => User::ROLE_MERCHANT]);
        $this->admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->merchant = Merchant::create([
            'user_id' => $this->merchantUser->id,
            'store_name' => 'Toko Pangan Harmoni',
            'address' => 'Jl. Diponegoro No. 5',
            'city' => 'Bandung',
            'district' => 'Bandung Wetan',
            'verification_status' => Merchant::STATUS_VERIFIED,
        ]);

        $otherMerchantUser = User::factory()->create(['role' => User::ROLE_MERCHANT]);
        $this->otherMerchant = Merchant::create([
            'user_id' => $otherMerchantUser->id,
            'store_name' => 'Toko Lain',
            'address' => 'Jl. Riau No. 9',
            'city' => 'Bandung',
            'district' => 'Bandung Wetan',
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

    public function test_pembeli_pemilik_order_completed_berhasil_menyimpan_ulasan_via_web(): void
    {
        $order = $this->createOrder(Order::STATUS_COMPLETED);

        $response = $this->actingAs($this->buyer)
            ->post(route('orders.review.store', $order), [
                'rating' => 5,
                'comment' => '  Produk masih sangat segar dan pelayanan ramah.  ',
            ]);

        $response->assertRedirect(route('orders.show', $order))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('reviews', [
            'order_id' => $order->id,
            'user_id' => $this->buyer->id,
            'merchant_id' => $this->merchant->id,
            'rating' => 5,
            'comment' => 'Produk masih sangat segar dan pelayanan ramah.',
        ]);
    }

    public function test_pembeli_pemilik_order_completed_berhasil_menyimpan_ulasan_via_json_dan_abaikan_spoofing(): void
    {
        $order = $this->createOrder(Order::STATUS_COMPLETED);

        $response = $this->actingAs($this->buyer)
            ->postJson(route('orders.review.store', $order), [
                'rating' => 4,
                'comment' => '   ',
                // Field kepemilikan yang dicoba disisipkan klien harus diabaikan.
                'user_id' => $this->otherBuyer->id,
                'merchant_id' => $this->otherMerchant->id,
            ]);

        $response->assertCreated()
            ->assertJsonPath('review.order_id', $order->id)
            ->assertJsonPath('review.user_id', $this->buyer->id)
            ->assertJsonPath('review.merchant_id', $this->merchant->id)
            ->assertJsonPath('review.rating', 4)
            ->assertJsonPath('review.comment', null);

        $this->assertDatabaseHas('reviews', [
            'order_id' => $order->id,
            'user_id' => $this->buyer->id,
            'merchant_id' => $this->merchant->id,
            'rating' => 4,
            'comment' => null,
        ]);
    }

    public function test_bukan_pemilik_order_ditolak_403_saat_menyimpan_ulasan(): void
    {
        $order = $this->createOrder(Order::STATUS_COMPLETED);

        $this->actingAs($this->otherBuyer)
            ->postJson(route('orders.review.store', $order), [
                'rating' => 5,
                'comment' => 'Coba ulas pesanan orang lain.',
            ])
            ->assertForbidden();

        $this->actingAs($this->otherBuyer)
            ->post(route('orders.review.store', $order), [
                'rating' => 5,
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('reviews', 0);
    }

    public function test_tamu_merchant_dan_admin_tidak_dapat_mengakses_endpoint_simpan_ulasan(): void
    {
        $order = $this->createOrder(Order::STATUS_COMPLETED);

        $this->post(route('orders.review.store', $order), ['rating' => 5])
            ->assertRedirect(route('login'));

        $this->postJson(route('orders.review.store', $order), ['rating' => 5])
            ->assertUnauthorized();

        $this->actingAs($this->merchantUser)
            ->postJson(route('orders.review.store', $order), ['rating' => 5])
            ->assertForbidden();

        $this->actingAs($this->admin)
            ->postJson(route('orders.review.store', $order), ['rating' => 5])
            ->assertForbidden();

        $this->assertDatabaseCount('reviews', 0);
    }

    #[DataProvider('nonCompletedOrderStatuses')]
    public function test_order_belum_completed_ditolak_422_saat_menyimpan_ulasan(string $status): void
    {
        $order = $this->createOrder($status);

        $this->actingAs($this->buyer)
            ->postJson(route('orders.review.store', $order), [
                'rating' => 5,
                'comment' => 'Belum selesai diambil.',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['order']);

        $this->assertDatabaseCount('reviews', 0);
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

    public function test_duplikasi_ulasan_pada_order_yang_sama_ditolak_422(): void
    {
        $order = $this->createOrder(Order::STATUS_COMPLETED);

        $this->actingAs($this->buyer)
            ->postJson(route('orders.review.store', $order), [
                'rating' => 5,
                'comment' => 'Ulasan pertama.',
            ])
            ->assertCreated();

        $this->actingAs($this->buyer)
            ->postJson(route('orders.review.store', $order), [
                'rating' => 2,
                'comment' => 'Ulasan kedua yang harus ditolak.',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['order']);

        $this->assertDatabaseCount('reviews', 1);
        $this->assertDatabaseHas('reviews', [
            'order_id' => $order->id,
            'rating' => 5,
            'comment' => 'Ulasan pertama.',
        ]);
    }

    public function test_review_service_menegakkan_kelayakan_dan_mencegah_duplikasi_secara_langsung(): void
    {
        $service = app(ReviewService::class);
        $completedOrder = $this->createOrder(Order::STATUS_COMPLETED);
        $paidOrder = $this->createOrder(Order::STATUS_PAID);

        // Bukan pemilik -> 403
        try {
            $service->submitReview($completedOrder, $this->otherBuyer, 5);
            $this->fail('Seharusnya menolak bukan pemilik order.');
        } catch (ReviewDisputeException $e) {
            $this->assertSame(ReviewDisputeException::NOT_ORDER_OWNER, $e->errorCode());
            $this->assertSame(403, $e->statusCode());
        }

        // Order belum completed -> 422
        try {
            $service->submitReview($paidOrder, $this->buyer, 5);
            $this->fail('Seharusnya menolak order belum completed.');
        } catch (ReviewDisputeException $e) {
            $this->assertSame(ReviewDisputeException::ORDER_NOT_COMPLETED, $e->errorCode());
            $this->assertSame(422, $e->statusCode());
        }

        // Simpan valid
        $saved = $service->submitReview($completedOrder, $this->buyer, 5, '  Sangat memuaskan  ');
        $this->assertInstanceOf(Review::class, $saved);
        $this->assertSame($completedOrder->id, $saved->order_id);
        $this->assertSame($this->buyer->id, $saved->user_id);
        $this->assertSame($this->merchant->id, $saved->merchant_id);
        $this->assertSame(5, $saved->rating);
        $this->assertSame('Sangat memuaskan', $saved->comment);

        // Duplikasi via service langsung -> 422
        try {
            $service->submitReview($completedOrder, $this->buyer, 3, 'Ulasan ganda');
            $this->fail('Seharusnya menolak duplikasi ulasan.');
        } catch (ReviewDisputeException $e) {
            $this->assertSame(ReviewDisputeException::REVIEW_ALREADY_EXISTS, $e->errorCode());
            $this->assertSame(422, $e->statusCode());
        }
    }
}
