<?php

namespace App\Models;

use PDO;
use Exception;
use App\Helpers\LowStockAlertHelper;

class StockMovement
{
  private $conn;

  public function __construct($conn)
  {
    $this->conn = $conn;
  }

  public function getAllMovements($userId, $limit = null, $offset = null, $filter = [], $sort = null)
  {
    $sql = "SELECT sm.*, p.name as product_name 
            FROM stock_movements sm
            JOIN products p ON sm.product_id = p.id
            WHERE 1=1";

    $params = [];

    // Add user filtering
    $sql .= " AND sm.user_id = ?";
    $params[] = $userId;

    // Apply filters if provided
    if (!empty($filter)) {
      if (isset($filter['show_in']) && !$filter['show_in']) {
        $sql .= " AND sm.type != 'in'";
      }
      if (isset($filter['show_out']) && !$filter['show_out']) {
        $sql .= " AND sm.type != 'out'";
      }
    }

    // Add sorting
    if ($sort && is_array($sort) && !empty($sort['column']) && !empty($sort['direction'])) {
      $validColumns = [
        'product_name' => 'p.name',
        'type' => 'sm.type',
        'quantity' => 'sm.quantity',
        'reference' => 'sm.reference',
        'created_at' => 'sm.created_at',
        'notes' => 'sm.notes'
      ];

      $column = $validColumns[$sort['column']] ?? 'sm.created_at';
      $direction = strtoupper($sort['direction']) === 'ASC' ? 'ASC' : 'DESC';

      $sql .= " ORDER BY {$column} {$direction}";
    } else {
      // Default sorting
      $sql .= " ORDER BY sm.created_at DESC";
    }

    if ($limit !== null && $offset !== null) {
      $sql .= " LIMIT ? OFFSET ?";
      $params[] = $limit;
      $params[] = $offset;
    }

    $stmt = $this->conn->prepare($sql);

    // Bind all parameters
    foreach ($params as $i => $param) {
      $stmt->bindValue($i + 1, $param, is_int($param) ? PDO::PARAM_INT : PDO::PARAM_STR);
    }

    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }

  public function createMovement($userId, $productId, $quantity, $type, $reference = null, $notes = null)
  {
    try {
      $this->conn->beginTransaction();

      // First check that product belongs to user and get current stock if type is 'out'
      $sql = "SELECT stock FROM products WHERE id = ? AND user_id = ?";
      $params = [$productId, $userId];

      $stmt = $this->conn->prepare($sql);
      foreach ($params as $i => $param) {
        $stmt->bindValue($i + 1, $param, PDO::PARAM_INT);
      }
      $stmt->execute();
      $currentStock = $stmt->fetchColumn();

      if ($currentStock === false) {
        throw new Exception('Product not found or access denied');
      }

      if ($type === 'out' && $currentStock < $quantity) {
        throw new Exception('Insufficient stock. Current stock: ' . $currentStock);
      }

      // Insert movement with user_id
      $baseColumns = ['product_id', 'quantity', 'type', 'reference', 'notes'];
      $columns = array_merge(['user_id'], $baseColumns);
      $values = array_merge([$userId], [$productId, $quantity, $type, $reference, $notes]);
      $placeholders = str_repeat('?,', count($columns) - 1) . '?';

      $sql = "INSERT INTO stock_movements (" . implode(', ', $columns) . ") VALUES ({$placeholders})";
      $stmt = $this->conn->prepare($sql);

      foreach ($values as $i => $value) {
        $stmt->bindValue($i + 1, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
      }

      if (!$stmt->execute()) {
        throw new Exception('Failed to create movement');
      }

      // Update product stock
      $sql = "UPDATE products
                    SET stock = stock " . ($type === 'in' ? '+' : '-') . " ?
                    WHERE id = ? AND user_id = ?";

      $params = [$quantity, $productId, $userId];

      $stmt = $this->conn->prepare($sql);
      foreach ($params as $i => $param) {
        $stmt->bindValue($i + 1, $param, PDO::PARAM_INT);
      }

      if (!$stmt->execute()) {
        throw new Exception('Failed to update product stock');
      }

      $this->conn->commit();

      // Check and send low stock alert if needed (after successful commit)
      $newStock = $type === 'in' ? $currentStock + $quantity : $currentStock - $quantity;
      $this->checkLowStockAlert($userId, $productId, $newStock, $currentStock);

      return ['success' => true];
    } catch (Exception $e) {
      if ($this->conn->inTransaction()) {
        $this->conn->rollBack();
      }
      return ['success' => false, 'message' => $e->getMessage()];
    }
  }

  public function searchMovements($userId, $search, $limit = null, $offset = null, $filter = [], $sort = null)
  {
    $sql = "SELECT sm.*, p.name as product_name
            FROM stock_movements sm
            JOIN products p ON sm.product_id = p.id
            WHERE (p.name LIKE ? OR sm.reference LIKE ? OR sm.notes LIKE ?)";

    $params = [];
    $searchTerm = "%{$search}%";
    $params = [$searchTerm, $searchTerm, $searchTerm];

    // Add user filtering
    $sql .= " AND sm.user_id = ?";
    $params[] = $userId;

    // Apply filters if provided
    if (!empty($filter)) {
      if (isset($filter['show_in']) && !$filter['show_in']) {
        $sql .= " AND sm.type != 'in'";
      }
      if (isset($filter['show_out']) && !$filter['show_out']) {
        $sql .= " AND sm.type != 'out'";
      }
    }

    // Add sorting
    if ($sort && is_array($sort) && !empty($sort['column']) && !empty($sort['direction'])) {
      $validColumns = [
        'product_name' => 'p.name',
        'type' => 'sm.type',
        'quantity' => 'sm.quantity',
        'reference' => 'sm.reference',
        'created_at' => 'sm.created_at',
        'notes' => 'sm.notes'
      ];

      $column = $validColumns[$sort['column']] ?? 'sm.created_at';
      $direction = strtoupper($sort['direction']) === 'ASC' ? 'ASC' : 'DESC';

      $sql .= " ORDER BY {$column} {$direction}";
    } else {
      $sql .= " ORDER BY sm.created_at DESC";
    }

    if ($limit !== null && $offset !== null) {
      $sql .= " LIMIT ? OFFSET ?";
      $params[] = $limit;
      $params[] = $offset;
    }

    $stmt = $this->conn->prepare($sql);

    foreach ($params as $i => $param) {
      $stmt->bindValue($i + 1, $param, is_int($param) ? PDO::PARAM_INT : PDO::PARAM_STR);
    }

    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }

  public function getFilteredCount($userId, $filters)
  {
    $sql = "SELECT COUNT(*) as count 
            FROM stock_movements sm
            JOIN products p ON sm.product_id = p.id 
            WHERE 1=1";

    $params = [];

    // Add user filtering
    $sql .= " AND sm.user_id = ?";
    $params[] = $userId;

    if (isset($filters['show_in']) && !$filters['show_in']) {
      $sql .= " AND sm.type != 'in'";
    }
    if (isset($filters['show_out']) && !$filters['show_out']) {
      $sql .= " AND sm.type != 'out'";
    }

    $stmt = $this->conn->prepare($sql);
    $stmt->execute($params);
    return (int)$stmt->fetch(PDO::FETCH_ASSOC)['count'];
  }

  public function count($userId)
  {
    $sql = "SELECT COUNT(*) FROM stock_movements WHERE user_id = ?";
    $params = [$userId];

    $stmt = $this->conn->prepare($sql);
    $stmt->execute($params);
    return (int)$stmt->fetchColumn();
  }

  /**
   * Get count of stock movements matching search term with filters
   */
  public function getSearchCount($userId, $search, $filters = [])
  {
    $sql = "SELECT COUNT(*) as count
            FROM stock_movements sm
            JOIN products p ON sm.product_id = p.id
            WHERE (p.name LIKE ? OR sm.reference LIKE ? OR sm.notes LIKE ?)";

    $params = [];
    $searchTerm = "%{$search}%";
    $params = [$searchTerm, $searchTerm, $searchTerm];

    // Add user filtering
    $sql .= " AND sm.user_id = ?";
    $params[] = $userId;

    // Apply filters if provided
    if (!empty($filters)) {
      if (isset($filters['show_in']) && !$filters['show_in']) {
        $sql .= " AND sm.type != 'in'";
      }
      if (isset($filters['show_out']) && !$filters['show_out']) {
        $sql .= " AND sm.type != 'out'";
      }
    }

    $stmt = $this->conn->prepare($sql);
    $stmt->execute($params);
    return (int)$stmt->fetch(PDO::FETCH_ASSOC)['count'];
  }

  /**
   * Check and send low stock alert for a product
   *
   * @param int $userId
   * @param int $productId
   * @param int $newStock New stock level
   * @param int $previousStock Previous stock level
   */
  private function checkLowStockAlert($userId, $productId, $newStock, $previousStock)
  {
    try {
      $alertHelper = new LowStockAlertHelper($this->conn, $userId);
      $alertHelper->checkAndSendAlert($productId, $newStock, $previousStock);
    } catch (\Exception $e) {
      // Log error but don't fail the stock movement
      error_log("Error checking low stock alert: " . $e->getMessage());
    }
  }
}
