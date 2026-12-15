<?php

namespace App\Database\Seeds;

use App\Models\UserModel;
use CodeIgniter\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $userModel = new UserModel($this->db);

        $accounts = [
            [
                'name'     => 'Administrator ShopEase',
                'email'    => 'admin@shopease.com',
                'password' => password_hash('AdminShopEase123!', PASSWORD_DEFAULT),
                'role'     => 'admin',
                'phone'    => '081100000001',
                'address'  => 'Kantor Pusat ShopEase, Jl. Teknik Kimia, Surabaya',
            ],
            [
                'name'     => 'Operator ShopEase',
                'email'    => 'operator@shopease.com',
                'password' => password_hash('OperatorShopEase123!', PASSWORD_DEFAULT),
                'role'     => 'operator',
                'phone'    => '081100000002',
                'address'  => 'Gudang Operasional ShopEase, Surabaya',
            ],
            [
                'name'     => 'Budi Customer',
                'email'    => 'customer@shopease.com',
                'password' => password_hash('CustomerShopEase123!', PASSWORD_DEFAULT),
                'role'     => 'customer',
                'phone'    => '081234567890',
                'address'  => 'Jl. Mawar No. 15, Surabaya',
            ],
        ];

        foreach ($accounts as $account) {
            $existing = $userModel->where('email', $account['email'])->first();
            if ($existing === null) {
                $userModel->insert($account);
            }
        }
    }
}
