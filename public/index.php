<?php
// Load security configuration and apply headers
require_once __DIR__ . '/../config/security.php';
SecurityConfig::applySecurityHeaders();

// Configure session for better security and isolation
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_secure', 0); // Set to 1 if using HTTPS
ini_set('session.entropy_length', 32);
ini_set('session.entropy_file', '/dev/urandom');
ini_set('session.hash_function', 'sha256');
ini_set('session.hash_bits_per_character', 5);

// Generate a unique session name based on the current script path
// This helps prevent session conflicts between different applications
$sessionName = 'INVENTORY_' . substr(md5(__DIR__), 0, 8);
session_name($sessionName);

session_start();
require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../config/database.php';

use App\Controllers\ProductController;
use App\Controllers\CategoryController;
use App\Controllers\SupplierController;
use App\Controllers\StockMovementController;
use App\Controllers\DashboardController;
use App\Controllers\AuthController;
use App\Controllers\SettingsController;
use App\Helpers\ActivityLogger;

// Simple routing
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$uri = trim($uri, '/');

// Check if this is a public route
$publicRoutes = [
  'inventory/public/login',
  'inventory/public/register',
  'inventory/public/auth/check-duplicate-username',
  'inventory/public/auth/check-duplicate-email'
];

$isPublicRoute = in_array($uri, $publicRoutes);

// For public routes, get connection (will use master for auth)
if ($isPublicRoute) {
  $conn = getConnection();
} else {
  // For protected routes, check authentication first
  if (session_status() === PHP_SESSION_NONE) {
    session_start();
  }

  if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
    // User not authenticated, redirect to login
    // Prevent redirect loop - only redirect if not already at login
    if ($uri !== 'inventory/public/login') {
      $_SESSION['error'] = 'Please log in to access this page.';
      header('Location: /inventory/public/login');
      exit();
    }
  }

  // User is authenticated, get their tenant connection
  // For account deletion, we need special handling if tenant is being deleted
  try {
    $conn = getConnection();
  } catch (Exception $e) {
    // If we can't get tenant connection and this is account deletion, use master connection
    if (
      $uri === 'inventory/public/account/delete' &&
      strpos($e->getMessage(), 'not authenticated') !== false
    ) {
      $conn = getMasterConnection();
    } else {
      // Unexpected database error - redirect to login
      $_SESSION['error'] = 'Session error. Please log in again.';
      header('Location: /inventory/public/login');
      exit();
    }
  }
}

// Set the database connection for ActivityLogger
ActivityLogger::setConnection($conn);

// Authentication routes (public - no login required)
if ($uri === 'inventory/public/login') {
  $controller = new AuthController($conn);
  if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $controller->login();
  } else {
    $controller->showLogin();
  }
} elseif ($uri === 'inventory/public/register') {
  $controller = new AuthController($conn);
  if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $controller->register();
  } else {
    $controller->showRegister();
  }
} elseif ($uri === 'inventory/public/logout') {
  $controller = new AuthController($conn);
  $controller->logout();
} elseif ($uri === 'inventory/public/auth/check-duplicate-username') {
  $controller = new AuthController($conn);
  $controller->checkDuplicateUsername();
} elseif ($uri === 'inventory/public/auth/check-duplicate-email') {
  $controller = new AuthController($conn);
  $controller->checkDuplicateEmail();
} elseif ($uri === 'inventory/public/account/delete') {
  // Account deletion requires special handling due to tenant deletion
  try {
    AuthController::requireLogin();
    $controller = new AuthController($conn);
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
      $controller->deleteAccount();
    } else {
      $controller->showDeleteAccount();
    }
  } catch (Exception $e) {
    // If tenant context is lost during deletion process, redirect to login
    if (strpos($e->getMessage(), 'not authenticated') !== false) {
      $_SESSION['error'] = 'Session expired during account deletion. Please log in again.';
      header('Location: /inventory/public/login');
      exit();
    } else {
      throw $e;
    }
  }
}
// Protected routes (require authentication)
elseif ($uri === 'inventory/public' || $uri === 'inventory/public/products') {
  // Check authentication
  AuthController::requireLogin();
  $controller = new ProductController($conn);
  $controller->index();
} elseif ($uri === 'inventory/public/products/new') {
  AuthController::requireLogin();
  $controller = new ProductController($conn);
  $controller->create();
} elseif ($uri === 'inventory/public/products/create' && $_SERVER['REQUEST_METHOD'] === 'POST') {
  AuthController::requireLogin();
  $controller = new ProductController($conn);
  $controller->create();
} elseif (preg_match('/^inventory\/public\/products\/edit\/(\d+)$/', $uri, $matches)) {
  AuthController::requireLogin();
  $controller = new ProductController($conn);
  $controller->edit($matches[1]);
} elseif (preg_match('/^inventory\/public\/products\/details\/(\d+)$/', $uri, $matches)) {
  AuthController::requireLogin();
  $controller = new ProductController($conn);
  $controller->details($matches[1]);
} elseif (preg_match('/^inventory\/public\/products\/delete\/(\d+)$/', $uri, $matches)) {
  AuthController::requireLogin();
  $controller = new ProductController($conn);
  $controller->delete($matches[1]);
} elseif ($uri === 'inventory/public/products/bulk-delete' && $_SERVER['REQUEST_METHOD'] === 'POST') {
  AuthController::requireLogin();
  $controller = new ProductController($conn);
  $controller->bulkDelete();
} elseif ($uri === 'inventory/public/products/search-ajax') {
  AuthController::requireLogin();
  $controller = new ProductController($conn);
  $controller->searchAjax();
} elseif ($uri === 'inventory/public/products/check-duplicate' && $_SERVER['REQUEST_METHOD'] === 'POST') {
  AuthController::requireLogin();
  $controller = new ProductController($conn);
  $controller->checkDuplicate();
}
// Category routes
elseif ($uri === 'inventory/public/categories') {
  AuthController::requireLogin();
  $controller = new CategoryController($conn);
  $controller->index();
} elseif ($uri === 'inventory/public/categories/new') {
  AuthController::requireLogin();
  $controller = new CategoryController($conn);
  $controller->create();
} elseif ($uri === 'inventory/public/categories/create' && $_SERVER['REQUEST_METHOD'] === 'POST') {
  AuthController::requireLogin();
  $controller = new CategoryController($conn);
  $controller->create();
} elseif (preg_match('/^inventory\/public\/categories\/edit\/(\d+)$/', $uri, $matches)) {
  AuthController::requireLogin();
  $controller = new CategoryController($conn);
  $controller->edit($matches[1]);
} elseif (preg_match('/^inventory\/public\/categories\/details\/(\d+)$/', $uri, $matches)) {
  AuthController::requireLogin();
  $controller = new CategoryController($conn);
  $controller->details($matches[1]);
} elseif (preg_match('/^inventory\/public\/categories\/delete\/(\d+)$/', $uri, $matches)) {
  AuthController::requireLogin();
  $controller = new CategoryController($conn);
  $controller->delete($matches[1]);
} elseif ($uri === 'inventory/public/categories/bulk-delete' && $_SERVER['REQUEST_METHOD'] === 'POST') {
  AuthController::requireLogin();
  $controller = new CategoryController($conn);
  $controller->bulkDelete();
} elseif ($uri === 'inventory/public/categories/search-ajax') {
  AuthController::requireLogin();
  $controller = new CategoryController($conn);
  $controller->searchAjax();
} elseif ($uri === 'inventory/public/categories/check-duplicate' && $_SERVER['REQUEST_METHOD'] === 'POST') {
  AuthController::requireLogin();
  $controller = new CategoryController($conn);
  $controller->checkDuplicate();
}
// Supplier routes and dashboard
elseif ($uri === 'inventory/public/suppliers') {
  AuthController::requireLogin();
  $controller = new SupplierController($conn);
  $controller->index();
} elseif ($uri === 'inventory/public/suppliers/new') {
  AuthController::requireLogin();
  $controller = new SupplierController($conn);
  $controller->create();
} elseif ($uri === 'inventory/public/suppliers/create' && $_SERVER['REQUEST_METHOD'] === 'POST') {
  AuthController::requireLogin();
  $controller = new SupplierController($conn);
  $controller->create();
} elseif (preg_match('/^inventory\/public\/suppliers\/edit\/(\d+)$/', $uri, $matches)) {
  AuthController::requireLogin();
  $controller = new SupplierController($conn);
  $controller->edit($matches[1]);
} elseif (preg_match('/^inventory\/public\/suppliers\/details\/(\d+)$/', $uri, $matches)) {
  AuthController::requireLogin();
  $controller = new SupplierController($conn);
  $controller->details($matches[1]);
} elseif (preg_match('/^inventory\/public\/suppliers\/delete\/(\d+)$/', $uri, $matches)) {
  AuthController::requireLogin();
  $controller = new SupplierController($conn);
  $controller->delete($matches[1]);
} elseif ($uri === 'inventory/public/suppliers/bulk-delete' && $_SERVER['REQUEST_METHOD'] === 'POST') {
  AuthController::requireLogin();
  $controller = new SupplierController($conn);
  $controller->bulkDelete();
} elseif ($uri === 'inventory/public/suppliers/search-ajax') {
  AuthController::requireLogin();
  $controller = new SupplierController($conn);
  $controller->searchAjax();
} elseif ($uri === 'inventory/public/suppliers/check-duplicate' && $_SERVER['REQUEST_METHOD'] === 'POST') {
  AuthController::requireLogin();
  $controller = new SupplierController($conn);
  $controller->checkDuplicate();
}
// Stock Movement routes
elseif ($uri === 'inventory/public/stock-movements') {
  AuthController::requireLogin();
  $controller = new StockMovementController($conn);
  $controller->index();
} elseif ($uri === 'inventory/public/stock-movements/new') {
  AuthController::requireLogin();
  $controller = new StockMovementController($conn);
  $controller->create();
} elseif ($uri === 'inventory/public/stock-movements/create') {
  AuthController::requireLogin();
  $controller = new StockMovementController($conn);
  $controller->create();
} elseif ($uri === 'inventory/public/stock-movements/search-ajax') {
  AuthController::requireLogin();
  $controller = new StockMovementController($conn);
  $controller->searchAjax();
} elseif ($uri === 'inventory/public' || $uri === 'inventory/public/dashboard') {
  AuthController::requireLogin();
  $controller = new DashboardController($conn);
  $controller->index();
} elseif ($uri === 'inventory/public/dashboard/chart-data') {
  AuthController::requireLogin();
  $controller = new DashboardController($conn);
  $period = $_GET['period'] ?? '6';
  $data = $controller->getChartData($period);
  header('Content-Type: application/json');
  echo json_encode($data);
  exit();
} elseif ($uri === 'inventory/public/settings') {
  AuthController::requireLogin();
  $controller = new SettingsController($conn);
  $controller->index();
} elseif ($uri === 'inventory/public/settings/save-inventory' && $_SERVER['REQUEST_METHOD'] === 'POST') {
  AuthController::requireLogin();
  $controller = new SettingsController($conn);
  $controller->saveInventorySettings();
} elseif ($uri === 'inventory/public/settings/reset-inventory' && $_SERVER['REQUEST_METHOD'] === 'POST') {
  AuthController::requireLogin();
  $controller = new SettingsController($conn);
  $controller->resetInventorySettings();
} elseif ($uri === 'inventory/public/settings/get-inventory' && $_SERVER['REQUEST_METHOD'] === 'GET') {
  AuthController::requireLogin();
  $controller = new SettingsController($conn);
  $controller->getInventorySettings();
} elseif ($uri === 'inventory/public/settings/save-view-preference' && $_SERVER['REQUEST_METHOD'] === 'POST') {
  AuthController::requireLogin();
  $controller = new SettingsController($conn);
  $controller->saveViewPreference();
} else {
  // Default route - redirect to login if not authenticated, or dashboard if authenticated
  if (AuthController::isLoggedIn()) {
    header('Location: /inventory/public/dashboard');
  } else {
    header('Location: /inventory/public/login');
  }
  exit();
}
