<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= esc($title ?? 'Restaurant App') ?></title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<style>
    body          { background: #f8f9fa; }
    .navbar-brand { font-weight: 700; letter-spacing: .5px; }
    .badge-status-Completed { background:#198754; }
    .badge-status-Refunded  { background:#dc3545; }
    .badge-status-Pending   { background:#ffc107; color:#000; }
</style>
</head>
<body>
<nav class="navbar navbar-dark bg-dark mb-4">
  <div class="container-fluid">
    <span class="navbar-brand"><i class="bi bi-shop"></i> RestaurantApp</span>
    <div class="d-flex gap-3">
      <a href="<?= base_url('orders') ?>" class="nav-link text-white"><i class="bi bi-receipt"></i> Orders</a>
      <a href="<?= base_url('cart') ?>"   class="nav-link text-white"><i class="bi bi-cart3"></i> Cart</a>
    </div>
  </div>
</nav>
<div class="container-fluid px-4">
