<?php

use App\Controllers\Admin\CategoryController;
use App\Controllers\Admin\OrderController as AdminOrderController;
use App\Controllers\Admin\ProductController;
use App\Controllers\Admin\ReportController;
use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */

// Health Check Endpoint (untuk Render / Koyeb / Docker healthcheck)
$routes->get('health', static function () {
    return service('response')
        ->setStatusCode(200)
        ->setJSON(['status' => 'ok', 'app' => 'ShopEase']);
});

// Homepage & DB-Backed Public Storefront
$routes->get('/', 'HomeController::index');
$routes->get('katalog', 'HomeController::catalog');
$routes->get('kategori/(:segment)', 'HomeController::category/$1');
$routes->get('produk/(:segment)', 'HomeController::detail/$1');

// Shopping Cart (Guest Session + Persistent DB Cart untuk User Login)
$routes->get('keranjang', 'CartController::index');
$routes->post('keranjang/tambah', 'CartController::add');
$routes->post('keranjang/update', 'CartController::update');
$routes->post('keranjang/hapus', 'CartController::remove');
$routes->post('keranjang/kosongkan', 'CartController::clear');

// Authentication
$routes->get('register', 'AuthController::register');
$routes->post('register', 'AuthController::store');
$routes->get('login', 'AuthController::login');
$routes->post('login', 'AuthController::authenticate');
$routes->post('logout', 'AuthController::logout');

// Protected Account Profile & Address Book (semua role terautentikasi)
$routes->group('akun', ['filter' => 'auth:customer,admin,operator'], static function (RouteCollection $routes): void {
    $routes->get('/', 'AccountController::profile');
    $routes->post('alamat', 'AccountController::storeAddress');
    $routes->post('alamat/(:num)/utama', 'AccountController::setDefaultAddress/$1');
    $routes->post('alamat/(:num)/hapus', 'AccountController::deleteAddress/$1');
});

// Protected Customer Checkout & Orders (BR-001, BR-006)
$routes->group('checkout', ['filter' => 'auth:customer'], static function (RouteCollection $routes): void {
    $routes->get('/', 'CheckoutController::index');
    $routes->post('proses', 'CheckoutController::process');
});

$routes->group('pesanan', ['filter' => 'auth:customer'], static function (RouteCollection $routes): void {
    $routes->get('/', 'OrderController::index');
    $routes->get('(:segment)', 'OrderController::show/$1');
    $routes->post('(:segment)/bayar', 'OrderController::uploadPaymentProof/$1');
    $routes->post('(:segment)/batal', 'OrderController::cancel/$1');
    $routes->post('(:segment)/selesai', 'OrderController::confirmComplete/$1');
});

// Private Payment Proof Stream (Owner / Admin / Operator — otorisasi dicek di controller)
$routes->get(
    'bukti-pembayaran/(:segment)',
    'OrderController::viewPaymentProof/$1',
    ['filter' => 'auth:customer,admin,operator']
);

// Protected Admin-Only Areas (Dashboard, Payment Verification, Cancel Order, Sales Reports)
$routes->group('admin', ['filter' => 'auth:admin'], static function (RouteCollection $routes): void {
    $routes->get('/', 'Admin\DashboardController::index');
    $routes->post('orders/(:num)/verify-payment', [AdminOrderController::class, 'verifyPayment']);
    $routes->post('orders/(:num)/reject-payment', [AdminOrderController::class, 'rejectPayment']);
    $routes->post('orders/(:num)/cancel', [AdminOrderController::class, 'cancelOrder']);
    $routes->get('reports', [ReportController::class, 'index']);
    $routes->get('reports/export', [ReportController::class, 'exportCsv']);
    $routes->get('reports/pdf', [ReportController::class, 'exportPdf']);
});

// Protected Operator Dashboard
$routes->group('operator', ['filter' => 'auth:operator'], static function (RouteCollection $routes): void {
    $routes->get('/', 'Operator\DashboardController::index');
});

// Shared Admin & Operator Management (Products, Categories, Orders Fulfillment & Shipment)
$routes->group('admin', ['filter' => 'auth:admin,operator'], static function (RouteCollection $routes): void {
    $routes->get('products', [ProductController::class, 'index']);
    $routes->get('products/create', [ProductController::class, 'create']);
    $routes->post('products/store', [ProductController::class, 'store']);
    $routes->get('products/edit/(:num)', [ProductController::class, 'edit']);
    $routes->post('products/update/(:num)', [ProductController::class, 'update']);
    $routes->post('products/delete/(:num)', [ProductController::class, 'delete']);
    $routes->post('products/stock/(:num)', [ProductController::class, 'updateStock']);
    $routes->post('products/(:num)/images/(:num)/primary', [ProductController::class, 'setPrimaryImage']);
    $routes->post('products/(:num)/images/(:num)/delete', [ProductController::class, 'deleteImage']);

    $routes->get('categories', [CategoryController::class, 'index']);
    $routes->get('categories/create', [CategoryController::class, 'create']);
    $routes->post('categories/store', [CategoryController::class, 'store']);
    $routes->get('categories/edit/(:num)', [CategoryController::class, 'edit']);
    $routes->post('categories/update/(:num)', [CategoryController::class, 'update']);
    $routes->post('categories/delete/(:num)', [CategoryController::class, 'delete']);

    $routes->get('orders', [AdminOrderController::class, 'index']);
    $routes->get('orders/(:num)', [AdminOrderController::class, 'show']);
    $routes->post('orders/(:num)/shipment', [AdminOrderController::class, 'updateShipment']);
    $routes->post('orders/(:num)/complete', [AdminOrderController::class, 'markCompleted']);
});
