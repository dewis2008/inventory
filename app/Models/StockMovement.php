<?php

namespace App\Models;

use App\Helpers\DatabaseSchemaHelper;
use PDO;
use Exception;

require_once __DIR__ . '/../Helpers/DatabaseSchemaHelper.php';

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

    // Add user filtering if column exists
    $userWhere = DatabaseSchemaHelper::getUserWhereClause($this->conn, 'stock_movements', $userId, 'sm');
    if ($userWhere) {
      $sql .= $userWhere;
      $params[] = $userId;
    }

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
      $sql = "SELECT stock FROM products WHERE id = ?";
      $params = [$productId];

      $userWhere = DatabaseSchemaHelper::getUserWhereClause($this->conn, 'products', $userId);
      if ($userWhere) {
        $sql .= $userWhere;
        $params[] = $userId;
      }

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

      // Insert movement with adaptive columns
      $baseColumns = ['product_id', 'quantity', 'type', 'reference', 'notes'];
      $columns = DatabaseSchemaHelper::getInsertColumns($this->conn, 'stock_movements', $baseColumns, $userId);
      $values = DatabaseSchemaHelper::getInsertValues($this->conn, 'stock_movements', [$productId, $quantity, $type, $reference, $notes], $userId);
      $placeholders = DatabaseSchemaHelper::getInsertPlaceholders($this->conn, 'stock_movements', count($baseColumns), $userId);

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
                    WHERE id = ?";

      $params = [$quantity, $productId];

      $userWhere = DatabaseSchemaHelper::getUserWhereClause($this->conn, 'products', $userId);
      if ($userWhere) {
        $sql .= $userWhere;
        $params[] = $userId;
      }

      $stmt = $this->conn->prepare($sql);
      foreach ($params as $i => $param) {
        $stmt->bindValue($i + 1, $param, PDO::PARAM_INT);
      }

      if (!$stmt->execute()) {
        throw new Exception('Failed to update product stock');
      }

      $this->conn->commit();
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

    // Add user filtering if column exists
    $userWhere = DatabaseSchemaHelper::getUserWhereClause($this->conn, 'stock_movements', $userId, 'sm');
    if ($userWhere) {
      $sql .= $userWhere;
      $params[] = $userId;
    }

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

  public function countSearchResults($userId, $search)
  {
    $sql = "SELECT COUNT(*) as count 
            FROM stock_movements sm
            JOIN products p ON sm.product_id = p.id 
            WHERE (p.name LIKE ? OR sm.reference LIKE ? OR sm.notes LIKE ?)";

    $params = [];
    $searchTerm = "%{$search}%";
    $params = [$searchTerm, $searchTerm, $searchTerm];

    // Add user filtering if column exists
    $userWhere = DatabaseSchemaHelper::getUserWhereClause($this->conn, 'stock_movements', $userId, 'sm');
    if ($userWhere) {
      $sql .= $userWhere;
      $params[] = $userId;
    }

    $stmt = $this->conn->prepare($sql);
    $stmt->execute($params);
    return (int)$stmt->fetch(PDO::FETCH_ASSOC)['count'];
  }

  public function getFilteredCount($userId, $filters)
  {
    $sql = "SELECT COUNT(*) as count 
            FROM stock_movements sm
            JOIN products p ON sm.product_id = p.id 
            WHERE 1=1";

    $params = [];

    // Add user filtering if column exists
    $userWhere = DatabaseSchemaHelper::getUserWhereClause($this->conn, 'stock_movements', $userId, 'sm');
    if ($userWhere) {
      $sql .= $userWhere;
      $params[] = $userId;
    }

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
    $sql = "SELECT COUNT(*) FROM stock_movements WHERE 1=1";
    $params = [];

    // Add user filtering if column exists
    $userWhere = DatabaseSchemaHelper::getUserWhereClause($this->conn, 'stock_movements', $userId);
    if ($userWhere) {
      $sql .= $userWhere;
      $params[] = $userId;
    }

    $stmt = $this->conn->prepare($sql);
    $stmt->execute($params);
    return (int)$stmt->fetchColumn();
  }

  /**
   * Get count of stock movements matching search term with filters
   */
  public function getSearchCount($userId, $search, $filters = [])
  {
    $sql = "SELECT COUNT(DISTINCT sm.id) FROM stock_movements sm 
            LEFT JOIN products p ON sm.product_id = p.id 
            WHERE (p.name LIKE ? OR p.sku LIKE ? OR sm.type LIKE ? OR sm.reason LIKE ?)";
    $params = ["%$search%", "%$search%", "%$search%", "%$search%"];

    // Add user filtering if column exists in stock_movements table
    $userWhere = DatabaseSchemaHelper::getUserWhereClause($this->conn, 'stock_movements', $userId);
    if ($userWhere) {
      $sql .= " AND 1=1" . str_replace(" AND ", " AND sm.", $userWhere);
      $params[] = $userId;
    }

    // Apply filters
    if (!empty($filters['type'])) {
      $sql .= " AND sm.type = ?";
      $params[] = $filters['type'];
    }

    if (!empty($filters['date_from'])) {
      $sql .= " AND DATE(sm.created_at) >= ?";
      $params[] = $filters['date_from'];
    }

    if (!empty($filters['date_to'])) {
      $sql .= " AND DATE(sm.created_at) <= ?";
      $params[] = $filters['date_to'];
    }

    $stmt = $this->conn->prepare($sql);
    $stmt->execute($params);
    return (int)$stmt->fetchColumn();
  }
}
