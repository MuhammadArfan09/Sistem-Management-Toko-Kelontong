<?php

declare(strict_types=1);

if (PHP_SAPI === 'cli-server') {
    $file = __DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if (is_file($file)) {
        return false;
    }
}

use App\Controllers\AuthController;
use App\Controllers\CashierController;
use App\Controllers\CategoryController;
use App\Controllers\CustomerController;
use App\Controllers\ExpenseController;
use App\Controllers\ReportController;
use App\Controllers\ReceivableController;
use App\Controllers\SalesController;
use App\Controllers\DashboardController;
use App\Controllers\InventoryController;
use App\Controllers\ProductController;
use App\Controllers\PurchaseController;
use App\Controllers\SupplierController;
use App\Controllers\HomeController;
use App\Controllers\SetupCheckController;
use App\Core\Router;
use App\Core\Session;

$config = require dirname(__DIR__) . '/bootstrap/app.php';

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');
header('Cache-Control: no-store');

Session::start();

$router = new Router();

$router->get('/', [HomeController::class, 'index']);

$router->get('/login', [AuthController::class, 'showLogin']);
$router->post('/login', [AuthController::class, 'login']);
$router->post('/logout', [AuthController::class, 'logout']);

$router->get('/dashboard', [DashboardController::class, 'index']);

// Kasir dan transaksi (owner dan kasir)
$router->get('/cashier', [CashierController::class, 'page']);
$router->get('/api/pos/products', [CashierController::class, 'products']);
$router->post('/api/sales', [CashierController::class, 'store']);
$router->get('/api/sales/status', [CashierController::class, 'status']);
$router->get('/api/pos/customers', [CustomerController::class, 'posList']);
$router->post('/api/customers', [CustomerController::class, 'quickAdd']);
$router->get('/sales', [SalesController::class, 'history']);
$router->get('/sales/receipt', [SalesController::class, 'receipt']);

// Produk (owner: kelola; kasir: lihat saja)
$router->get('/products', [ProductController::class, 'index']);
$router->get('/products/create', [ProductController::class, 'create']);
$router->get('/products/edit', [ProductController::class, 'edit']);
$router->post('/products', [ProductController::class, 'store']);
$router->post('/products/update', [ProductController::class, 'update']);
$router->post('/products/toggle', [ProductController::class, 'toggle']);

// Inventaris (owner)
$router->get('/inventory', [InventoryController::class, 'index']);
$router->get('/inventory/adjust', [InventoryController::class, 'adjustForm']);
$router->post('/inventory/adjust', [InventoryController::class, 'adjust']);
$router->get('/inventory/movements', [InventoryController::class, 'movements']);

// Pemasok dan pembelian (owner)
$router->get('/suppliers', [SupplierController::class, 'index']);
$router->post('/suppliers/save', [SupplierController::class, 'save']);
$router->get('/purchases', [PurchaseController::class, 'index']);
$router->get('/purchases/create', [PurchaseController::class, 'create']);
$router->post('/purchases', [PurchaseController::class, 'store']);
$router->get('/purchases/view', [PurchaseController::class, 'show']);

// Pelanggan (owner) dan piutang (owner; kasir bila diizinkan)
$router->get('/customers', [CustomerController::class, 'index']);
$router->get('/customers/view', [CustomerController::class, 'show']);
$router->post('/customers/save', [CustomerController::class, 'save']);
$router->get('/receivables', [ReceivableController::class, 'index']);
$router->get('/receivables/view', [ReceivableController::class, 'show']);
$router->post('/receivables/pay', [ReceivableController::class, 'pay']);

// Pengeluaran dan laporan (owner)
$router->get('/expenses', [ExpenseController::class, 'index']);
$router->post('/expenses/save', [ExpenseController::class, 'save']);
$router->get('/reports', [ReportController::class, 'index']);

// Kategori (owner)
$router->get('/categories', [CategoryController::class, 'index']);
$router->post('/categories/save', [CategoryController::class, 'save']);
$router->post('/categories/toggle', [CategoryController::class, 'toggle']);

// Pengujian koneksi (hanya owner, hanya APP_ENV=local)
$router->get('/setup-check', [SetupCheckController::class, 'page']);
$router->get('/api/sheets/ping', [SetupCheckController::class, 'ping']);
$router->post('/api/sheets/write-test', [SetupCheckController::class, 'writeTest']);

$router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $_SERVER['REQUEST_URI'] ?? '/');
