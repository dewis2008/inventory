<?php
session_start();
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../config/database.php';

use App\Controllers\ProductController;
use App\Controllers\CategoryController;
use App\Controllers\SupplierController;

$conn = getConnection();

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
} elseif (preg_match('/^inventory\/public\/products\/delete\/(\d+)$/', $uri, $matches)) {
  $controller = new ProductController($conn);
  $controller->delete($matches[1]);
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
} elseif (preg_match('/^inventory\/public\/categories\/delete\/(\d+)$/', $uri, $matches)) {
  $controller = new CategoryController($conn);
  $controller->delete($matches[1]);
}
// Supplier routes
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
} elseif (preg_match('/^inventory\/public\/suppliers\/delete\/(\d+)$/', $uri, $matches)) {
  $controller = new SupplierController($conn);
  $controller->delete($matches[1]);
} else {
  header("HTTP/1.0 404 Not Found");
  echo "404 Not Found";
}
