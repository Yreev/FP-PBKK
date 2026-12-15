<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use Tests\Support\Fixture;

/**
 * End-to-end verification of the complete ShopEase E-Commerce lifecycle
 * (PRD AC-01..AC-14, BR-001..BR-012) AND OWASP Security Hardening:
 * - Guest Cart -> Login Merge -> Qty Update -> Checkout (Price Snapshot, Server Recalc, Atomic Stock)
 * - Double-Submit Checkout Idempotency Protection
 * - Payment Proof Upload to Private Storage + Polyglot File Rejection
 * - IDOR Protection on Orders & Payment Proof Streaming
 * - Strict RBAC (Operator cannot verify payment or view sales reports)
 * - Admin Payment Reject -> Re-upload -> Admin Verify -> BR-011 Paid Order Cancel Block
 * - Operator Shipment + Tracking -> Customer Confirm Delivery -> Admin Sales Report & CSV Export
 * - Order Cancellation Stock Restoration
 * - OWASP Security Headers (CSP script-src 'self', X-Frame-Options: DENY, nosniff)
 */
final class EcommerceFlowAndSecurityTest extends TestCase
{
    private Fixture $fixture;
    private int $cookieCounter = 0;

    /** @var list<string> */
    private array $tempFiles = [];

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
        foreach ($this->tempFiles as $file) {
            if (is_file($file)) {
                @unlink($file);
            }
        }

        if (isset($this->fixture)) {
            $this->fixture->close();
        }
    }

    public function testOwaspSecurityHeadersAndPolyglotUploadRejection(): void
    {
        $guest = $this->client();
        $home  = $this->request($guest, '/');
        self::assertSame(200, $home['status']);

        // Verify OWASP Security Headers
        self::assertSame('DENY', $home['headers']['x-frame-options'] ?? '');
        self::assertSame('nosniff', $home['headers']['x-content-type-options'] ?? '');
        self::assertSame('strict-origin-when-cross-origin', $home['headers']['referrer-policy'] ?? '');
        self::assertStringContainsString("script-src 'self'", $home['headers']['content-security-policy'] ?? '');
        self::assertStringNotContainsString("script-src 'self' 'unsafe-inline'", $home['headers']['content-security-policy'] ?? '');
        self::assertStringContainsString("frame-ancestors 'none'", $home['headers']['content-security-policy'] ?? '');

        // Health endpoint
        $health = $this->request($guest, '/health');
        self::assertSame(200, $health['status']);
        self::assertSame('ok', json_decode($health['body'], true)['status'] ?? null);

        // Polyglot / fake PNG upload (PHP code disguised as .png) must be rejected on Product store
        $admin      = $this->loginAs('admin');
        $createPage = $this->request($admin, '/admin/products/create');
        $fakePng    = $this->fixture->directory . DIRECTORY_SEPARATOR . 'evil.png';
        file_put_contents($fakePng, '<?php echo "pwned"; ?>');
        $this->tempFiles[] = $fakePng;

        $fashion = $this->fixture->database->table('categories')->where('slug', 'fashion')->get()->getRowArray();
        $uploadRes = $this->submitMultipart($admin, '/admin/products/store', $createPage, [
            'id_category' => (string) $fashion['id_category'],
            'name'        => 'Produk Upload Palsu',
            'price'       => '100000',
            'stock'       => '5',
            'status'      => 'tersedia',
            'images[0]'   => new \CURLFile($fakePng, 'image/png', 'evil.png'),
        ]);
        self::assertSame(303, $uploadRes['status']);
        self::assertNull(
            $this->fixture->database->table('products')->where('name', 'Produk Upload Palsu')->get()->getRowArray()
        );
    }

    public function testCompleteOrderLifecycleIdorRbacAndSalesReports(): void
    {
        // 1. Guest adds item to cart (Headphone Rp 350.000, stock 18)
        $customer = $this->client();
        $detail   = $this->request($customer, '/produk/headphone-bluetooth-pro-anc');
        self::assertSame(200, $detail['status']);

        $addRes = $this->submit($customer, '/keranjang/tambah', $detail, [
            'slug'     => 'headphone-bluetooth-pro-anc',
            'quantity' => '1',
        ]);
        self::assertSame(303, $addRes['status']);

        // Guest cannot access /checkout (BR-001)
        $guestCheckout = $this->request($customer, '/checkout');
        self::assertSame(302, $guestCheckout['status']);
        self::assertStringEndsWith('/login', $guestCheckout['headers']['location'] ?? '');

        // 2. Customer logs in -> session cart auto-merges into persistent DB cart
        $loginPage = $this->request($customer, '/login');
        $loginRes  = $this->submit($customer, '/login', $loginPage, [
            'email'    => $this->fixture->accounts['customer']['email'],
            'password' => $this->fixture->accounts['customer']['password'],
        ]);
        self::assertSame(303, $loginRes['status']);

        // Update cart quantity from 1 -> 2 (Rp 700.000 => qualifies for FREE reguler shipping!)
        $cartPage = $this->request($customer, '/keranjang');
        self::assertSame(200, $cartPage['status']);
        self::assertStringContainsString('Headphone Bluetooth Pro ANC', $cartPage['body']);

        $updCart = $this->submit($customer, '/keranjang/update', $cartPage, [
            'slug'     => 'headphone-bluetooth-pro-anc',
            'quantity' => '2',
        ]);
        self::assertSame(303, $updCart['status']);

        // 3. Checkout with new address + save_address=1
        $checkoutPage = $this->request($customer, '/checkout');
        self::assertSame(200, $checkoutPage['status']);
        $checkoutToken = $this->extractHiddenInput($checkoutPage['body'], 'checkout_token');

        $checkoutRes = $this->submit($customer, '/checkout/proses', $checkoutPage, [
            'checkout_token'       => $checkoutToken,
            'id_address'           => '0',
            'recipient_name'       => 'Budi Customer',
            'recipient_phone'      => '081234567890',
            'shipping_address'     => 'Jl. Mawar No. 15, Gubeng',
            'shipping_city'        => 'Surabaya',
            'shipping_province'    => 'Jawa Timur',
            'shipping_postal_code' => '60281',
            'save_address'         => '1',
            'shipping_method'      => 'reguler',
            'payment_method'       => 'transfer_bca',
            'notes'                => 'Tolong bungkus bubble wrap',
        ]);
        self::assertSame(303, $checkoutRes['status']);
        $location = $checkoutRes['headers']['location'] ?? '';
        self::assertMatchesRegularExpression('~/pesanan/SE-\d{8}-[A-F0-9]{6}$~', $location);

        preg_match('~(SE-\d{8}-[A-F0-9]{6})$~', $location, $m);
        $orderNumber = $m[1];

        // Verify order DB row, price snapshot (BR-004), server total (BR-005), & atomic stock decrement (18 -> 16)
        $orderRow = $this->fixture->database->table('orders')->where('order_number', $orderNumber)->get()->getRowArray();
        self::assertNotNull($orderRow);
        $orderId = (int) $orderRow['id_order'];
        self::assertSame(700000.00, (float) $orderRow['subtotal']);
        self::assertSame(0.00, (float) $orderRow['shipping_cost']);
        self::assertSame(700000.00, (float) $orderRow['total']);
        self::assertSame('pending_payment', $orderRow['order_status']);

        $prodAfter = $this->fixture->database->table('products')->where('slug', 'headphone-bluetooth-pro-anc')->get()->getRowArray();
        self::assertSame(16, (int) $prodAfter['stock']);

        // Verify double-submit with same checkout_token is blocked
        $orderDetailPage = $this->request($customer, '/pesanan/' . $orderNumber);
        self::assertSame(200, $orderDetailPage['status']);
        $dupCheckout = $this->submit($customer, '/checkout/proses', $orderDetailPage, [
            'checkout_token' => $checkoutToken,
            'shipping_method' => 'reguler',
            'payment_method'  => 'transfer_bca',
        ]);
        self::assertSame(303, $dupCheckout['status']);
        self::assertStringEndsWith('/checkout', $dupCheckout['headers']['location'] ?? '');

        // 4. Reject fake payment proof (PHP disguised as PNG), then upload valid PNG proof
        $fakeProof = $this->fixture->directory . DIRECTORY_SEPARATOR . 'fake-proof.png';
        file_put_contents($fakeProof, 'not a real image');
        $this->tempFiles[] = $fakeProof;

        $orderPageBefore = $this->request($customer, '/pesanan/' . $orderNumber);
        $badProofRes = $this->submitMultipart($customer, '/pesanan/' . $orderNumber . '/bayar', $orderPageBefore, [
            'proof_file' => new \CURLFile($fakeProof, 'image/png', 'fake-proof.png'),
        ]);
        self::assertSame(303, $badProofRes['status']);
        $paymentStillUnpaid = $this->fixture->database->table('payments')->where('id_order', $orderId)->get()->getRowArray();
        self::assertSame('unpaid', $paymentStillUnpaid['payment_status']);

        $validProof = $this->createTempPng('bukti-transfer.png');
        $orderPage2 = $this->request($customer, '/pesanan/' . $orderNumber);
        $goodProofRes = $this->submitMultipart($customer, '/pesanan/' . $orderNumber . '/bayar', $orderPage2, [
            'proof_file' => new \CURLFile($validProof, 'image/png', 'bukti-transfer.png'),
        ]);
        self::assertSame(303, $goodProofRes['status']);

        $paymentSubmitted = $this->fixture->database->table('payments')->where('id_order', $orderId)->get()->getRowArray();
        self::assertSame('submitted', $paymentSubmitted['payment_status']);
        self::assertNotEmpty($paymentSubmitted['proof_file']);

        // Owner can view private payment proof (200 + nosniff)
        $ownerProofView = $this->request($customer, '/bukti-pembayaran/' . $orderNumber);
        self::assertSame(200, $ownerProofView['status']);
        self::assertSame('nosniff', $ownerProofView['headers']['x-content-type-options'] ?? '');

        // 5. IDOR Test (BR-006, AC-10): Register & login a second customer -> cannot access first customer's order or proof!
        $attacker = $this->client();
        $regPage  = $this->request($attacker, '/register');
        $this->submit($attacker, '/register', $regPage, [
            'name'             => 'Pelanggan Lain',
            'email'            => 'other@shopease.test',
            'password'         => 'Rahasia123!',
            'password_confirm' => 'Rahasia123!',
        ]);
        $attLoginPage = $this->request($attacker, '/login');
        $this->submit($attacker, '/login', $attLoginPage, [
            'email'    => 'other@shopease.test',
            'password' => 'Rahasia123!',
        ]);

        $idorOrder = $this->request($attacker, '/pesanan/' . $orderNumber);
        self::assertSame(404, $idorOrder['status']);

        $idorProof = $this->request($attacker, '/bukti-pembayaran/' . $orderNumber);
        self::assertSame(403, $idorProof['status']);

        // 6. RBAC Test (BR-007): Operator CANNOT verify payment or view sales reports
        $operator       = $this->loginAs('operator');
        $opOrderDetail  = $this->request($operator, '/admin/orders/' . $orderId);
        self::assertSame(200, $opOrderDetail['status']);

        $opVerifyAttempt = $this->submit($operator, '/admin/orders/' . $orderId . '/verify-payment', $opOrderDetail, []);
        self::assertSame(303, $opVerifyAttempt['status']); // AuthFilter redirects unauthorized POST to /
        self::assertSame($this->fixture->url, $opVerifyAttempt['headers']['location'] ?? '');

        $opReportsAttempt = $this->request($operator, '/admin/reports');
        self::assertSame(302, $opReportsAttempt['status']);

        $opPdfAttempt = $this->request($operator, '/admin/reports/pdf');
        self::assertSame(302, $opPdfAttempt['status']);

        // 7. Admin rejects payment -> customer re-uploads -> Admin verifies (AC-11)
        $admin          = $this->loginAs('admin');
        $admOrderDetail = $this->request($admin, '/admin/orders/' . $orderId);
        self::assertSame(200, $admOrderDetail['status']);

        $rejectRes = $this->submit($admin, '/admin/orders/' . $orderId . '/reject-payment', $admOrderDetail, [
            'rejection_note' => 'Foto bukti transfer buram, mohon unggah ulang.',
        ]);
        self::assertSame(303, $rejectRes['status']);
        $payRejected = $this->fixture->database->table('payments')->where('id_order', $orderId)->get()->getRowArray();
        self::assertSame('rejected', $payRejected['payment_status']);

        // Customer re-uploads valid proof
        $reuploadPage = $this->request($customer, '/pesanan/' . $orderNumber);
        $this->submitMultipart($customer, '/pesanan/' . $orderNumber . '/bayar', $reuploadPage, [
            'proof_file' => new \CURLFile($validProof, 'image/png', 'bukti-transfer-clear.png'),
        ]);

        // Admin approves payment -> payment verified & order processing
        $admOrderDetail2 = $this->request($admin, '/admin/orders/' . $orderId);
        $verifyRes = $this->submit($admin, '/admin/orders/' . $orderId . '/verify-payment', $admOrderDetail2, []);
        self::assertSame(303, $verifyRes['status']);

        $orderProcessing = $this->fixture->database->table('orders')->where('id_order', $orderId)->get()->getRowArray();
        $payVerified     = $this->fixture->database->table('payments')->where('id_order', $orderId)->get()->getRowArray();
        self::assertSame('processing', $orderProcessing['order_status']);
        self::assertSame('verified', $payVerified['payment_status']);

        // BR-011: Admin cannot cancel an already-verified/paid order
        $admOrderDetail3 = $this->request($admin, '/admin/orders/' . $orderId);
        $cancelPaid = $this->submit($admin, '/admin/orders/' . $orderId . '/cancel', $admOrderDetail3, [
            'cancelled_reason' => 'Test cancel paid',
        ]);
        self::assertSame(303, $cancelPaid['status']);
        $orderStillProcessing = $this->fixture->database->table('orders')->where('id_order', $orderId)->get()->getRowArray();
        self::assertSame('processing', $orderStillProcessing['order_status']);

        // 8. Operator ships the order with courier & tracking number (AC-12)
        $opOrderDetail2 = $this->request($operator, '/admin/orders/' . $orderId);
        $shipRes = $this->submit($operator, '/admin/orders/' . $orderId . '/shipment', $opOrderDetail2, [
            'shipment_status' => 'shipped',
            'courier'         => 'JNE Express',
            'tracking_number' => 'JNE2026998877',
        ]);
        self::assertSame(303, $shipRes['status']);

        $shipmentRow = $this->fixture->database->table('shipments')->where('id_order', $orderId)->get()->getRowArray();
        self::assertSame('shipped', $shipmentRow['shipment_status']);
        self::assertSame('JNE Express', $shipmentRow['courier']);
        self::assertSame('JNE2026998877', $shipmentRow['tracking_number']);

        // 9. Customer confirms delivery -> order completed
        $custOrderShipped = $this->request($customer, '/pesanan/' . $orderNumber);
        self::assertStringContainsString('JNE2026998877', $custOrderShipped['body']);
        $completeRes = $this->submit($customer, '/pesanan/' . $orderNumber . '/selesai', $custOrderShipped, []);
        self::assertSame(303, $completeRes['status']);

        $orderCompleted = $this->fixture->database->table('orders')->where('id_order', $orderId)->get()->getRowArray();
        self::assertSame('completed', $orderCompleted['order_status']);

        // 10. Admin Sales Report & CSV Export (FR-019)
        $reportPage = $this->request($admin, '/admin/reports');
        self::assertSame(200, $reportPage['status']);
        self::assertStringContainsString('Rp 700.000', $reportPage['body']);
        self::assertStringContainsString($orderNumber, $reportPage['body']);

        $csvRes = $this->request($admin, '/admin/reports/export');
        self::assertSame(200, $csvRes['status']);
        self::assertStringContainsString('text/csv', $csvRes['headers']['content-type'] ?? '');
        self::assertStringContainsString($orderNumber, $csvRes['body']);

        $pdfRes = $this->request($admin, '/admin/reports/pdf');
        self::assertSame(200, $pdfRes['status']);
        self::assertStringContainsString('application/pdf', $pdfRes['headers']['content-type'] ?? '');
        self::assertStringStartsWith('%PDF-', $pdfRes['body']);

        // 11. Customer cancellation restores stock cleanly
        $coffeeDetail = $this->request($customer, '/produk/kopi-arabika-gayo-roast');
        $this->submit($customer, '/keranjang/tambah', $coffeeDetail, [
            'slug'     => 'kopi-arabika-gayo-roast',
            'quantity' => '3',
        ]);
        $co2Page  = $this->request($customer, '/checkout');
        $co2Token = $this->extractHiddenInput($co2Page['body'], 'checkout_token');
        $savedAddr = $this->fixture->database->table('addresses')->get()->getRowArray();
        $co2Res = $this->submit($customer, '/checkout/proses', $co2Page, [
            'checkout_token'  => $co2Token,
            'id_address'      => (string) $savedAddr['id_address'],
            'shipping_method' => 'express',
            'payment_method'  => 'qris_manual',
        ]);
        self::assertSame(303, $co2Res['status']);
        preg_match('~(SE-\d{8}-[A-F0-9]{6})$~', $co2Res['headers']['location'] ?? '', $m2);
        $orderNumber2 = $m2[1];

        // Stock decreased from 35 -> 32
        $coffeeAfterCheckout = $this->fixture->database->table('products')->where('slug', 'kopi-arabika-gayo-roast')->get()->getRowArray();
        self::assertSame(32, (int) $coffeeAfterCheckout['stock']);

        // Cancel order 2 -> stock restored 32 -> 35
        $ord2Page = $this->request($customer, '/pesanan/' . $orderNumber2);
        $cancel2  = $this->submit($customer, '/pesanan/' . $orderNumber2 . '/batal', $ord2Page, [
            'reason' => 'Berubah pikiran',
        ]);
        self::assertSame(303, $cancel2['status']);

        $coffeeRestored = $this->fixture->database->table('products')->where('slug', 'kopi-arabika-gayo-roast')->get()->getRowArray();
        self::assertSame(35, (int) $coffeeRestored['stock']);
    }

    private function loginAs(string $role): string
    {
        $client    = $this->client();
        $loginPage = $this->request($client, '/login');
        $res       = $this->submit($client, '/login', $loginPage, [
            'email'    => $this->fixture->accounts[$role]['email'],
            'password' => $this->fixture->accounts[$role]['password'],
        ]);
        self::assertSame(303, $res['status']);

        return $client;
    }

    private function createTempPng(string $name): string
    {
        $pngBinary = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+ip1sAAAAASUVORK5CYII=',
            true
        );
        $path = $this->fixture->directory . DIRECTORY_SEPARATOR . $name;
        file_put_contents($path, (string) $pngBinary);
        $this->tempFiles[] = $path;

        return $path;
    }

    private function client(): string
    {
        return $this->fixture->directory . '/cookies-' . (++$this->cookieCounter) . '.txt';
    }

    /**
     * @param array<string, mixed>|null $post
     *
     * @return array{status: int, headers: array<string, string>, body: string}
     */
    private function request(string $cookieFile, string $path, ?array $post = null, bool $multipart = false): array
    {
        $headers = [];
        $client  = curl_init($this->fixture->url . ltrim($path, '/'));
        curl_setopt_array($client, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_COOKIEFILE     => $cookieFile,
            CURLOPT_COOKIEJAR      => $cookieFile,
            CURLOPT_NOPROXY        => '127.0.0.1',
            CURLOPT_TIMEOUT        => 10,
            CURLOPT_HEADERFUNCTION => static function ($ch, string $line) use (&$headers): int {
                $parts = explode(':', $line, 2);
                if (count($parts) === 2) {
                    $headers[strtolower(trim($parts[0]))] = trim($parts[1]);
                }

                return strlen($line);
            },
        ]);

        if ($post !== null) {
            curl_setopt($client, CURLOPT_POST, true);
            curl_setopt($client, CURLOPT_POSTFIELDS, $multipart ? $post : http_build_query($post));
        }

        $body = (string) curl_exec($client);
        self::assertSame(0, curl_errno($client), curl_error($client));

        return [
            'status'  => (int) curl_getinfo($client, CURLINFO_RESPONSE_CODE),
            'headers' => $headers,
            'body'    => $body,
        ];
    }

    /**
     * @param array{status: int, headers: array<string, string>, body: string} $page
     * @param array<string, string>                                            $fields
     *
     * @return array{status: int, headers: array<string, string>, body: string}
     */
    private function submit(string $cookieFile, string $path, array $page, array $fields): array
    {
        [$csrfName, $csrfValue] = $this->extractCsrf($page['body']);

        return $this->request($cookieFile, $path, [$csrfName => $csrfValue] + $fields, false);
    }

    /**
     * @param array{status: int, headers: array<string, string>, body: string} $page
     * @param array<string, mixed>                                             $fields
     *
     * @return array{status: int, headers: array<string, string>, body: string}
     */
    private function submitMultipart(string $cookieFile, string $path, array $page, array $fields): array
    {
        [$csrfName, $csrfValue] = $this->extractCsrf($page['body']);

        return $this->request($cookieFile, $path, [$csrfName => $csrfValue] + $fields, true);
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function extractCsrf(string $html): array
    {
        $matched = preg_match('/<input[^>]+type="hidden"[^>]+name="(csrf_[^"]+)"[^>]+value="([^"]+)"/i', $html, $matches)
            || preg_match('/<input[^>]+name="(csrf_[^"]+)"[^>]+value="([^"]+)"/i', $html, $matches);
        self::assertTrue($matched, 'CSRF token input not found in form HTML.');

        return [$matches[1], $matches[2]];
    }

    private function extractHiddenInput(string $html, string $name): string
    {
        $matched = preg_match('/<input[^>]+name="' . preg_quote($name, '/') . '"[^>]+value="([^"]+)"/i', $html, $matches);
        self::assertSame(1, $matched, 'Hidden input "' . $name . '" not found.');

        return $matches[1];
    }
}
