<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */

// ── Task 2: Orders API ───────────────────────────────────────────────
$routes->get('/', 'OrderController::index');
$routes->get('orders',              'OrderController::index');
$routes->get('api/orders',          'OrderController::apiOrders');
$routes->get('api/orders/(:num)',   'OrderController::apiOrderDetail/$1');

// ── Task 3: Cart ─────────────────────────────────────────────────────
$routes->get( 'cart',               'CartController::index');
$routes->post('cart/add',           'CartController::add');
$routes->post('cart/update',        'CartController::update');
$routes->post('cart/remove',        'CartController::remove');
$routes->post('cart/clear',         'CartController::clear');
