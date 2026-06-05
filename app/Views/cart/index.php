<?php $title = 'Cart'; ?>
<?= view('layouts/header') ?>

<h4 class="mb-4"><i class="bi bi-cart3"></i> Cart</h4>

<div class="row g-4">

  <!-- ── Menu Items Panel ──────────────────────────────── -->
  <div class="col-lg-7">
    <div class="card shadow-sm">
      <div class="card-header fw-bold">Menu Items <small class="text-muted">(click Add to cart)</small></div>
      <div class="card-body">
        <div class="row g-3">
          <?php foreach ($items as $id => $item): ?>
          <div class="col-sm-6 col-md-4">
            <div class="card h-100 border-2">
              <div class="card-body text-center">
                <div class="fs-1 mb-2">🍽️</div>
                <h6 class="fw-bold"><?= esc($item['name']) ?></h6>
                <p class="text-muted mb-3">£<?= number_format($item['price'], 2) ?>
                  <small class="text-success">(incl. <?= $tax_rate ?>% tax)</small>
                </p>
                <button class="btn btn-primary btn-sm btn-add w-100"
                        data-id="<?= $id ?>"
                        data-name="<?= esc($item['name']) ?>"
                        data-price="<?= $item['price'] ?>">
                  <i class="bi bi-plus-circle"></i> Add
                </button>
              </div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>

  <!-- ── Order Summary Panel ──────────────────────────── -->
  <div class="col-lg-5">
    <div class="card shadow-sm sticky-top" style="top:1rem">
      <div class="card-header fw-bold d-flex justify-content-between align-items-center">
        <span><i class="bi bi-bag-check"></i> Order Summary</span>
        <button id="btnClear" class="btn btn-sm btn-outline-danger">
          <i class="bi bi-trash"></i> Clear
        </button>
      </div>
      <div class="card-body p-0">
        <table class="table table-sm mb-0" id="cartTable">
          <thead class="table-light">
            <tr>
              <th>Item</th>
              <th class="text-end">Unit</th>
              <th class="text-center" style="width:110px">Qty</th>
              <th class="text-end">Price</th>
              <th></th>
            </tr>
          </thead>
          <tbody id="cartBody">
            <!-- rows injected by JS -->
          </tbody>
        </table>

        <!-- Empty state -->
        <div id="emptyMsg" class="text-center text-muted py-5" style="display:none">
          <i class="bi bi-cart-x fs-1"></i>
          <p class="mt-2">Your cart is empty.</p>
        </div>
      </div>
      <div class="card-footer">
        <table class="table table-sm table-borderless mb-0">
          <tr>
            <td>Total (Incl. Tax)</td>
            <td class="text-end fw-bold fs-5" id="totalIncl">£0.00</td>
          </tr>
          <tr class="text-muted small">
            <td>Tax (<?= $tax_rate ?>%)</td>
            <td class="text-end" id="taxAmount">£0.00</td>
          </tr>
          <tr class="text-muted small">
            <td>Subtotal (Excl. Tax)</td>
            <td class="text-end" id="totalExcl">£0.00</td>
          </tr>
        </table>
      </div>
    </div>
  </div>

</div><!-- /row -->

<?php
// Pass PHP data to JS safely
$itemsJson   = json_encode($items,   JSON_HEX_TAG);
$cartJson    = json_encode($cart,    JSON_HEX_TAG);
$summaryJson = json_encode($summary, JSON_HEX_TAG);
$taxRate     = (float) $tax_rate;
$baseUrl     = base_url();

$scripts = <<<SCRIPT
<script>
const ITEMS    = {$itemsJson};
const TAX_RATE = {$taxRate};
const BASE_URL = '{$baseUrl}';

let cart    = {$cartJson};
let summary = {$summaryJson};

// ── Render cart table ───────────────────────────────────────────────
function renderCart() {
  const tbody = document.getElementById('cartBody');
  const emptyMsg = document.getElementById('emptyMsg');
  tbody.innerHTML = '';

  const entries = Object.entries(cart).filter(([,q]) => q > 0);

  if (entries.length === 0) {
    emptyMsg.style.display = '';
    document.getElementById('cartTable').style.display = 'none';
  } else {
    emptyMsg.style.display = 'none';
    document.getElementById('cartTable').style.display = '';

    entries.forEach(([id, qty]) => {
      const item  = ITEMS[id];
      const price = item.price * qty;
      const tr = document.createElement('tr');
      tr.innerHTML = `
        <td class="align-middle">\${item.name}</td>
        <td class="text-end align-middle">£\${item.price.toFixed(2)}</td>
        <td class="text-center align-middle">
          <div class="input-group input-group-sm justify-content-center">
            <button class="btn btn-outline-secondary btn-qty" data-id="\${id}" data-delta="-1">−</button>
            <span class="input-group-text" style="min-width:2.2rem;justify-content:center">\${qty}</span>
            <button class="btn btn-outline-secondary btn-qty" data-id="\${id}" data-delta="1">+</button>
          </div>
        </td>
        <td class="text-end align-middle">£\${price.toFixed(2)}</td>
        <td class="text-center align-middle">
          <button class="btn btn-sm btn-outline-danger btn-remove" data-id="\${id}">
            <i class="bi bi-x"></i>
          </button>
        </td>`;
      tbody.appendChild(tr);
    });
  }

  // Update totals
  document.getElementById('totalIncl').textContent = '£' + summary.total_incl.toFixed(2);
  document.getElementById('taxAmount').textContent  = '£' + summary.tax_amount.toFixed(2);
  document.getElementById('totalExcl').textContent  = '£' + summary.total_excl.toFixed(2);

  // Bind qty buttons
  document.querySelectorAll('.btn-qty').forEach(btn => {
    btn.addEventListener('click', () => {
      const id    = btn.dataset.id;
      const delta = parseInt(btn.dataset.delta);
      apiUpdate(id, (cart[id] ?? 0) + delta);
    });
  });

  // Bind remove buttons
  document.querySelectorAll('.btn-remove').forEach(btn => {
    btn.addEventListener('click', () => apiRemove(btn.dataset.id));
  });
}

// ── CSRF helper ─────────────────────────────────────────────────────
async function csrfToken() {
  // CI4 injects csrf cookie; read it for AJAX posts
  const match = document.cookie.match(/csrf_cookie_name=([^;]+)/);
  return match ? match[1] : '';
}

async function postJSON(url, body) {
  const res = await fetch(BASE_URL + url, {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest' },
    body: new URLSearchParams(body),
  });
  return res.json();
}

async function apiAdd(itemId) {
  const json = await postJSON('cart/add', { item_id: itemId });
  if (json.status === 'success') { cart = json.cart; summary = json.summary; renderCart(); }
}

async function apiUpdate(itemId, qty) {
  const json = await postJSON('cart/update', { item_id: itemId, qty });
  if (json.status === 'success') { cart = json.cart; summary = json.summary; renderCart(); }
}

async function apiRemove(itemId) {
  const json = await postJSON('cart/remove', { item_id: itemId });
  if (json.status === 'success') { cart = json.cart; summary = json.summary; renderCart(); }
}

async function apiClear() {
  const json = await postJSON('cart/clear', {});
  if (json.status === 'success') { cart = json.cart; summary = json.summary; renderCart(); }
}

// ── Add buttons ──────────────────────────────────────────────────────
document.querySelectorAll('.btn-add').forEach(btn => {
  btn.addEventListener('click', () => apiAdd(btn.dataset.id));
});

// ── Clear button ─────────────────────────────────────────────────────
document.getElementById('btnClear').addEventListener('click', apiClear);

// ── Initial render ───────────────────────────────────────────────────
renderCart();
</script>
SCRIPT;
?>

<?= view('layouts/footer') ?>
