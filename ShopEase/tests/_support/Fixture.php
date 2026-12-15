<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Database\Seeds\ProductManagementSeeder;
use App\Models\UserModel;
use CodeIgniter\Database\BaseConnection;
use Config\Database;
use Config\Migrations;
use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;

final class Fixture
{
    public string $directory;
    public string $url;
    public BaseConnection $database;

    /** @var array<string, array{email: string, password: string, name: string}> */
    public array $accounts = [];

    private mixed $server = null;

    public function __construct()
    {
        $this->directory = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR)
            . DIRECTORY_SEPARATOR
            . 'shopease-fixture-' . bin2hex(random_bytes(8));

        if (! mkdir($this->directory, 0700)) {
            throw new RuntimeException('Could not create the temporary fixture directory.');
        }

        try {
            $settings             = config(Database::class)->tests;
            $settings['DBDriver'] = 'SQLite3';
            $settings['DBPrefix'] = '';
            $settings['database'] = $this->directory . '/shopease.sqlite';
            $this->database       = Database::connect($settings, false);

            $runner = service('migrations', config(Migrations::class), $this->database, false);
            $runner->setNamespace('App')->latest();

            $seeder = new ProductManagementSeeder(config(Database::class), $this->database);
            $seeder->run();

            $users = new UserModel($this->database);
            $seedAccounts = [
                'admin'    => ['name' => 'Administrator ShopEase', 'email' => 'admin@shopease.com', 'phone' => '081100000001', 'address' => 'Kantor Pusat ShopEase, Surabaya'],
                'operator' => ['name' => 'Operator ShopEase', 'email' => 'operator@shopease.com', 'phone' => '081100000002', 'address' => 'Gudang Operasional ShopEase, Surabaya'],
                'customer' => ['name' => 'Budi Customer', 'email' => 'customer@shopease.com', 'phone' => '081234567890', 'address' => 'Jl. Mawar No. 15, Surabaya'],
            ];

            foreach ($seedAccounts as $role => $info) {
                $password = 'Pass-' . bin2hex(random_bytes(8));
                $users->insert([
                    'name'     => $info['name'],
                    'email'    => $info['email'],
                    'password' => password_hash($password, PASSWORD_DEFAULT),
                    'role'     => $role,
                    'phone'    => $info['phone'],
                    'address'  => $info['address'],
                ]);

                $this->accounts[$role] = [
                    'email'    => $info['email'],
                    'password' => $password,
                    'name'     => $info['name'],
                ];
            }

            $this->start();
        } catch (\Throwable $error) {
            $this->close();
            throw $error;
        }
    }

    public function close(): void
    {
        if (is_resource($this->server)) {
            proc_terminate($this->server);
            proc_close($this->server);
        }

        if (isset($this->database)) {
            $this->database->close();
        }

        $directory = realpath($this->directory);
        if (
            $directory === false
            || dirname($directory) !== realpath(sys_get_temp_dir())
            || ! str_starts_with(basename($directory), 'shopease-fixture-')
        ) {
            return;
        }

        $files = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($files as $file) {
            $path = $file->getPathname();
            if ($file->isDir() && ! $file->isLink()) {
                rmdir($path);
            } else {
                unlink($path);
            }
        }
        rmdir($directory);
    }

    private function start(): void
    {
        $socket = stream_socket_server('tcp://127.0.0.1:0');
        if ($socket === false) {
            throw new RuntimeException('Could not reserve a loopback port.');
        }

        $address = stream_socket_get_name($socket, false);
        fclose($socket);
        $this->url = 'http://' . $address . '/';

        $command = [PHP_BINARY, '-S', $address, '-t', 'public', __DIR__ . '/router.php'];
        if (PHP_OS_FAMILY === 'Windows') {
            $ini = (string) @file_get_contents(php_ini_loaded_file() ?: '');
            if (! preg_match('/^\s*extension\s*=\s*"?(?:php_)?sqlite3\b/im', $ini)) {
                array_splice($command, 1, 0, ['-d', 'extension=sqlite3']);
            }
        }

        $log         = $this->directory . '/server.log';
        $environment = array_replace(getenv(), [
            'SHOPEASE_TEST_DIRECTORY'  => $this->directory,
            'SHOPEASE_TEST_URL'        => $this->url,
            'SHOPEASE_DISABLE_TOOLBAR' => '1',
        ]);

        $this->server = proc_open(
            $command,
            [0 => ['pipe', 'r'], 1 => ['file', $log, 'a'], 2 => ['file', $log, 'a']],
            $pipes,
            ROOTPATH,
            $environment
        );

        if (! is_resource($this->server)) {
            throw new RuntimeException('Could not start the loopback fixture server.');
        }
        fclose($pipes[0]);

        $client = curl_init($this->url);
        curl_setopt_array($client, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 1,
            CURLOPT_NOPROXY        => '127.0.0.1',
        ]);

        for ($attempt = 0; $attempt < 50; $attempt++) {
            curl_exec($client);
            if (curl_getinfo($client, CURLINFO_RESPONSE_CODE) === 200) {
                return;
            }
            usleep(100_000);
        }

        throw new RuntimeException('The loopback fixture server did not become ready. ' . file_get_contents($log));
    }
}
