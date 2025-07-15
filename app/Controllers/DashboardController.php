<?php

namespace App\Controllers;

use App\Models\Dashboard;
use App\Models\Product;
use App\Models\Category;
use App\Models\Supplier;

class DashboardController
{
  private $dashboardModel;
  private $productModel;
  private $categoryModel;
  private $supplierModel;

  public function __construct($conn)
  {
    $this->dashboardModel = new Dashboard($conn);
    $this->productModel = new Product($conn);
    $this->categoryModel = new Category($conn);
    $this->supplierModel = new Supplier($conn);
  }

  public function index()
  {
    $userId = $_SESSION['user_id'] ?? null;
    if (!$userId) {
      header('Location: /inventory/public/login');
      exit();
    }

    // Get sales data
    $salesData = $this->dashboardModel->getSalesData($userId);

    // Get current and last month counts
    $currentMonth = date('m');
    $currentYear = date('Y');
    $lastMonth = date('m', strtotime('-1 month'));
    $lastYear = date('Y', strtotime('-1 month'));

    $currentMonthCount = $this->dashboardModel->getMonthlyProductCount($userId, $currentMonth, $currentYear);
    $lastMonthCount = $this->dashboardModel->getMonthlyProductCount($userId, $lastMonth, $lastYear);

    // Calculate percentage change
    $percentageChange = 0;
    if ($lastMonthCount > 0) {
      $percentageChange = (($currentMonthCount - $lastMonthCount) / $lastMonthCount) * 100;
    }

    // Get totals without caching - these are simple COUNT queries
    $totalProducts = $this->productModel->count($userId);
    $totalCategories = $this->categoryModel->count($userId);
    $totalSuppliers = $this->supplierModel->count($userId);
    $lowStock = $this->dashboardModel->getLowStockProducts($userId);

    // Get recent activities
    $recentActivities = $this->dashboardModel->getRecentActivities($userId, 10);

    // Prepare data for the view
    $viewData = [
      'salesData' => $salesData,
      'totalProducts' => $totalProducts,
      'totalCategories' => $totalCategories,
      'totalSuppliers' => $totalSuppliers,
      'lowStock' => $lowStock,
      'percentageChange' => $percentageChange,
      'recentActivities' => $recentActivities
    ];

    require_once __DIR__ . '/../Views/dashboard/index.php';
  }

  public function getChartData($period)
  {
    $userId = $_SESSION['user_id'] ?? null;
    if (!$userId) {
      return ['success' => false, 'message' => 'Authentication required'];
    }

    // Get sales data for the chart
    $salesData = $this->dashboardModel->getSalesData($userId, $period);

    // Get current dashboard stats without caching
    $totalProducts = $this->productModel->count($userId);
    $totalCategories = $this->categoryModel->count($userId);
    $totalSuppliers = $this->supplierModel->count($userId);
    $lowStock = $this->dashboardModel->getLowStockProducts($userId);

    // Calculate percentage change
    $currentMonth = date('m');
    $currentYear = date('Y');
    $lastMonth = date('m', strtotime('-1 month'));
    $lastYear = date('Y', strtotime('-1 month'));

    $currentMonthCount = $this->dashboardModel->getMonthlyProductCount($userId, $currentMonth, $currentYear);
    $lastMonthCount = $this->dashboardModel->getMonthlyProductCount($userId, $lastMonth, $lastYear);

    $percentageChange = 0;
    if ($lastMonthCount > 0) {
      $percentageChange = (($currentMonthCount - $lastMonthCount) / $lastMonthCount) * 100;
    }

    return [
      'success' => true,
      'data' => $salesData,
      'totalProducts' => $totalProducts,
      'totalCategories' => $totalCategories,
      'totalSuppliers' => $totalSuppliers,
      'lowStock' => $lowStock,
      'percentageChange' => $percentageChange
    ];
  }
}
