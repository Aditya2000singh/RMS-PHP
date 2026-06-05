# Restaurant App – CodeIgniter 4
## Fullstack Developer Assessment – PHP

---

## Folder Structure

```
restaurant_app/
├── app/
│   ├── Config/
│   │   ├── Database.php        ← DB credentials
│   │   └── Routes.php          ← All application routes
│   ├── Controllers/
│   │   ├── BaseController.php  ← CI4 default
│   │   ├── OrderController.php ← Task 2 (HTML + JSON API)
│   │   └── CartController.php  ← Task 3 (session cart)
│   ├── Models/
│   │   └── OrderModel.php      ← DB queries for orders/payments
│   └── Views/
│       ├── layouts/
│       │   ├── header.php
│       │   └── footer.php
│       ├── orders/
│       │   └── index.php       ← Order history table + modal
│       └── cart/
│           └── index.php       ← Cart with tax calculation
├── public/                     ← Document root (point Apache/Nginx here)
└── sql/
    └── schema.sql              ← Full DB schema + seed data
```

---

## Setup

### 1. Import Database
```sql
mysql -u root -p < sql/schema.sql
```

### 2. Configure DB Credentials
Edit `app/Config/Database.php`:
```php
'username' => 'your_db_user',
'password' => 'your_db_password',
'database' => 'restaurant_db',
```
Or set in `.env`:
```
database.default.username = root
database.default.password =
database.default.database = restaurant_db
```

### 3. Install CI4 (if fresh)
```bash
composer create-project codeigniter4/appstarter restaurant_app
# Then copy the app/ files into place
```

### 4. Run
```bash
cd restaurant_app
php spark serve
# Visit: http://localhost:8080
```

---

## Routes & Postman

| Method | URL                        | Description                          |
|--------|----------------------------|--------------------------------------|
| GET    | `/orders`                  | HTML order list (browser)            |
| GET    | `/api/orders`              | JSON: paginated orders               |
| GET    | `/api/orders/{id}`         | JSON: full order detail              |
| GET    | `/cart`                    | Cart page                            |
| POST   | `/cart/add`                | `item_id=1` → add/increment item     |
| POST   | `/cart/update`             | `item_id=1&qty=3` → set qty          |
| POST   | `/cart/remove`             | `item_id=1` → remove item            |
| POST   | `/cart/clear`              | Empty cart                           |

### Postman Examples
- **List Orders**: `GET http://localhost:8080/api/orders?page=1`
- **Order Detail**: `GET http://localhost:8080/api/orders/14`

---

## Task 1 – Data Findings

### Schema Understanding
- **Menu** (2 records) → Food / Drinks – top-level grouping
- **Categories** (5) → each belongs to one menu
- **Menu Items** (10) → each belongs to a category & menu; Items 1, 6, 8 have Small/Large size variants
- **Orders** – each row is one line item; multiple rows share the same `order_id`
- **Payments** – one order can have multiple payment rows (split payment: Cash + Card)

### Key Findings

1. **Split Payments are common.**
   Orders 11, 14, 16, 18, 19, 20 all have 2 payment rows (Cash + Card).
   `SUM(total_paid)` across payment rows = amount settled for the order.

2. **Floating-point price inconsistency.**
   Order 14 has Item1/Large at `2.75655` and `2.7556` — the same item,
   same order, different prices. Indicates price was not locked at time of
   order or a data-entry issue. Production systems should store unit price
   at the time of ordering (snapshot), not reference the current menu price.

3. **Price deviates from menu_items.**
   E.g. Item5 menu price = £1.00 but appears as £2.75 in Order 11.
   Either the menu was updated after the order, or a modifier/surcharge was applied.
   Menu item prices should be treated as *current* prices; historical order prices
   must be stored independently in the orders table (which this schema correctly does).

4. **Order 15 (Payment 107) is Refunded.**
   Only order with `Refunded` payment status. Important to track refunds
   separately and not include them in revenue totals.

5. **Tips & Discounts only on some orders.**
   Order 12: £3 tip, £4 discount. Order 13: £2 discount. Most orders have 0.
   A discount can make `total_paid < amount_due` intentionally.

6. **`amount_due` vs sum of order totals.**
   For Order 14: `SUM(order.total)` = ~42.82, `amount_due` on payment = 42.8193.
   The tiny rounding difference suggests the payment was computed before
   all line-item totals were rounded, which is the correct approach (sum
   unrounded values, round at the final total level).

7. **Orders 19 & 20 not present in payment table (seed data).**
   Means `LEFT JOIN` is essential — inner join would drop those orders.

8. **No explicit timestamp on orders.**
   All order rows for the same `order_id` share the same date.
   `created_at` / `updated_at` should be used to detect concurrent edits.

---

## Task 3 – Tax Calculation Logic

Prices are **inclusive** of 12.5% VAT.

```
Tax portion  = Total (incl) × (12.5 / 112.5)
             = Total × 0.1111...
             = Total / 9

Net (excl)   = Total (incl) − Tax
```

Example:
- Total incl tax = £30.00
- Tax            = £30 / 9 = £3.33
- Net excl tax   = £26.67

---

## Security Notes

- All user-supplied IDs are cast to `(int)` before use → prevents SQL injection
- DB queries use CI4 parameterised query builder (no raw interpolation)
- Views use `esc()` helper (XSS protection)
- CSRF protection via CI4's built-in CSRF filter (enabled by default in CI4 production mode)
- Session data stored server-side (PHP session), not in cookie payload

## Performance Notes

- `orders` table: indexes on `order_id` and `order_date`
- `payments` table: index on `order_id`
- `GROUP_CONCAT` used for payment methods aggregation to avoid N+1 queries
- Pagination (20 per page) on order list to avoid full table scans
