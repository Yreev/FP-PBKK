<?php

namespace App\Controllers;

use App\Libraries\CartService;
use CodeIgniter\Controller;
use CodeIgniter\HTTP\CLIRequest;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

/**
 * BaseController provides a convenient place for loading components
 * and performing functions that are needed by all your controllers.
 *
 * For security, be sure to declare any new methods as protected or private.
 */
abstract class BaseController extends Controller
{
    /**
     * Helpers automatically loaded for all controllers extending BaseController.
     *
     * @var list<string>
     */
    protected $helpers = ['url', 'form'];

    /**
     * @param CLIRequest|IncomingRequest $request
     */
    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger): void
    {
        // Do Not Edit This Line
        parent::initController($request, $response, $logger);
    }

    /**
     * Common view payload shared across storefront, authentication, and dashboard pages.
     *
     * @return array<string, mixed>
     */
    protected function baseViewData(string $pageTitle, string $activeNav, string $keyword = ''): array
    {
        $currentUser = $this->getCurrentUserSession();
        $cartCount   = 0;

        try {
            $cartService = new CartService();
            $cartCount   = $cartService->getCount($currentUser !== null ? $currentUser['id'] : null);
        } catch (\Throwable) {
            $cart      = session()->get('shopease_cart');
            $cartCount = is_array($cart) ? array_sum($cart) : 0;
        }

        return [
            'pageTitle'   => $pageTitle,
            'activeNav'   => $activeNav,
            'keyword'     => $keyword,
            'cartCount'   => $cartCount,
            'currentUser' => $currentUser,
        ];
    }

    /**
     * Return active authenticated user metadata from session, or null for guests.
     *
     * @return array{id: int, name: string, email: string, role: string}|null
     */
    protected function getCurrentUserSession(): ?array
    {
        $session = session();
        if (! $session->get('isLoggedIn')) {
            return null;
        }

        return [
            'id'    => (int) $session->get('user_id'),
            'name'  => (string) $session->get('name'),
            'email' => (string) $session->get('email'),
            'role'  => (string) $session->get('role'),
        ];
    }
}
