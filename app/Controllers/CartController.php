<?php

namespace App\Controllers;

use CodeIgniter\HTTP\ResponseInterface;

/**
 * CartController
 *
 * Task 3 – Session-based cart with tax calculation.
 *
 * Tax rate : 12.5 %  (prices shown are INCLUSIVE of tax)
 * Tax amount = price × (tax_rate / (100 + tax_rate))
 *            = price × (12.5 / 112.5)
 *            = price × (1/9)
 *
 * Routes:
 *   GET  /cart          → HTML cart page
 *   POST /cart/add      → add / increment item  (JSON)
 *   POST /cart/update   → set absolute qty       (JSON)
 *   POST /cart/remove   → remove item            (JSON)
 *   POST /cart/clear    → empty cart             (JSON)
 */
class CartController extends BaseController
{
    private const TAX_RATE    = 12.5;  // %
    private const SESSION_KEY = 'cart';

    /** Catalogue – in a real app this comes from MenuItemModel */
    private const ITEMS = [
        1 => ['name' => 'Item 1', 'price' => 10.00],
        2 => ['name' => 'Item 2', 'price' =>  7.50],
        3 => ['name' => 'Item 3', 'price' =>  5.00],
        4 => ['name' => 'Item 4', 'price' =>  2.50],
        5 => ['name' => 'Item 5', 'price' =>  3.00],
    ];

    // ── HTML view ────────────────────────────────────────────────────

    public function index(): string
    {
        return view('cart/index', [
            'items'     => self::ITEMS,
            'cart'      => $this->getCart(),
            'summary'   => $this->calcSummary(),
            'tax_rate'  => self::TAX_RATE,
        ]);
    }

    // ── Add / increment ──────────────────────────────────────────────

    public function add(): ResponseInterface
    {
        $itemId = (int) $this->request->getPost('item_id');

        if (! isset(self::ITEMS[$itemId])) {
            return $this->jsonError('Item not found.', 404);
        }

        $cart = $this->getCart();
        $cart[$itemId] = ($cart[$itemId] ?? 0) + 1;
        $this->saveCart($cart);

        return $this->jsonSuccess();
    }

    // ── Set exact qty ────────────────────────────────────────────────

    public function update(): ResponseInterface
    {
        $itemId = (int) $this->request->getPost('item_id');
        $qty    = (int) $this->request->getPost('qty');

        if (! isset(self::ITEMS[$itemId])) {
            return $this->jsonError('Item not found.', 404);
        }

        $cart = $this->getCart();

        if ($qty <= 0) {
            unset($cart[$itemId]);
        } else {
            $cart[$itemId] = $qty;
        }

        $this->saveCart($cart);

        return $this->jsonSuccess();
    }

    // ── Remove item completely ───────────────────────────────────────

    public function remove(): ResponseInterface
    {
        $itemId = (int) $this->request->getPost('item_id');
        $cart   = $this->getCart();
        unset($cart[$itemId]);
        $this->saveCart($cart);

        return $this->jsonSuccess();
    }

    // ── Empty cart ───────────────────────────────────────────────────

    public function clear(): ResponseInterface
    {
        $this->saveCart([]);

        return $this->jsonSuccess();
    }

    // ── Helpers ──────────────────────────────────────────────────────

    private function getCart(): array
    {
        return session(self::SESSION_KEY) ?? [];
    }

    private function saveCart(array $cart): void
    {
        session()->set(self::SESSION_KEY, $cart);
    }

    /**
     * Calculate totals.
     * Prices are INCLUSIVE of 12.5% tax.
     * Tax portion = total_incl × (12.5 / 112.5)
     */
    private function calcSummary(): array
    {
        $cart       = $this->getCart();
        $totalIncl  = 0.0;

        foreach ($cart as $itemId => $qty) {
            if (isset(self::ITEMS[$itemId])) {
                $totalIncl += self::ITEMS[$itemId]['price'] * $qty;
            }
        }

        $taxAmount   = $totalIncl * (self::TAX_RATE / (100 + self::TAX_RATE));
        $totalExcl   = $totalIncl - $taxAmount;

        return [
            'total_incl' => round($totalIncl, 2),
            'tax_amount' => round($taxAmount, 2),
            'total_excl' => round($totalExcl, 2),
            'item_count' => array_sum($cart),
        ];
    }

    private function jsonSuccess(): ResponseInterface
    {
        return $this->response->setJSON([
            'status'  => 'success',
            'cart'    => $this->getCart(),
            'summary' => $this->calcSummary(),
        ]);
    }

    private function jsonError(string $message, int $code = 400): ResponseInterface
    {
        return $this->response
            ->setStatusCode($code)
            ->setJSON(['status' => 'error', 'message' => $message]);
    }
}
