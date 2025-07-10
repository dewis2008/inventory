<?php
session_start();
require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../config/database.php';

use App\Controllers\ProductController;
use App\Controllers\CategoryController;
use App\Controllers\SupplierController;
use App\Controllers\StockMovementController;
use App\Controllers\DashboardController;
use App\Helpers\ActivityLogger;

$conn = getConnection();

// Set the database connection for ActivityLogger
ActivityLogger::setConnection($conn);

// Simple routing
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$uri = trim($uri, '/');

// Routes
if ($uri === 'inventory/public' || $uri === 'inventory/public/products') {
  $controller = new ProductController($conn);
  $controller->index();
} elseif ($uri === 'inventory/public/products/new') {
  $controller = new ProductController($conn);
  $controller->create();
} elseif ($uri === 'inventory/public/products/create' && $_SERVER['REQUEST_METHOD'] === 'POST') {
  $controller = new ProductController($conn);
  $controller->create();
} elseif (preg_match('/^inventory\/public\/products\/edit\/(\d+)$/', $uri, $matches)) {
  $controller = new ProductController($conn);
  $controller->edit($matches[1]);
} elseif (preg_match('/^inventory\/public\/products\/details\/(\d+)$/', $uri, $matches)) {
  $controller = new ProductController($conn);
  $controller->details($matches[1]);
} elseif (preg_match('/^inventory\/public\/products\/delete\/(\d+)$/', $uri, $matches)) {
  $controller = new ProductController($conn);
  $controller->delete($matches[1]);
} elseif ($uri === 'inventory/public/products/bulk-delete' && $_SERVER['REQUEST_METHOD'] === 'POST') {
  $controller = new ProductController($conn);
  $controller->bulkDelete();
} elseif ($uri === 'inventory/public/products/search-ajax') {
  $controller = new ProductController($conn);
  $controller->searchAjax();
} elseif ($uri === 'inventory/public/products/check-duplicate' && $_SERVER['REQUEST_METHOD'] === 'POST') {
  $controller = new ProductController($conn);
  $controller->checkDuplicate();
}
// Category routes
elseif ($uri === 'inventory/public/categories') {
  $controller = new CategoryController($conn);
  $controller->index();
} elseif ($uri === 'inventory/public/categories/new') {
  $controller = new CategoryController($conn);
  $controller->create();
} elseif ($uri === 'inventory/public/categories/create' && $_SERVER['REQUEST_METHOD'] === 'POST') {
  $controller = new CategoryController($conn);
  $controller->create();
} elseif (preg_match('/^inventory\/public\/categories\/edit\/(\d+)$/', $uri, $matches)) {
  $controller = new CategoryController($conn);
  $controller->edit($matches[1]);
} elseif (preg_match('/^inventory\/public\/categories\/details\/(\d+)$/', $uri, $matches)) {
  $controller = new CategoryController($conn);
  $controller->details($matches[1]);
} elseif (preg_match('/^inventory\/public\/categories\/delete\/(\d+)$/', $uri, $matches)) {
  $controller = new CategoryController($conn);
  $controller->delete($matches[1]);
} elseif ($uri === 'inventory/public/categories/bulk-delete' && $_SERVER['REQUEST_METHOD'] === 'POST') {
  $controller = new CategoryController($conn);
  $controller->bulkDelete();
} elseif ($uri === 'inventory/public/categories/search-ajax') {
  $controller = new CategoryController($conn);
  $controller->searchAjax();
} elseif ($uri === 'inventory/public/categories/filter') {
  $controller = new CategoryController($conn);
  $controller->filter();
} elseif ($uri === 'inventory/public/categories/check-duplicate' && $_SERVER['REQUEST_METHOD'] === 'POST') {
  $controller = new CategoryController($conn);
  $controller->checkDuplicate();
}
// Supplier routes and dashboard
elseif ($uri === 'inventory/public/suppliers') {
  $controller = new SupplierController($conn);
  $controller->index();
} elseif ($uri === 'inventory/public/suppliers/new') {
  $controller = new SupplierController($conn);
  $controller->create();
} elseif ($uri === 'inventory/public/suppliers/create' && $_SERVER['REQUEST_METHOD'] === 'POST') {
  $controller = new SupplierController($conn);
  $controller->create();
} elseif (preg_match('/^inventory\/public\/suppliers\/edit\/(\d+)$/', $uri, $matches)) {
  $controller = new SupplierController($conn);
  $controller->edit($matches[1]);
} elseif (preg_match('/^inventory\/public\/suppliers\/details\/(\d+)$/', $uri, $matches)) {
  $controller = new SupplierController($conn);
  $controller->details($matches[1]);
} elseif (preg_match('/^inventory\/public\/suppliers\/delete\/(\d+)$/', $uri, $matches)) {
  $controller = new SupplierController($conn);
  $controller->delete($matches[1]);
} elseif ($uri === 'inventory/public/suppliers/bulk-delete' && $_SERVER['REQUEST_METHOD'] === 'POST') {
  $controller = new SupplierController($conn);
  $controller->bulkDelete();
} elseif ($uri === 'inventory/public/suppliers/search-ajax') {
  $controller = new SupplierController($conn);
  $controller->searchAjax();
} elseif ($uri === 'inventory/public/suppliers/filter') {
  $controller = new SupplierController($conn);
  $controller->filter();
} elseif ($uri === 'inventory/public/suppliers/check-duplicate' && $_SERVER['REQUEST_METHOD'] === 'POST') {
  $controller = new SupplierController($conn);
  $controller->checkDuplicate();
}
// Stock Movement routes
elseif ($uri === 'inventory/public/stock-movements') {
  $controller = new StockMovementController($conn);
  $controller->index();
} elseif ($uri === 'inventory/public/stock-movements/new') {
  $controller = new StockMovementController($conn);
  $controller->create();
} elseif ($uri === 'inventory/public/stock-movements/create') {
  $controller = new StockMovementController($conn);
  $controller->create();
} elseif ($uri === 'inventory/public/stock-movements/search-ajax') {
  $controller = new StockMovementController($conn);
  $controller->searchAjax();
} elseif ($uri === 'inventory/public/stock-movements/filter') {
  $controller = new StockMovementController($conn);
  $controller->filter();
} elseif ($uri === 'inventory/public' || $uri === 'inventory/public/dashboard') {
  $controller = new DashboardController($conn);
  $controller->index();
} elseif ($uri === 'inventory/public/dashboard/chart-data') {
  $controller = new DashboardController($conn);
  $period = $_GET['period'] ?? '6';
  $data = $controller->getChartData($period);
  header('Content-Type: application/json');
  echo json_encode($data);
  exit();
} else {
  header("HTTP/1.0 404 Not Found");
  echo "404 Not Found";
}
