<?php

namespace Database\Seeders;

use App\Models\Batch;
use App\Models\Merchant;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Data demo untuk halaman laporan (PBI-14/15): pesanan berstatus `completed` selama ±75 hari.
 * Perlu karena fitur yang membuat pesanan completed (PBI-10 serah terima) belum tersedia.
 *
 *   php artisan db:seed --class=ReportDemoSeeder
 *
 * Memanggil DemoSeeder (toko merchant@pangankita.test + 4 produk/batch) lebih dulu. Aman diulang:
 * bila pesanan demo sudah ada, seeder tidak menambah lagi. Data memakai pola tetap, bukan acak.
 */
class ReportDemoSeeder extends Seeder
{
    private const NOTE = 'Data demo laporan';

    public function run(): void
    {
        $this->call([UserSeeder::class, DemoSeeder::class]);

        $merchant = Merchant::whereHas('user', fn ($q) => $q->where('email', 'merchant@pangankita.test'))->firstOrFail();
        $buyer = User::where('email', 'buyer@pangankita.test')->firstOrFail();

        if (Order::where('merchant_id', $merchant->id)->where('note', self::NOTE)->exists()) {
            $this->command?->info('ReportDemoSeeder: pesanan demo sudah ada, dilewati.');

            return;
        }

        $batches = Batch::query()
            ->whereHas('product', fn ($q) => $q->where('merchant_id', $merchant->id))
            ->orderBy('id')
            ->get();

        $orders = 0;
        for ($daysAgo = 75; $daysAgo >= 1; $daysAgo--) {
            // Pola tetap: sebagian hari tidak ada penjualan; akhir pekan lebih ramai.
            $date = Carbon::now('Asia/Jakarta')->subDays($daysAgo)->setTime(10, 0);
            $ordersToday = ($daysAgo % 4 === 0) ? 0 : 1 + ($date->isWeekend() ? 1 : 0) + ($daysAgo % 5 === 0 ? 1 : 0);

            for ($n = 0; $n < $ordersToday; $n++) {
                $order = Order::create([
                    'user_id' => $buyer->id,
                    'merchant_id' => $merchant->id,
                    'status' => Order::STATUS_COMPLETED,
                    'note' => self::NOTE,
                ]);

                $when = $date->copy()->addHours($n * 3);
                $order->forceFill(['completed_at' => $when, 'created_at' => $when->copy()->subHour(), 'updated_at' => $when])->saveQuietly();

                // 1–2 item per pesanan, batch dipilih bergilir.
                $itemCount = 1 + (($daysAgo + $n) % 2);
                for ($i = 0; $i < $itemCount; $i++) {
                    $batch = $batches[($daysAgo + $n + $i) % $batches->count()];
                    $discountPct = [10, 20, 30][($daysAgo + $i) % 3];

                    OrderItem::create([
                        'order_id' => $order->id,
                        'batch_id' => $batch->id,
                        'qty' => 1 + (($daysAgo + $i) % 4),
                        'unit_cost' => $batch->cost_price,
                        'unit_price' => round($batch->normal_price * (1 - $discountPct / 100)),
                    ]);
                }
                $orders++;
            }
        }

        $this->command?->info("ReportDemoSeeder selesai: {$orders} pesanan completed untuk {$merchant->store_name}.");
    }
}
