<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\Category;
use App\Models\Merchant;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class PublicCatalogProximityTest extends TestCase
{
    use RefreshDatabase;

    public function test_satu_katalog_untuk_tamu_dan_pembeli(): void
    {
        $this->get('/katalog')->assertNotFound();

        $this->get('/katalog-clearance?tab=kritis')->assertOk()
            ->assertSee('action="' . route('catalog.clearance') . '"', false)
            ->assertSee('Toko Terdekat')->assertSee('Rentang Diskon');

        $this->actingAs(User::factory()->create(['role' => User::ROLE_BUYER]))
            ->get('/dashboard')->assertRedirect(route('catalog.clearance'));
        $this->get('/katalog-clearance')->assertOk()->assertSee('Rentang Diskon')
            ->assertSee('Pesanan Saya')->assertDontSee('Katalog publik');
    }

    public function test_penjual_tetap_melihat_dashboard_sendiri_dan_tamu_diarahkan_login(): void
    {
        $this->get('/dashboard')->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create(['role' => 'merchant']))
            ->get('/dashboard')->assertOk()->assertViewIs('dashboard');
    }

    public function test_tombol_beli_mengikuti_peran(): void
    {
        $seller = User::factory()->create(['role' => 'merchant']);
        $merchant = Merchant::create(['user_id' => $seller->id, 'store_name' => 'Toko Uji', 'address' => 'Jl. Uji',
            'city' => 'Bandung', 'district' => 'Coblong', 'verification_status' => Merchant::STATUS_VERIFIED]);
        $product = Product::create(['merchant_id' => $merchant->id, 'category_id' => Category::create(['name' => 'Bakery'])->id,
            'name' => 'Roti Uji', 'unit' => 'pcs']);
        $batch = Batch::create(['product_id' => $product->id, 'lot_number' => 'LOT-UJI', 'qty_available' => 3, 'cost_price' => 1000,
            'normal_price' => 4000, 'clearance_price' => 2000, 'expiry_date' => Carbon::today('Asia/Jakarta')->addDays(2),
            'status' => Batch::STATUS_CLEARANCE]);
        $detail = route('catalog.clearance.show', $batch);

        $this->get('/katalog-clearance')->assertSee('Masuk untuk Membeli')->assertDontSee('+ Keranjang')->assertSee($detail);

        $this->actingAs(User::factory()->create(['role' => User::ROLE_BUYER]));
        $this->get('/katalog-clearance')->assertSee('+ Keranjang')->assertDontSee('Masuk untuk Membeli');
        $this->get($detail)->assertOk()->assertSee('Tambah ke Keranjang');

        $this->actingAs($seller);
        $this->get('/katalog-clearance')->assertDontSee('+ Keranjang')->assertDontSee('Masuk untuk Membeli')->assertSee($detail);
        $this->get($detail)->assertOk()->assertDontSee('Tambah ke Keranjang');
    }

    public function test_catalog_displays_active_clearance_batches_and_delists_expired(): void
    {
        $category = Category::create(['name' => 'Bakery']);
        $merchantUser = User::factory()->create(['role' => 'merchant']);
        $merchant = Merchant::create([
            'user_id' => $merchantUser->id,
            'store_name' => 'Toko Berkah',
            'address' => 'Jl. Dipatiukur No. 21',
            'city' => 'Bandung',
            'district' => 'Coblong',
            'latitude' => -6.8950000,
            'longitude' => 107.6190000,
            'verification_status' => 'verified',
        ]);

        $prodActive = Product::create([
            'merchant_id' => $merchant->id,
            'category_id' => $category->id,
            'name' => 'Roti Tawar Gandum',
            'unit' => 'pcs',
        ]);

        $prodExpired = Product::create([
            'merchant_id' => $merchant->id,
            'category_id' => $category->id,
            'name' => 'Roti Kedaluwarsa',
            'unit' => 'pcs',
        ]);

        // Batch aktif clearance
        Batch::create([
            'product_id' => $prodActive->id,
            'lot_number' => 'LOT-AKTIF',
            'qty_available' => 10,
            'cost_price' => 5000,
            'normal_price' => 10000,
            'clearance_price' => 6000,
            'expiry_date' => Carbon::today('Asia/Jakarta')->addDays(3),
            'status' => Batch::STATUS_CLEARANCE,
        ]);

        // Batch expired (SKNF-07 zero tolerance)
        Batch::create([
            'product_id' => $prodExpired->id,
            'lot_number' => 'LOT-EXPIRED',
            'qty_available' => 5,
            'cost_price' => 5000,
            'normal_price' => 10000,
            'clearance_price' => 4000,
            'expiry_date' => Carbon::today('Asia/Jakarta')->subDay(),
            'status' => Batch::STATUS_EXPIRED,
        ]);

        $response = $this->get('/katalog-clearance');

        $response->assertStatus(200);
        $response->assertSee('Roti Tawar Gandum');
        $response->assertDontSee('Roti Kedaluwarsa');
    }

    public function test_can_search_by_product_name_keyword(): void
    {
        $category = Category::create(['name' => 'Sayur & Buah']);
        $merchantUser = User::factory()->create(['role' => 'merchant']);
        $merchant = Merchant::create([
            'user_id' => $merchantUser->id,
            'store_name' => 'Pasar Segar',
            'address' => 'Jl. Cihampelas No. 88',
            'city' => 'Bandung',
            'district' => 'Coblong',
            'latitude' => -6.8850000,
            'longitude' => 107.6050000,
            'verification_status' => 'verified',
        ]);

        $p1 = Product::create(['merchant_id' => $merchant->id, 'category_id' => $category->id, 'name' => 'Bayam Hijau Segar', 'unit' => 'ikat']);
        $p2 = Product::create(['merchant_id' => $merchant->id, 'category_id' => $category->id, 'name' => 'Wortel Brastagi', 'unit' => 'kg']);

        Batch::create([
            'product_id' => $p1->id,
            'lot_number' => 'LOT-BYM',
            'qty_available' => 15,
            'cost_price' => 2000,
            'normal_price' => 5000,
            'clearance_price' => 3000,
            'expiry_date' => Carbon::today('Asia/Jakarta')->addDays(2),
            'status' => Batch::STATUS_CLEARANCE,
        ]);

        Batch::create([
            'product_id' => $p2->id,
            'lot_number' => 'LOT-WRT',
            'qty_available' => 10,
            'cost_price' => 5000,
            'normal_price' => 12000,
            'clearance_price' => 8000,
            'expiry_date' => Carbon::today('Asia/Jakarta')->addDays(4),
            'status' => Batch::STATUS_CLEARANCE,
        ]);

        $response = $this->get('/katalog-clearance?search=Bayam');

        $response->assertStatus(200);
        $response->assertSee('Bayam Hijau Segar');
        $response->assertDontSee('Wortel Brastagi');
    }

    public function test_can_filter_by_category(): void
    {
        $cat1 = Category::create(['name' => 'Bakery']);
        $cat2 = Category::create(['name' => 'Dairy']);

        $mUser = User::factory()->create(['role' => 'merchant']);
        $merchant = Merchant::create([
            'user_id' => $mUser->id,
            'store_name' => 'Toko Aneka',
            'address' => 'Jl. Dago No. 10',
            'city' => 'Bandung',
            'district' => 'Coblong',
            'verification_status' => 'verified',
        ]);

        $p1 = Product::create(['merchant_id' => $merchant->id, 'category_id' => $cat1->id, 'name' => 'Roti Sobek Coklat', 'unit' => 'pcs']);
        $p2 = Product::create(['merchant_id' => $merchant->id, 'category_id' => $cat2->id, 'name' => 'Susu Murni UHT', 'unit' => 'liter']);

        Batch::create([
            'product_id' => $p1->id,
            'lot_number' => 'LOT-ROTI',
            'qty_available' => 5,
            'cost_price' => 4000,
            'normal_price' => 10000,
            'clearance_price' => 6000,
            'expiry_date' => Carbon::today('Asia/Jakarta')->addDays(3),
            'status' => Batch::STATUS_CLEARANCE,
        ]);

        Batch::create([
            'product_id' => $p2->id,
            'lot_number' => 'LOT-SUSU',
            'qty_available' => 8,
            'cost_price' => 6000,
            'normal_price' => 15000,
            'clearance_price' => 9000,
            'expiry_date' => Carbon::today('Asia/Jakarta')->addDays(4),
            'status' => Batch::STATUS_CLEARANCE,
        ]);

        $response = $this->get("/katalog-clearance?category_id[]={$cat1->id}");

        $response->assertStatus(200);
        $response->assertSee('Roti Sobek Coklat');
        $response->assertDontSee('Susu Murni UHT');
    }

    public function test_can_sort_by_haversine_nearest_merchant(): void
    {
        $cat = Category::create(['name' => 'Umum']);

        // Toko Dekat: Koordinat Coblong (-6.8950, 107.6190)
        $mUserNear = User::factory()->create(['role' => 'merchant']);
        $nearMerchant = Merchant::create([
            'user_id' => $mUserNear->id,
            'store_name' => 'Toko Dekat Coblong',
            'address' => 'Jl. Dipatiukur',
            'city' => 'Bandung',
            'district' => 'Coblong',
            'latitude' => -6.8950000,
            'longitude' => 107.6190000,
            'verification_status' => 'verified',
        ]);

        // Toko Jauh: Koordinat Lembang (-6.8100, 107.6100)
        $mUserFar = User::factory()->create(['role' => 'merchant']);
        $farMerchant = Merchant::create([
            'user_id' => $mUserFar->id,
            'store_name' => 'Toko Jauh Lembang',
            'address' => 'Jl. Raya Lembang',
            'city' => 'Bandung Barat',
            'district' => 'Lembang',
            'latitude' => -6.8100000,
            'longitude' => 107.6100000,
            'verification_status' => 'verified',
        ]);

        $pNear = Product::create(['merchant_id' => $nearMerchant->id, 'category_id' => $cat->id, 'name' => 'Produk Dekat', 'unit' => 'pcs']);
        $pFar = Product::create(['merchant_id' => $farMerchant->id, 'category_id' => $cat->id, 'name' => 'Produk Jauh', 'unit' => 'pcs']);

        Batch::create([
            'product_id' => $pNear->id,
            'lot_number' => 'LOT-N',
            'qty_available' => 10,
            'cost_price' => 5000,
            'normal_price' => 10000,
            'clearance_price' => 7000,
            'expiry_date' => Carbon::today('Asia/Jakarta')->addDays(3),
            'status' => Batch::STATUS_CLEARANCE,
        ]);

        Batch::create([
            'product_id' => $pFar->id,
            'lot_number' => 'LOT-F',
            'qty_available' => 10,
            'cost_price' => 5000,
            'normal_price' => 10000,
            'clearance_price' => 7000,
            'expiry_date' => Carbon::today('Asia/Jakarta')->addDays(3),
            'status' => Batch::STATUS_CLEARANCE,
        ]);

        // Request dengan koordinat pembeli di sekitar Coblong
        $response = $this->get('/katalog-clearance?lat=-6.8957000&lng=107.6191000&sort=terdekat');

        $response->assertStatus(200);
        $batches = $response->viewData('batches');

        // Pastikan toko terdekat muncul pertama
        $this->assertEquals('Toko Dekat Coblong', $batches->first()->product->merchant->store_name);
    }

    public function test_unverified_merchants_are_excluded_from_catalog(): void
    {
        $category = Category::create(['name' => 'Bakery']);

        // Merchant terverifikasi
        $verifiedUser = User::factory()->create(['role' => 'merchant']);
        $verifiedMerchant = Merchant::create([
            'user_id' => $verifiedUser->id,
            'store_name' => 'Toko Terverifikasi',
            'address' => 'Jl. Sah No. 1',
            'city' => 'Bandung',
            'district' => 'Coblong',
            'verification_status' => Merchant::STATUS_VERIFIED,
        ]);
        $prodVerified = Product::create([
            'merchant_id' => $verifiedMerchant->id,
            'category_id' => $category->id,
            'name' => 'Produk Toko Terverifikasi',
            'unit' => 'pcs',
        ]);
        Batch::create([
            'product_id' => $prodVerified->id,
            'lot_number' => 'LOT-VERIFIED',
            'qty_available' => 5,
            'cost_price' => 2000,
            'normal_price' => 5000,
            'clearance_price' => 3000,
            'expiry_date' => Carbon::today('Asia/Jakarta')->addDays(3),
            'status' => Batch::STATUS_CLEARANCE,
        ]);

        // Merchant pending / belum diverifikasi
        $pendingUser = User::factory()->create(['role' => 'merchant']);
        $pendingMerchant = Merchant::create([
            'user_id' => $pendingUser->id,
            'store_name' => 'Toko Belum Diverifikasi',
            'address' => 'Jl. Pending No. 1',
            'city' => 'Bandung',
            'district' => 'Coblong',
            'verification_status' => 'pending',
        ]);
        $prodPending = Product::create([
            'merchant_id' => $pendingMerchant->id,
            'category_id' => $category->id,
            'name' => 'Produk Toko Pending',
            'unit' => 'pcs',
        ]);
        Batch::create([
            'product_id' => $prodPending->id,
            'lot_number' => 'LOT-PENDING',
            'qty_available' => 5,
            'cost_price' => 2000,
            'normal_price' => 5000,
            'clearance_price' => 3000,
            'expiry_date' => Carbon::today('Asia/Jakarta')->addDays(3),
            'status' => Batch::STATUS_CLEARANCE,
        ]);

        $response = $this->get('/katalog-clearance');

        $response->assertStatus(200);
        $response->assertSee('Produk Toko Terverifikasi');
        $response->assertDontSee('Produk Toko Pending');
        $response->assertDontSee('Toko Belum Diverifikasi');
    }

    public function test_invalid_location_inputs_fail_validation(): void
    {
        $response = $this->get('/katalog-clearance?lat=120&lng=200&radius=100');

        $response->assertSessionHasErrors(['lat', 'lng', 'radius']);
    }

    public function test_non_scalar_and_invalid_query_parameters_are_validated_without_server_error(): void
    {
        $invalidQueries = [
            '/katalog-clearance?search[]=a'       => 'search',
            '/katalog-clearance?q[]=a'            => 'q',
            '/katalog-clearance?diskon[]=a'       => 'diskon',
            '/katalog-clearance?tab[]=a'          => 'tab',
            '/katalog-clearance?sort[]=a'         => 'sort',
            '/katalog-clearance?page[]=a'         => 'page',
            '/katalog-clearance?category_id[]=ab' => 'category_id',
            '/katalog-clearance?category_id=ab'   => 'category_id',
        ];

        foreach ($invalidQueries as $url => $errorKey) {
            $response = $this->from('/katalog-clearance')->get($url);
            $response->assertRedirect('/katalog-clearance');
            $response->assertSessionHasErrors($errorKey);

            $this->getJson($url)->assertStatus(422)->assertJsonValidationErrors($errorKey);
        }
    }

    public function test_terdekat_tab_supports_gps_location_override_instead_of_default_bandung(): void
    {
        $cat = Category::create(['name' => 'Umum']);

        // Toko A di Coblong (dekat default Bandung -6.8957, 107.6191)
        $coblongMerchant = Merchant::create([
            'user_id'             => User::factory()->create(['role' => 'merchant'])->id,
            'store_name'          => 'Toko Coblong',
            'address'             => 'Jl. Coblong',
            'city'                => 'Bandung',
            'district'            => 'Coblong',
            'latitude'            => -6.8957000,
            'longitude'           => 107.6191000,
            'verification_status' => 'verified',
        ]);

        // Toko B di Jakarta (-6.2000, 106.8166)
        $jakartaMerchant = Merchant::create([
            'user_id'             => User::factory()->create(['role' => 'merchant'])->id,
            'store_name'          => 'Toko Jakarta',
            'address'             => 'Jl. Sudirman',
            'city'                => 'Jakarta',
            'district'            => 'Tanah Abang',
            'latitude'            => -6.2000000,
            'longitude'           => 106.8166000,
            'verification_status' => 'verified',
        ]);

        foreach ([$coblongMerchant, $jakartaMerchant] as $idx => $merchant) {
            $prod = Product::create([
                'merchant_id' => $merchant->id,
                'category_id' => $cat->id,
                'name'        => 'Produk ' . $merchant->store_name,
                'unit'        => 'pcs',
            ]);

            Batch::create([
                'product_id'      => $prod->id,
                'lot_number'      => 'LOT-LOC-' . $idx,
                'qty_available'   => 5,
                'cost_price'      => 2000,
                'normal_price'    => 5000,
                'clearance_price' => 3000,
                'expiry_date'     => Carbon::today('Asia/Jakarta')->addDays(2),
                'status'          => Batch::STATUS_CLEARANCE,
            ]);
        }

        // Tanpa lat/lng, tab terdekat memakai skrip GPS client untuk reload dengan koordinat pengguna
        $defaultResponse = $this->get('/katalog-clearance?tab=terdekat');
        $defaultResponse->assertOk()
            ->assertSee('btn-use-my-location')
            ->assertSee('data-catalog-tab="terdekat"', false)
            ->assertSee('window.location.replace', false)
            ->assertViewHas('filters', fn (array $f) => $f['has_explicit_location'] === false);

        // Dengan koordinat Jakarta dari GPS, Toko Jakarta yang muncul pertama (bukan Bandung)
        $gpsResponse = $this->get('/katalog-clearance?tab=terdekat&lat=-6.2010000&lng=106.8170000&radius=5');
        $gpsResponse->assertOk()
            ->assertSee('Toko Jakarta')
            ->assertDontSee('Toko Coblong')
            ->assertViewHas('filters', fn (array $f) => $f['has_explicit_location'] === true);
    }
}

