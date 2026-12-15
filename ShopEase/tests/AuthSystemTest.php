<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use Tests\Support\Fixture;

/**
 * End-to-end HTTP verification of all Hands-On Lab Authentication scenarios
 * (Registration, Validation, Password Hashing, Login, Session Regeneration,
 * Role Redirect, AuthFilter Protection, CSRF, Rate Limiting, and Logout).
 */
final class AuthSystemTest extends TestCase
{
    private Fixture $fixture;
    private int $cookieCounter = 0;

    protected function setUp(): void
    {
        if (
            ! extension_loaded('sqlite3')
            || ! extension_loaded('curl')
            || ! function_exists('proc_open')
        ) {
            self::markTestSkipped('SQLite3, cURL, and proc_open extensions are required.');
        }

        $this->fixture = new Fixture();
    }

    protected function tearDown(): void
    {
        if (isset($this->fixture)) {
            $this->fixture->close();
        }
    }

    public function testScenario1And2And3And4RegistrationValidationAndHashing(): void
    {
        $guest   = $this->client();
        $regForm = $this->request($guest, '/register');
        self::assertSame(200, $regForm['status']);
        self::assertStringContainsString('Registrasi Akun Baru', $regForm['body']);

        // Scenario 3: Password kurang dari 8 karakter -> ditolak
        $shortPass = $this->submit($guest, '/register', $regForm, [
            'name'             => 'Sari Pelanggan',
            'email'            => 'sari@shopease.test',
            'phone'            => '08123456789',
            'address'          => 'Jl. Melati No. 4, Surabaya',
            'password'         => '1234567',
            'password_confirm' => '1234567',
        ]);
        self::assertSame(200, $shortPass['status']);
        self::assertStringContainsString('Password minimal 8 karakter.', $shortPass['body']);

        // Scenario 4: Konfirmasi password berbeda -> ditolak
        $mismatch = $this->submit($guest, '/register', $shortPass, [
            'name'             => 'Sari Pelanggan',
            'email'            => 'sari@shopease.test',
            'phone'            => '08123456789',
            'address'          => 'Jl. Melati No. 4, Surabaya',
            'password'         => 'Rahasia123!',
            'password_confirm' => 'Berbeda123!',
        ]);
        self::assertSame(200, $mismatch['status']);
        self::assertStringContainsString('Konfirmasi password tidak sama.', $mismatch['body']);

        // Scenario 1: Registrasi user baru (role escalation attempt must be ignored -> always customer)
        $valid = $this->submit($guest, '/register', $mismatch, [
            'name'             => 'Sari Pelanggan',
            'email'            => 'Sari@ShopEase.Test',
            'phone'            => '08123456789',
            'address'          => 'Jl. Melati No. 4, Surabaya',
            'role'             => 'admin',
            'password'         => 'Rahasia123!',
            'password_confirm' => 'Rahasia123!',
        ]);
        self::assertSame(303, $valid['status']);
        self::assertStringEndsWith('/login', $valid['headers']['location'] ?? '');

        $loginAfterReg = $this->request($guest, '/login');
        self::assertStringContainsString('Registrasi berhasil. Silakan login.', $loginAfterReg['body']);

        // Verify password stored as hash and role forced to customer
        $userRow = $this->fixture->database->table('users')
            ->where('email', 'sari@shopease.test')
            ->get()
            ->getRowArray();

        self::assertNotNull($userRow);
        self::assertSame('customer', $userRow['role']);
        self::assertNotSame('Rahasia123!', $userRow['password']);
        self::assertTrue(password_verify('Rahasia123!', $userRow['password']));

        // Scenario 2: Registrasi email yang sama -> ditolak
        $regForm2  = $this->request($guest, '/register');
        $duplicate = $this->submit($guest, '/register', $regForm2, [
            'name'             => 'Sari Duplikat',
            'email'            => 'sari@shopease.test',
            'phone'            => '08123456780',
            'address'          => 'Jl. Kenanga No. 2',
            'password'         => 'Rahasia123!',
            'password_confirm' => 'Rahasia123!',
        ]);
        self::assertSame(200, $duplicate['status']);
        self::assertStringContainsString('Email sudah terdaftar.', $duplicate['body']);
    }

    public function testScenario5And6And7LoginInvalidPasswordAndLogout(): void
    {
        $guest     = $this->client();
        $loginForm = $this->request($guest, '/login');
        self::assertSame(200, $loginForm['status']);

        // Scenario 6: Login dengan password salah -> ditolak
        $badLogin = $this->submit($guest, '/login', $loginForm, [
            'email'    => $this->fixture->accounts['customer']['email'],
            'password' => 'PasswordSalah999',
        ]);
        self::assertSame(303, $badLogin['status']);
        $loginRetry = $this->request($guest, '/login');
        self::assertStringContainsString('Email atau password salah.', $loginRetry['body']);

        // Capture session cookie before successful login to verify session regeneration
        $beforeSessionCookie = $this->extractCookieValue($guest, 'ci_session');

        // Scenario 5: Login dengan data benar (customer -> redirect /)
        $goodLogin = $this->submit($guest, '/login', $loginRetry, [
            'email'    => $this->fixture->accounts['customer']['email'],
            'password' => $this->fixture->accounts['customer']['password'],
        ]);
        self::assertSame(303, $goodLogin['status']);
        self::assertSame($this->fixture->url, $goodLogin['headers']['location'] ?? '');

        $afterSessionCookie = $this->extractCookieValue($guest, 'ci_session');
        self::assertNotSame('', $afterSessionCookie);
        self::assertNotSame($beforeSessionCookie, $afterSessionCookie);

        $home = $this->request($guest, '/');
        self::assertSame(200, $home['status']);
        self::assertStringContainsString('Profil Saya', $home['body']);
        self::assertStringContainsString('Logout', $home['body']);

        $profile = $this->request($guest, '/akun');
        self::assertSame(200, $profile['status']);
        self::assertStringContainsString($this->fixture->accounts['customer']['email'], $profile['body']);

        // Scenario 7: Logout -> session berakhir
        $logout = $this->submit($guest, '/logout', $profile);
        self::assertSame(303, $logout['status']);
        self::assertStringEndsWith('/login', $logout['headers']['location'] ?? '');

        $afterLogout = $this->request($guest, '/login');
        self::assertStringContainsString('Anda berhasil logout.', $afterLogout['body']);

        $blocked = $this->request($guest, '/akun');
        self::assertSame(302, $blocked['status']);
        self::assertStringEndsWith('/login', $blocked['headers']['location'] ?? '');
    }

    public function testScenario8AuthFilterAndRoleBasedRedirects(): void
    {
        // Guest accessing protected routes redirects to /login with flash message
        $guest = $this->client();
        foreach (['/admin', '/operator', '/akun'] as $protected) {
            $resp = $this->request($guest, $protected);
            self::assertSame(302, $resp['status']);
            self::assertStringEndsWith('/login', $resp['headers']['location'] ?? '');
        }
        $loginFlash = $this->request($guest, '/login');
        self::assertStringContainsString('Silakan login terlebih dahulu.', $loginFlash['body']);

        // Customer cannot access /admin or /operator
        $customer = $this->loginAs('customer');
        $adminDeny = $this->request($customer, '/admin');
        self::assertSame(302, $adminDeny['status']);
        self::assertSame($this->fixture->url, $adminDeny['headers']['location'] ?? '');

        $opDeny = $this->request($customer, '/operator');
        self::assertSame(302, $opDeny['status']);
        self::assertSame($this->fixture->url, $opDeny['headers']['location'] ?? '');

        // Admin redirects to /admin and cannot enter /operator
        $admin = $this->loginAs('admin');
        $adminDash = $this->request($admin, '/admin');
        self::assertSame(200, $adminDash['status']);
        self::assertStringContainsString('Dashboard Admin ShopEase', $adminDash['body']);
        self::assertSame(302, $this->request($admin, '/operator')['status']);

        // Operator redirects to /operator and cannot enter /admin
        $operator = $this->loginAs('operator');
        $opDash = $this->request($operator, '/operator');
        self::assertSame(200, $opDash['status']);
        self::assertStringContainsString('Dashboard Operator ShopEase', $opDash['body']);
        self::assertSame(302, $this->request($operator, '/admin')['status']);
    }

    public function testCsrfRejectionAndLoginRateLimiting(): void
    {
        $guest = $this->client();

        // POST without CSRF token must be rejected with 403
        $noCsrf = $this->request($guest, '/login', [
            'email'    => $this->fixture->accounts['customer']['email'],
            'password' => $this->fixture->accounts['customer']['password'],
        ]);
        self::assertSame(403, $noCsrf['status']);

        // Exceed 5 failed login attempts -> 6th attempt is throttled
        $email = 'bruteforce@shopease.test';
        for ($i = 0; $i < 5; $i++) {
            $page = $this->request($guest, '/login');
            $resp = $this->submit($guest, '/login', $page, [
                'email'    => $email,
                'password' => 'WrongPass123!',
            ]);
            self::assertSame(303, $resp['status']);
        }

        $page      = $this->request($guest, '/login');
        $throttled = $this->submit($guest, '/login', $page, [
            'email'    => $email,
            'password' => 'WrongPass123!',
        ]);
        self::assertSame(303, $throttled['status']);

        $throttleView = $this->request($guest, '/login');
        self::assertStringContainsString('Terlalu banyak percobaan login.', $throttleView['body']);
    }

    /**
     * @return array{cookieFile: string}
     */
    private function client(): array
    {
        $cookieFile = $this->fixture->directory . '/cookies-' . (++$this->cookieCounter) . '.txt';
        touch($cookieFile);

        return ['cookieFile' => $cookieFile];
    }

    /**
     * @param array{cookieFile: string} $client
     *
     * @return array{cookieFile: string}
     */
    private function loginAs(string $role): array
    {
        $client   = $this->client();
        $loginGet = $this->request($client, '/login');
        $resp     = $this->submit($client, '/login', $loginGet, [
            'email'    => $this->fixture->accounts[$role]['email'],
            'password' => $this->fixture->accounts[$role]['password'],
        ]);

        self::assertSame(303, $resp['status']);
        $expectedSuffix = match ($role) {
            'admin'    => '/admin',
            'operator' => '/operator',
            default    => '/',
        };
        self::assertStringEndsWith($expectedSuffix, $resp['headers']['location'] ?? '');

        return $client;
    }

    /**
     * @param array{cookieFile: string}  $client
     * @param array<string, mixed>|null  $post
     *
     * @return array{status: int, headers: array<string, string>, body: string}
     */
    private function request(array $client, string $path, ?array $post = null): array
    {
        $ch = curl_init(rtrim($this->fixture->url, '/') . $path);
        $headers = [];

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_TIMEOUT        => 5,
            CURLOPT_NOPROXY        => '127.0.0.1',
            CURLOPT_COOKIEJAR      => $client['cookieFile'],
            CURLOPT_COOKIEFILE     => $client['cookieFile'],
            CURLOPT_HEADERFUNCTION => static function ($curl, string $line) use (&$headers): int {
                $parts = explode(':', $line, 2);
                if (count($parts) === 2) {
                    $headers[strtolower(trim($parts[0]))] = trim($parts[1]);
                }

                return strlen($line);
            },
        ]);

        if ($post !== null) {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post));
        }

        $body   = (string) curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);

        return ['status' => $status, 'headers' => $headers, 'body' => $body];
    }

    /**
     * @param array{cookieFile: string}                                 $client
     * @param array{status: int, headers: array<string, string>, body: string} $page
     * @param array<string, mixed>                                      $fields
     *
     * @return array{status: int, headers: array<string, string>, body: string}
     */
    private function submit(array $client, string $path, array $page, array $fields = []): array
    {
        if (preg_match('/name="csrf_test_name" value="([^"]+)"/', $page['body'], $match) === 1) {
            $fields['csrf_test_name'] = $match[1];
        }

        return $this->request($client, $path, $fields);
    }

    /**
     * @param array{cookieFile: string} $client
     */
    private function extractCookieValue(array $client, string $cookieName): string
    {
        $contents = @file_get_contents($client['cookieFile']);
        if ($contents === false) {
            return '';
        }

        foreach (preg_split('/\r?\n/', $contents) as $line) {
            if ($line === '' || str_starts_with($line, '# ')) {
                continue;
            }
            if (str_starts_with($line, '#HttpOnly_')) {
                $line = substr($line, 10);
            } elseif (str_starts_with($line, '#')) {
                continue;
            }
            $cols = explode("\t", $line);
            if (count($cols) >= 7 && $cols[5] === $cookieName) {
                return $cols[6];
            }
        }

        return '';
    }
}
