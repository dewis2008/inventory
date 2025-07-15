<?php

namespace App\Helpers;

use App\Models\Product;
use App\Models\Category;
use App\Models\Supplier;
use App\Models\Dashboard;


class ActivityLogger
{
  private static $conn;

  public static function setConnection($conn)
  {
    self::$conn = $conn;
  }

  public static function log($itemType, $itemName, $action, $details = null, $userId = null)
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

      // Add user_id to activity log if provided
      if ($userId) {
        $query = "INSERT INTO activity_log (item_type, item_name, action, user_id) 
                   VALUES (:item_type, :item_name, :action, :user_id)";
        $stmt = self::$conn->prepare($query);
        $stmt->bindParam(':item_type', $itemType);
        $stmt->bindParam(':item_name', $itemName);
        $stmt->bindParam(':action', $action);
        $stmt->bindParam(':user_id', $userId);
      } else {
        $query = "INSERT INTO activity_log (item_type, item_name, action) 
                   VALUES (:item_type, :item_name, :action)";
        $stmt = self::$conn->prepare($query);
        $stmt->bindParam(':item_type', $itemType);
        $stmt->bindParam(':item_name', $itemName);
        $stmt->bindParam(':action', $action);
      }

      if ($stmt->execute()) {
        // Get the latest activities after logging (tenant-specific if userId provided)
        $dashboardModel = new Dashboard(self::$conn);
        $recentActivities = $userId ?
          $dashboardModel->getRecentActivities($userId, 10) :
          $dashboardModel->getRecentActivities(10);

        // Broadcast through WebSocket with user context
        self::broadcastDashboardUpdate([
          'recentActivities' => $recentActivities
        ], $userId);

        return true;
      }
      return false;
    } catch (\Exception $e) {
      error_log("Error logging activity: " . $e->getMessage());
      return false;
    }
  }

  public static function broadcastDashboardUpdate($additionalData = [], $userId = null)
  {
    // WebSocket functionality has been removed
    // This method is kept for backward compatibility but no longer performs any action
    return true;
  }
}
