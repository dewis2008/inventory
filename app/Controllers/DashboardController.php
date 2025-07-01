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
    // Get sales data
    $salesData = $this->dashboardModel->getSalesData();

    // Get current and last month counts
    $currentMonth = date('m');
    $currentYear = date('Y');
    $lastMonth = date('m', strtotime('-1 month'));
    $lastYear = date('Y', strtotime('-1 month'));

    $currentMonthCount = $this->dashboardModel->getMonthlyProductCount($currentMonth, $currentYear);
    $lastMonthCount = $this->dashboardModel->getMonthlyProductCount($lastMonth, $lastYear);

    // Calculate percentage change
    $percentageChange = 0;
    if ($lastMonthCount > 0) {
      $percentageChange = (($currentMonthCount - $lastMonthCount) / $lastMonthCount) * 100;
    }

    // Get totals without caching - these are simple COUNT queries
    $totalProducts = count($this->productModel->getAllProducts());
    $totalCategories = count($this->categoryModel->getAllCategories());
    $totalSuppliers = count($this->supplierModel->getAllSuppliers());
    $lowStock = $this->dashboardModel->getLowStockProducts();

    // Get recent activities
    $recentActivities = $this->dashboardModel->getRecentActivities(10);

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
    // Get sales data for the chart
    $salesData = $this->dashboardModel->getSalesData($period);

    // Get current dashboard stats without caching
    $totalProducts = count($this->productModel->getAllProducts());
    $totalCategories = count($this->categoryModel->getAllCategories());
    $totalSuppliers = count($this->supplierModel->getAllSuppliers());
    $lowStock = $this->dashboardModel->getLowStockProducts();

    // Calculate percentage change
    $currentMonth = date('m');
    $currentYear = date('Y');
    $lastMonth = date('m', strtotime('-1 month'));
    $lastYear = date('Y', strtotime('-1 month'));

    $currentMonthCount = $this->dashboardModel->getMonthlyProductCount($currentMonth, $currentYear);
    $lastMonthCount = $this->dashboardModel->getMonthlyProductCount($lastMonth, $lastYear);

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
