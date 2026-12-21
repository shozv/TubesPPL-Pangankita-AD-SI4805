<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Akun dasar untuk login. Tidak membuat data produk/batch apa pun.
 */
class UserSeeder extends Seeder
{
    public function run(): void
    {
        // Akun demo berkata sandi `password` tidak boleh ada di production. DatabaseSeeder dan
        // ReportDemoSeeder memanggil seeder ini lebih dulu, sehingga seluruh rantai seeder demo ikut berhenti.
        if (app()->isProduction()) {
            throw new \RuntimeException('Seeder akun demo tidak boleh dijalankan di production.');
        }

        $accounts = [
            ['name' => 'Admin PanganKita', 'email' => 'admin@pangankita.test', 'role' => User::ROLE_ADMIN, 'phone' => '081200000000'],
            ['name' => 'Ahmad Arif Fadhil', 'email' => 'merchant@pangankita.test', 'role' => User::ROLE_MERCHANT, 'phone' => '081200000001'],
            ['name' => 'Pemilik Frozen Food Makmur', 'email' => 'pending@pangankita.test', 'role' => User::ROLE_MERCHANT, 'phone' => '081200000002'],
            ['name' => 'Farha Qotrinnada', 'email' => 'buyer@pangankita.test', 'role' => User::ROLE_BUYER, 'phone' => '081200000003'],
        ];

        foreach ($accounts as $account) {
            User::firstOrCreate(
                ['email' => $account['email']],
                [
                    'name' => $account['name'],
                    'password' => 'password',
                    'role' => $account['role'],
                    'phone' => $account['phone'],
                ]
            );
        }
    }
}
