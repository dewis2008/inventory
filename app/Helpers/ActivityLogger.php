<?php

namespace App\Helpers;

use App\Models\Product;
use App\Models\Category;
use App\Models\Supplier;
use App\Models\Dashboard;
use WebSocket\Client;

class ActivityLogger
{
  private static $conn;

  public static function setConnection($conn)
  {
    self::$conn = $conn;
  }

  public static function log($itemType, $itemName, $action, $details = null)
  {
    try {
      if (!self::$conn) {
        throw new \Exception("Database connection not established");
      }

      if ($itemType === 'stock movement') {
        if ($details) {
          $direction = $details['type'] === 'in' ? 'added to' : 'removed from';
          $itemName = "{$details['quantity']} units {$direction} {$itemName}";
          $action = '';
        }
      }

      $query = "INSERT INTO activity_log (item_type, item_name, action) 
                 VALUES (:item_type, :item_name, :action)";

      $stmt = self::$conn->prepare($query);
      $stmt->bindParam(':item_type', $itemType);
      $stmt->bindParam(':item_name', $itemName);
      $stmt->bindParam(':action', $action);

      if ($stmt->execute()) {
        // Get the latest activities after logging
        $dashboardModel = new Dashboard(self::$conn);
        $recentActivities = $dashboardModel->getRecentActivities(10);

        // Broadcast through WebSocket
        self::broadcastDashboardUpdate([
          'recentActivities' => $recentActivities
        ]);

        return true;
      }
      return false;
    } catch (\Exception $e) {
      error_log("Error logging activity: " . $e->getMessage());
      return false;
    }
  }

  public static function broadcastDashboardUpdate($additionalData = [])
  {
    try {
      if (!self::$conn) {
        throw new \Exception("Database connection not established");
      }

      $productModel = new Product(self::$conn);
      $dashboardModel = new Dashboard(self::$conn);
      $categoryModel = new Category(self::$conn);
      $supplierModel = new Supplier(self::$conn);

      $stats = array_merge([
        'totalProducts' => count($productModel->getAllProducts()),
        'lowStock' => $dashboardModel->getLowStockProducts(),
        'totalCategories' => count($categoryModel->getAllCategories()),
        'totalSuppliers' => count($supplierModel->getAllSuppliers()),
        'chartData' => $dashboardModel->getSalesData('6')
      ], $additionalData);

      $client = new Client('ws://localhost:8080');
      $client->send(json_encode($stats));
      $client->close();

      return true;
    } catch (\Exception $e) {
      error_log("Error broadcasting dashboard update: " . $e->getMessage());
      return false;
    }
  }
}
