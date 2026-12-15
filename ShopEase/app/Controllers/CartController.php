<?php

namespace App\Controllers;

use App\Libraries\CartService;
use App\Models\OrderModel;
use CodeIgniter\HTTP\RedirectResponse;

class CartController extends BaseController
{
    private CartService $cartService;

    public function __construct()
    {
        $this->cartService = new CartService();
    }

    public function index(): string
    {
        $userId  = $this->currentUserId();
        $summary = $this->cartService->getCartSummary($userId);

        $data = array_merge(
            $this->baseViewData('Keranjang Belanja — ShopEase', 'keranjang'),
            [
                'cartItems'         => $summary['items'],
                'subtotal'          => $summary['subtotal'],
                'hasUnavailable'    => $summary['has_unavailable'],
                'freeShippingLimit' => OrderModel::FREE_SHIPPING_MIN_SUBTOTAL,
            ]
        );

        return view('frontend/cart', $data);
    }

    public function add(): RedirectResponse
    {
        $slug     = trim((string) $this->request->getPost('slug'));
        $quantity = (int) $this->request->getPost('quantity');
        $result   = $this->cartService->addItem($this->currentUserId(), $slug, $quantity);

        return redirect()->back()->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    public function update(): RedirectResponse
    {
        $slug     = trim((string) $this->request->getPost('slug'));
        $quantity = (int) $this->request->getPost('quantity');
        $result   = $this->cartService->updateQuantity($this->currentUserId(), $slug, $quantity);

        return redirect()->to(site_url('keranjang'))
            ->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    public function remove(): RedirectResponse
    {
        $slug = trim((string) $this->request->getPost('slug'));
        $this->cartService->removeItem($this->currentUserId(), $slug);

        return redirect()->to(site_url('keranjang'))
            ->with('success', 'Item telah dihapus dari keranjang.');
    }

    public function clear(): RedirectResponse
    {
        $this->cartService->clearCart($this->currentUserId());

        return redirect()->to(site_url('keranjang'))
            ->with('success', 'Keranjang belanja berhasil dikosongkan.');
    }

    private function currentUserId(): ?int
    {
        if (! session()->get('isLoggedIn')) {
            return null;
        }

        return (int) session()->get('user_id');
    }
}
