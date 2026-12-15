<?php

namespace App\Controllers;

use App\Libraries\CartService;
use App\Models\UserModel;
use CodeIgniter\HTTP\RedirectResponse;
use Config\Services;

class AuthController extends BaseController
{
    protected UserModel $userModel;

    public function __construct()
    {
        $this->userModel = new UserModel();
    }

    /**
     * Menampilkan halaman registrasi akun baru.
     */
    public function register(): string|RedirectResponse
    {
        if (session()->get('isLoggedIn')) {
            return $this->redirectByRole((string) session()->get('role'));
        }

        return view('auth/register', array_merge(
            $this->baseViewData('Registrasi - ShopEase', 'register'),
            ['hideLayoutAlerts' => true]
        ));
    }

    /**
     * Memvalidasi dan menyimpan akun customer baru ke tabel users.
     */
    public function store(): string|RedirectResponse
    {
        // Rate limiting registrasi (maks. 5 pendaftaran per menit per IP)
        $throttler = Services::throttler();
        $regKey    = 'auth-register-' . md5($this->request->getIPAddress());
        if ($throttler->check($regKey, 10, MINUTE) === false) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Terlalu banyak percobaan registrasi. Silakan coba kembali beberapa saat lagi.');
        }

        $rules = [
            'name' => [
                'rules'  => 'required|min_length[3]|max_length[100]',
                'errors' => [
                    'required'   => 'Nama wajib diisi.',
                    'min_length' => 'Nama minimal 3 karakter.',
                    'max_length' => 'Nama maksimal 100 karakter.',
                ],
            ],
            'email' => [
                'rules'  => 'required|valid_email|max_length[100]|is_unique[users.email]',
                'errors' => [
                    'required'    => 'Email wajib diisi.',
                    'valid_email' => 'Format email tidak valid.',
                    'max_length'  => 'Email maksimal 100 karakter.',
                    'is_unique'   => 'Email sudah terdaftar.',
                ],
            ],
            'phone' => [
                'rules'  => 'permit_empty|max_length[20]',
                'errors' => [
                    'max_length' => 'Nomor telepon maksimal 20 karakter.',
                ],
            ],
            'address' => [
                'rules'  => 'permit_empty|max_length[500]',
                'errors' => [
                    'max_length' => 'Alamat maksimal 500 karakter.',
                ],
            ],
            'password' => [
                'rules'  => 'required|min_length[8]',
                'errors' => [
                    'required'   => 'Password wajib diisi.',
                    'min_length' => 'Password minimal 8 karakter.',
                ],
            ],
            'password_confirm' => [
                'rules'  => 'required|matches[password]',
                'errors' => [
                    'required' => 'Konfirmasi password wajib diisi.',
                    'matches'  => 'Konfirmasi password tidak sama.',
                ],
            ],
        ];

        $normalizedEmail = strtolower(trim((string) $this->request->getPost('email')));

        if (! $this->validate($rules)) {
            return view('auth/register', array_merge(
                $this->baseViewData('Registrasi - ShopEase', 'register'),
                ['validation' => $this->validator, 'hideLayoutAlerts' => true]
            ));
        }

        // Case-insensitive uniqueness guard across MySQL and SQLite3
        if ($this->userModel->findByEmail($normalizedEmail) !== null) {
            $this->validator->setError('email', 'Email sudah terdaftar.');

            return view('auth/register', array_merge(
                $this->baseViewData('Registrasi - ShopEase', 'register'),
                ['validation' => $this->validator, 'hideLayoutAlerts' => true]
            ));
        }

        $phone   = trim((string) $this->request->getPost('phone'));
        $address = trim((string) $this->request->getPost('address'));

        $this->userModel->insert([
            'name'     => trim((string) $this->request->getPost('name')),
            'email'    => $normalizedEmail,
            'password' => password_hash(
                (string) $this->request->getPost('password'),
                PASSWORD_DEFAULT
            ),
            'role'    => 'customer',
            'phone'   => $phone !== '' ? $phone : null,
            'address' => $address !== '' ? $address : null,
        ]);

        return redirect()->to('/login')
            ->with('success', 'Registrasi berhasil. Silakan login.');
    }

    /**
     * Menampilkan halaman login pengguna.
     */
    public function login(): string|RedirectResponse
    {
        if (session()->get('isLoggedIn')) {
            return $this->redirectByRole((string) session()->get('role'));
        }

        return view('auth/login', array_merge(
            $this->baseViewData('Login - ShopEase', 'login'),
            ['hideLayoutAlerts' => true]
        ));
    }

    /**
     * Memproses autentikasi, pembatasan percobaan login, regenerasi session, dan redirect role.
     */
    public function authenticate(): string|RedirectResponse
    {
        $rules = [
            'email' => [
                'rules'  => 'required|valid_email',
                'errors' => [
                    'required'    => 'Email wajib diisi.',
                    'valid_email' => 'Format email tidak valid.',
                ],
            ],
            'password' => [
                'rules'  => 'required',
                'errors' => [
                    'required' => 'Password wajib diisi.',
                ],
            ],
        ];

        if (! $this->validate($rules)) {
            return view('auth/login', array_merge(
                $this->baseViewData('Login - ShopEase', 'login'),
                ['validation' => $this->validator, 'hideLayoutAlerts' => true]
            ));
        }

        $email    = strtolower(trim((string) $this->request->getPost('email')));
        $password = (string) $this->request->getPost('password');

        $throttler   = Services::throttler();
        $throttleKey = 'auth-login-' . md5($this->request->getIPAddress() . '|' . $email);
        if ($throttler->check($throttleKey, 5, MINUTE) === false) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Terlalu banyak percobaan login. Silakan tunggu 1 menit sebelum mencoba kembali.');
        }

        $user = $this->userModel->findByEmail($email);

        if ($user === null || ! password_verify($password, (string) $user['password'])) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Email atau password salah.');
        }

        // Regenerasi session ID setelah autentikasi berhasil untuk mencegah session fixation
        session()->regenerate(true);

        session()->set([
            'isLoggedIn' => true,
            'user_id'    => (int) $user['id_user'],
            'name'       => $user['name'],
            'email'      => $user['email'],
            'role'       => $user['role'],
        ]);

        // Gabungkan keranjang tamu (session) ke keranjang persisten DB saat customer login
        if ($user['role'] === 'customer') {
            (new CartService())->mergeSessionCartToUser((int) $user['id_user']);
        }

        return $this->redirectByRole((string) $user['role']);
    }

    /**
     * Mengakhiri session pengguna yang sedang login.
     */
    public function logout(): RedirectResponse
    {
        session()->remove(['isLoggedIn', 'user_id', 'name', 'email', 'role']);
        session()->regenerate(true);

        return redirect()->to('/login')
            ->with('success', 'Anda berhasil logout.');
    }

    private function redirectByRole(string $role): RedirectResponse
    {
        return match ($role) {
            'admin'    => redirect()->to('/admin'),
            'operator' => redirect()->to('/operator'),
            default    => redirect()->to('/'),
        };
    }
}
