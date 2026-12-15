<?php

namespace App\Commands;

use App\Models\UserModel;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class CreateUser extends BaseCommand
{
    protected $group       = 'ShopEase';
    protected $name        = 'shopease:create-user';
    protected $description = 'Membuat atau memperbarui role akun pengguna ShopEase secara aman melalui CLI.';
    protected $usage       = 'shopease:create-user <name> <email> <role:customer|admin|operator>';
    protected $arguments   = [
        'name'  => 'Nama lengkap pengguna',
        'email' => 'Alamat email pengguna',
        'role'  => 'Role pengguna (customer, admin, atau operator)',
    ];

    public function run(array $params)
    {
        $name  = trim((string) ($params[0] ?? ''));
        $email = strtolower(trim((string) ($params[1] ?? '')));
        $role  = strtolower(trim((string) ($params[2] ?? 'admin')));

        if ($name === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            CLI::error('Penggunaan: php spark shopease:create-user "Nama Lengkap" email@shopease.com admin');
            return;
        }

        if (! in_array($role, ['customer', 'admin', 'operator'], true)) {
            CLI::error('Role harus salah satu dari: customer, admin, atau operator.');
            return;
        }

        $password = (string) getenv('SHOPEASE_USER_PASSWORD');
        if ($password === '') {
            $password = CLI::prompt('Password (minimal 8 karakter)', null, 'required|min_length[8]');
        }

        if (strlen($password) < 8) {
            CLI::error('Password minimal 8 karakter.');
            return;
        }

        $userModel = new UserModel();
        $existing  = $userModel->where('email', $email)->first();

        $payload = [
            'name'     => $name,
            'email'    => $email,
            'password' => password_hash($password, PASSWORD_DEFAULT),
            'role'     => $role,
        ];

        if ($existing !== null) {
            $userModel->update($existing['id_user'], $payload);
            CLI::write("Akun {$email} berhasil diperbarui dengan role {$role}.", 'green');
            return;
        }

        $userModel->insert($payload);
        CLI::write("Akun {$email} berhasil dibuat dengan role {$role}.", 'green');
    }
}
