<?php $title = 'Order History'; ?>
<?= view('layouts/header') ?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0"><i class="bi bi-receipt-cutoff"></i> Order History</h4>
    <span class="text-muted small">Total orders: <?= esc($total) ?></span>
</div>

<div class="card shadow-sm">
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover mb-0 align-middle">
        <thead class="table-dark">
          <tr>
            <th>Order ID</th>
            <th>Date</th>
            <th>Items</th>
            <th class="text-end">Order Total</th>
            <th>Payment Method(s)</th>
            <th class="text-end">Total Paid</th>
            <th>Status</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
        <?php if (empty($orders)): ?>
          <tr><td colspan="8" class="text-center text-muted py-4">No orders found.</td></tr>
        <?php else: ?>
          <?php foreach ($orders as $order): ?>
          <tr>
            <td><strong>#<?= esc($order['order_id']) ?></strong></td>
            <td><?= esc($order['order_date']) ?></td>
            <td><span class="badge bg-secondary"><?= esc($order['line_count']) ?> lines</span></td>
            <td class="text-end">£<?= number_format((float)$order['order_total'], 2) ?></td>
            <td><?= esc($order['payment_methods'] ?? '—') ?></td>
            <td class="text-end">£<?= number_format((float)($order['total_paid'] ?? 0), 2) ?></td>
            <td>
              <?php $st = esc($order['payment_status'] ?? $order['order_status']); ?>
              <span class="badge badge-status-<?= $st ?>"><?= $st ?></span>
            </td>
            <td>
              <a href="<?= base_url('api/orders/' . $order['order_id']) ?>"
                 class="btn btn-sm btn-outline-primary" target="_blank">
                 JSON
              </a>
              <button class="btn btn-sm btn-primary ms-1 btn-detail"
                      data-id="<?= esc($order['order_id']) ?>">
                Detail
              </button>
            </td>
          </tr>
          <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Pagination -->
<?php if ($pages > 1): ?>
<nav class="mt-3">
  <ul class="pagination pagination-sm">
    <?php for ($p = 1; $p <= $pages; $p++): ?>
      <li class="page-item <?= $p === $currentPage ? 'active' : '' ?>">
        <a class="page-link" href="?page=<?= $p ?>"><?= $p ?></a>
      </li>
    <?php endfor; ?>
  </ul>
</nav>
<?php endif; ?>

<!-- Order Detail Modal -->
<div class="modal fade" id="detailModal" tabindex="-1">
  <div class="modal-dialog modal-xl">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Order Detail</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body" id="detailBody">
        <div class="text-center py-4"><div class="spinner-border"></div></div>
      </div>
    </div>
  </div>
</div>

<?php
$scripts = <<<'JS'
<script>
document.querySelectorAll('.btn-detail').forEach(btn => {
  btn.addEventListener('click', async () => {
    const id  = btn.dataset.id;
    const modal = new bootstrap.Modal(document.getElementById('detailModal'));
    document.getElementById('detailBody').innerHTML =
      '<div class="text-center py-4"><div class="spinner-border"></div></div>';
    modal.show();

    const res  = await fetch(`/api/orders/${id}`);
    const json = await res.json();
    if (json.status !== 'success') {
      document.getElementById('detailBody').innerHTML =
        `<div class="alert alert-danger">${json.message}</div>`;
      return;
    }
    const d = json.data;

    // Build items table
    let rows = d.items.map(i => `
      <tr>
        <td>${i.id}</td>
        <td><strong>${i.item_name}</strong></td>
        <td>${i.category} / ${i.menu_name}</td>
        <td>${i.size ?? '—'}</td>
        <td class="text-end">£${parseFloat(i.price).toFixed(4)}</td>
        <td class="text-center">${i.qty}</td>
        <td class="text-end">£${parseFloat(i.total).toFixed(4)}</td>
      </tr>`).join('');

    let payRows = d.payments.map(p => `
      <tr>
        <td>#${p.payment_id}</td>
        <td>${p.payment_date}</td>
        <td>£${parseFloat(p.amount_due).toFixed(4)}</td>
        <td>£${parseFloat(p.tips).toFixed(2)}</td>
        <td>£${parseFloat(p.discount).toFixed(2)}</td>
        <td class="text-end">£${parseFloat(p.total_paid).toFixed(2)}</td>
        <td>${p.payment_type}</td>
        <td><span class="badge badge-status-${p.payment_status}">${p.payment_status}</span></td>
      </tr>`).join('');

    document.getElementById('detailBody').innerHTML = `
      <div class="row g-3 mb-3">
        <div class="col-md-3"><div class="card text-center p-2">
          <small class="text-muted">Order Total</small>
          <h5>£${parseFloat(d.order_total).toFixed(2)}</h5>
        </div></div>
        <div class="col-md-3"><div class="card text-center p-2">
          <small class="text-muted">Total Paid</small>
          <h5>£${parseFloat(d.total_paid).toFixed(2)}</h5>
        </div></div>
        <div class="col-md-3"><div class="card text-center p-2">
          <small class="text-muted">Tips</small>
          <h5>£${parseFloat(d.tips).toFixed(2)}</h5>
        </div></div>
        <div class="col-md-3"><div class="card text-center p-2">
          <small class="text-muted">Discount</small>
          <h5>£${parseFloat(d.discount).toFixed(2)}</h5>
        </div></div>
      </div>

      <h6 class="fw-bold mb-2">Line Items</h6>
      <div class="table-responsive mb-4">
        <table class="table table-sm table-bordered">
          <thead class="table-light">
            <tr>
              <th>Row</th><th>Item</th><th>Category / Menu</th>
              <th>Size</th><th class="text-end">Price</th>
              <th class="text-center">Qty</th><th class="text-end">Total</th>
            </tr>
          </thead>
          <tbody>${rows}</tbody>
        </table>
      </div>

      <h6 class="fw-bold mb-2">Payments</h6>
      <div class="table-responsive">
        <table class="table table-sm table-bordered">
          <thead class="table-light">
            <tr>
              <th>Pay ID</th><th>Date</th><th>Amount Due</th>
              <th>Tips</th><th>Discount</th><th class="text-end">Paid</th>
              <th>Type</th><th>Status</th>
            </tr>
          </thead>
          <tbody>${payRows || '<tr><td colspan="8" class="text-center">No payments found</td></tr>'}</tbody>
        </table>
      </div>`;
  });
});
</script>
JS;
?>

<?= view('layouts/footer') ?>
