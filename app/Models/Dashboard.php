<?php

namespace App\Models;

use PDO;
use Exception;
use DateTime;
use DatePeriod;
use DateInterval;

class Dashboard
{
  private $conn;

  public function __construct($conn)
  {
    $this->conn = $conn;
  }

  public function getSalesData($userId, $interval = '6')
  {
    $query = "SELECT
            DATE_FORMAT(sm.created_at, '%Y-%m') as yearMonth,
            DATE_FORMAT(sm.created_at, '%b') as month,
            SUM(CASE
                WHEN sm.type = 'in' THEN sm.quantity
                WHEN sm.type = 'out' THEN -sm.quantity
                ELSE 0
            END) as total
            FROM stock_movements sm
            WHERE sm.user_id = ? AND sm.created_at >= DATE_SUB(NOW(), INTERVAL ? MONTH)
            GROUP BY yearMonth, month
            ORDER BY yearMonth ASC";

    $stmt = $this->conn->prepare($query);
    $stmt->bindValue(1, $userId, PDO::PARAM_INT);
    $stmt->bindValue(2, $interval, PDO::PARAM_INT);
    $stmt->execute();

    $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $salesData = ['labels' => [], 'data' => []];

    // Fill in missing months with zero values
    $end = new DateTime();
    $start = new DateTime();
    $start->modify("-{$interval} months");

    $period = new DatePeriod(
      $start,
      new DateInterval('P1M'),
      $end->modify('+1 day') // Include current month
    );

    // Initialize all months with zero, maintaining order by yearMonth
    $monthData = [];
    foreach ($period as $date) {
      $yearMonth = $date->format('Y-m');
      $month = $date->format('M');
      $monthData[$yearMonth] = ['month' => $month, 'total' => 0];
    }

    // Fill in actual data
    foreach ($result as $row) {
      if (isset($monthData[$row['yearMonth']])) {
        $monthData[$row['yearMonth']]['total'] = intval($row['total']);
      }
    }

    // Maintain chronological order
    foreach ($monthData as $data) {
      $salesData['labels'][] = $data['month'];
      $salesData['data'][] = $data['total'];
    }

    return $salesData;
  }

  public function getMonthlyProductCount($userId, $month, $year)
  {
    $query = "SELECT COUNT(DISTINCT p.id) as count
             FROM products p
             LEFT JOIN stock_movements sm ON p.id = sm.product_id AND sm.user_id = ?
             WHERE p.user_id = ?
             AND (p.created_at < DATE_ADD(CONCAT(?, '-', ?, '-01'), INTERVAL 1 MONTH)
                  OR sm.created_at < DATE_ADD(CONCAT(?, '-', ?, '-01'), INTERVAL 1 MONTH))";

    $stmt = $this->conn->prepare($query);
    $stmt->bindValue(1, $userId, PDO::PARAM_INT);
    $stmt->bindValue(2, $userId, PDO::PARAM_INT);
    $stmt->bindValue(3, $year, PDO::PARAM_STR);
    $stmt->bindValue(4, $month, PDO::PARAM_STR);
    $stmt->bindValue(5, $year, PDO::PARAM_STR);
    $stmt->bindValue(6, $month, PDO::PARAM_STR);
    $stmt->execute();

    return $stmt->fetch(PDO::FETCH_ASSOC)['count'];
  }

  public function getLowStockProducts($userId)
  {
    // Get threshold from settings
    $threshold = $this->getLowStockThreshold($userId);

    // Count low stock simple/variable products
    $query = "SELECT COUNT(*) as count
             FROM products p
             WHERE p.stock <= COALESCE(p.low_stock_amount, ?) AND p.user_id = ?";

    $stmt = $this->conn->prepare($query);
    $stmt->bindValue(1, $threshold, PDO::PARAM_INT);
    $stmt->bindValue(2, $userId, PDO::PARAM_INT);
    $stmt->execute();
    $productCount = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

    // Count low stock variations
    $variationQuery = "SELECT COUNT(*) as count
                       FROM product_variations pv
                       JOIN products p ON pv.parent_id = p.id
                       WHERE pv.stock_quantity <= COALESCE(pv.low_stock_amount, ?)
                       AND p.user_id = ?";

    $stmt = $this->conn->prepare($variationQuery);
    $stmt->bindValue(1, $threshold, PDO::PARAM_INT);
    $stmt->bindValue(2, $userId, PDO::PARAM_INT);
    $stmt->execute();
    $variationCount = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

    return $productCount + $variationCount;
  }

  /**
   * Get low stock threshold from settings
   */
  private function getLowStockThreshold($userId)
  {
    try {
      require_once __DIR__ . '/../Controllers/SettingsController.php';
      return \App\Controllers\SettingsController::getSetting($this->conn, $userId, 'low_stock_threshold', 25);
    } catch (\Exception $e) {
      // Fallback to default if settings can't be retrieved
      return 25;
    }
  }

  public function getRecentActivities($userId = null, $limit = 10)
  {
    try {
      // If userId is provided and user_id column exists, filter by user
      if ($userId !== null) {
        // Check if user_id column exists
        $stmt = $this->conn->prepare("SHOW COLUMNS FROM activity_log LIKE 'user_id'");
        $stmt->execute();
        $hasUserIdColumn = $stmt->rowCount() > 0;

        if ($hasUserIdColumn) {
          $query = "SELECT * FROM activity_log 
                    WHERE user_id = ? OR user_id IS NULL
                    ORDER BY timestamp DESC 
                    LIMIT ?";

          $stmt = $this->conn->prepare($query);
          $stmt->bindValue(1, $userId, PDO::PARAM_INT);
          $stmt->bindValue(2, $limit, PDO::PARAM_INT);
        } else {
          // Fallback to general query if user_id column doesn't exist
          $query = "SELECT * FROM activity_log 
                    ORDER BY timestamp DESC 
                    LIMIT ?";

          $stmt = $this->conn->prepare($query);
          $stmt->bindValue(1, $limit, PDO::PARAM_INT);
        }
      } else {
        // General query for all activities
        $query = "SELECT * FROM activity_log 
                  ORDER BY timestamp DESC 
                  LIMIT ?";

        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(1, $limit, PDO::PARAM_INT);
      }

      $stmt->execute();

      return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
      error_log("Error getting recent activities: " . $e->getMessage());
      return [];
    }
  }
}
