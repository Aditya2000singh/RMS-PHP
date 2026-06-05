<?php

namespace App\Controllers;

use App\Models\OrderModel;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * OrderController
 *
 * Task 2 – List all orders with full payment & item details.
 *
 * Routes:
 *   GET /orders            → HTML view  (browser)
 *   GET /api/orders        → JSON list  (Postman / JS)
 *   GET /api/orders/{id}   → JSON detail for one order
 */
class OrderController extends BaseController
{
    private OrderModel $orderModel;

    public function __construct()
    {
        $this->orderModel = new OrderModel();
    }

    // ── HTML view ────────────────────────────────────────────────────

    public function index(): string
    {
        $page    = (int) ($this->request->getGet('page') ?? 1);
        $page    = max(1, $page);
        $result  = $this->orderModel->getOrderList($page, 20);

        return view('orders/index', [
            'orders'      => $result['data'],
            'total'       => $result['total'],
            'pages'       => $result['pages'],
            'currentPage' => $page,
        ]);
    }

    // ── JSON: paginated order list ───────────────────────────────────

    public function apiOrders(): ResponseInterface
    {
        $page   = (int) ($this->request->getGet('page') ?? 1);
        $page   = max(1, $page);
        $result = $this->orderModel->getOrderList($page, 20);

        return $this->response
            ->setStatusCode(200)
            ->setJSON([
                'status'       => 'success',
                'page'         => $page,
                'per_page'     => 20,
                'total_orders' => $result['total'],
                'total_pages'  => $result['pages'],
                'data'         => $result['data'],
            ]);
    }

    // ── JSON: single order detail ────────────────────────────────────

    public function apiOrderDetail(int $orderId): ResponseInterface
    {
        // Input validation – order_id must be positive integer
        if ($orderId <= 0) {
            return $this->response
                ->setStatusCode(400)
                ->setJSON(['status' => 'error', 'message' => 'Invalid order ID.']);
        }

        $detail = $this->orderModel->getOrderDetail($orderId);

        if ($detail === null) {
            return $this->response
                ->setStatusCode(404)
                ->setJSON(['status' => 'error', 'message' => 'Order not found.']);
        }

        return $this->response
            ->setStatusCode(200)
            ->setJSON([
                'status' => 'success',
                'data'   => $detail,
            ]);
    }
}
