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

  public function getSalesData($interval = '6')
  {
    $query = "SELECT 
            DATE_FORMAT(created_at, '%Y-%m') as yearMonth,
            DATE_FORMAT(created_at, '%b') as month,
            SUM(CASE 
                WHEN type = 'in' THEN quantity 
                WHEN type = 'out' THEN -quantity 
                ELSE 0 
            END) as total
            FROM stock_movements 
            WHERE created_at >= DATE_SUB(NOW(), INTERVAL ? MONTH)
            GROUP BY yearMonth, month
            ORDER BY yearMonth ASC";

    $stmt = $this->conn->prepare($query);
    $stmt->bindValue(1, $interval, PDO::PARAM_INT);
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
      $end
    );

    // Initialize all months with zero
    $monthData = [];
    foreach ($period as $date) {
      $month = $date->format('M');
      $monthData[$month] = 0;
    }

    // Fill in actual data
    foreach ($result as $row) {
      $monthData[$row['month']] = intval($row['total']);
    }

    // Maintain chronological order
    foreach ($monthData as $month => $total) {
      $salesData['labels'][] = $month;
      $salesData['data'][] = $total;
    }

    return $salesData;
  }

  public function getMonthlyProductCount($month, $year)
  {
    $query = "SELECT COUNT(*) as count 
                 FROM products 
                 WHERE MONTH(created_at) = :month 
                 AND YEAR(created_at) = :year";

    $stmt = $this->conn->prepare($query);
    $stmt->bindParam(':month', $month);
    $stmt->bindParam(':year', $year);
    $stmt->execute();

    return $stmt->fetch(PDO::FETCH_ASSOC)['count'];
  }

  public function getLowStockProducts()
  {
    $query = "SELECT COUNT(*) as count 
             FROM products 
             WHERE stock <= :threshold";

    $stmt = $this->conn->prepare($query);
    $stmt->bindValue(':threshold', LOW_STOCK_THRESHOLD);
    $stmt->execute();

    return $stmt->fetch(PDO::FETCH_ASSOC)['count'];
  }

  public function getRecentActivities($limit = 10)
  {
    try {
      $query = "SELECT * FROM activity_log 
                 ORDER BY timestamp DESC 
                 LIMIT :limit";

      $stmt = $this->conn->prepare($query);
      $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
      $stmt->execute();

      return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
      error_log("Error getting recent activities: " . $e->getMessage());
      return [];
    }
  }
}
