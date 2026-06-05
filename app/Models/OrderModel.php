<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * OrderModel
 * Fetches grouped order data joined with menu items and payment info.
 */
class OrderModel extends Model
{
    protected $table      = 'orders';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'order_id','item_id','size','price','qty','order_status','total','order_date'
    ];

    // ----------------------------------------------------------------
    // Public API
    // ----------------------------------------------------------------

    /**
     * Return a paginated list of unique business order IDs with summary.
     *
     * @param  int $page     1-based page number
     * @param  int $perPage  rows per page
     * @return array{data: array, total: int, pages: int}
     */
    public function getOrderList(int $page = 1, int $perPage = 20): array
    {
        $offset = ($page - 1) * $perPage;

        // Count distinct orders
        $total = $this->db
            ->table('orders')
            ->selectMax('id', 'cnt')   // workaround – count distinct below
            ->countAllResults(false);

        $totalDistinct = $this->db
            ->query('SELECT COUNT(DISTINCT order_id) AS cnt FROM orders')
            ->getRow()
            ->cnt ?? 0;

        $rows = $this->db->query(
            'SELECT
                o.order_id,
                o.order_date,
                o.order_status,
                COUNT(o.id)           AS line_count,
                SUM(o.total)          AS order_total,
                GROUP_CONCAT(
                    DISTINCT p.payment_type
                    ORDER BY p.payment_type
                    SEPARATOR " + "
                )                     AS payment_methods,
                SUM(p.total_paid)     AS total_paid,
                MAX(p.payment_status) AS payment_status,
                SUM(p.tips)           AS tips,
                SUM(p.discount)       AS discount
            FROM orders o
            LEFT JOIN payments p ON p.order_id = o.order_id
            GROUP BY o.order_id, o.order_date, o.order_status
            ORDER BY o.order_date DESC, o.order_id DESC
            LIMIT ?, ?',
            [$offset, $perPage]
        )->getResultArray();

        return [
            'data'  => $rows,
            'total' => (int) $totalDistinct,
            'pages' => (int) ceil($totalDistinct / $perPage),
        ];
    }

    /**
     * Return full detail for a single business order_id:
     *  – all line items with menu item names
     *  – all payment records
     */
    public function getOrderDetail(int $orderId): ?array
    {
        // Line items
        $items = $this->db->query(
            'SELECT
                o.id,
                o.item_id,
                mi.name          AS item_name,
                c.name           AS category,
                m.name           AS menu_name,
                o.size,
                o.price,
                o.qty,
                o.total,
                o.order_status
            FROM orders o
            INNER JOIN menu_items mi ON mi.id = o.item_id
            INNER JOIN categories  c ON c.id  = mi.category_id
            INNER JOIN menus       m ON m.id  = mi.menu_id
            WHERE o.order_id = ?
            ORDER BY o.id',
            [$orderId]
        )->getResultArray();

        if (empty($items)) {
            return null;
        }

        // Payments
        $payments = $this->db->query(
            'SELECT
                payment_id,
                amount_due,
                tips,
                discount,
                total_paid,
                payment_type,
                payment_status,
                payment_date
            FROM payments
            WHERE order_id = ?
            ORDER BY payment_id',
            [$orderId]
        )->getResultArray();

        // Summary aggregates
        $orderTotal  = array_sum(array_column($items,    'total'));
        $totalPaid   = array_sum(array_column($payments, 'total_paid'));
        $totalTips   = array_sum(array_column($payments, 'tips'));
        $totalDiscount = array_sum(array_column($payments, 'discount'));

        return [
            'order_id'       => $orderId,
            'order_date'     => $items[0]['order_status'] ? $items[0]['order_status'] : null,
            'order_status'   => $items[0]['order_status'],
            'order_total'    => round($orderTotal, 4),
            'total_paid'     => round($totalPaid, 4),
            'balance_due'    => round($orderTotal - $totalPaid, 4),
            'tips'           => round($totalTips, 4),
            'discount'       => round($totalDiscount, 4),
            'items'          => $items,
            'payments'       => $payments,
        ];
    }
}
