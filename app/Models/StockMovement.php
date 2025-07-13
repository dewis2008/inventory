<?php

namespace App\Models;

use PDO;
use Exception;

class StockMovement
{
  private $conn;

  public function __construct($conn)
  {
    $this->conn = $conn;
  }

  public function getAllMovements($limit = null, $offset = null, $filter = [], $sort = null)
  {
    $sql = "SELECT sm.*, p.name as product_name 
            FROM stock_movements sm
            JOIN products p ON sm.product_id = p.id
            WHERE 1=1";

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
      $sql .= " LIMIT :limit OFFSET :offset";
    }

    $stmt = $this->conn->prepare($sql);

    if ($limit !== null && $offset !== null) {
      $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
      $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    }

    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }

  public function createMovement($productId, $quantity, $type, $reference = null, $notes = null)
  {
    try {
      $this->conn->beginTransaction();

      // First check current stock if type is 'out'
      if ($type === 'out') {
        $sql = "SELECT stock FROM products WHERE id = :product_id";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':product_id', $productId, PDO::PARAM_INT);
        $stmt->execute();
        $currentStock = $stmt->fetchColumn();

        if ($currentStock < $quantity) {
          throw new Exception('Insufficient stock. Current stock: ' . $currentStock);
        }
      }

      // Insert movement
      $sql = "INSERT INTO stock_movements (product_id, quantity, type, reference, notes) 
                    VALUES (:product_id, :quantity, :type, :reference, :notes)";

      $stmt = $this->conn->prepare($sql);
      $stmt->bindValue(':product_id', $productId, PDO::PARAM_INT);
      $stmt->bindValue(':quantity', $quantity, PDO::PARAM_INT);
      $stmt->bindValue(':type', $type, PDO::PARAM_STR);
      $stmt->bindValue(':reference', $reference, PDO::PARAM_STR);
      $stmt->bindValue(':notes', $notes, PDO::PARAM_STR);

      if (!$stmt->execute()) {
        throw new Exception('Failed to create movement');
      }

      // Update product stock
      $sql = "UPDATE products 
                    SET stock = stock " . ($type === 'in' ? '+' : '-') . " :quantity 
                    WHERE id = :product_id";

      $stmt = $this->conn->prepare($sql);
      $stmt->bindValue(':quantity', $quantity, PDO::PARAM_INT);
      $stmt->bindValue(':product_id', $productId, PDO::PARAM_INT);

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

  public function searchMovements($search, $limit = null, $offset = null, $filter = [], $sort = null)
  {
    $sql = "SELECT sm.*, p.name as product_name 
            FROM stock_movements sm
            JOIN products p ON sm.product_id = p.id
            WHERE (p.name LIKE :search1 
            OR sm.reference LIKE :search2 
            OR sm.notes LIKE :search3)";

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
      $sql .= " LIMIT :limit OFFSET :offset";
    }

    $stmt = $this->conn->prepare($sql);
    $searchTerm = "%{$search}%";
    $stmt->bindValue(':search1', $searchTerm, PDO::PARAM_STR);
    $stmt->bindValue(':search2', $searchTerm, PDO::PARAM_STR);
    $stmt->bindValue(':search3', $searchTerm, PDO::PARAM_STR);

    if ($limit !== null && $offset !== null) {
      $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
      $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    }

    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }

  /**
   * Get the count of stock movements matching a search term
   * 
   * @param string $search The search term to look for
   * @return int The count of matching movements
   */
  public function getSearchCount($search, $filter = [])
  {
    $sql = "SELECT COUNT(*) as count
            FROM stock_movements sm
            JOIN products p ON sm.product_id = p.id
            WHERE (p.name LIKE :search1 
            OR sm.reference LIKE :search2 
            OR sm.notes LIKE :search3)";

    // Apply filters if provided
    if (!empty($filter)) {
      if (isset($filter['show_in']) && !$filter['show_in']) {
        $sql .= " AND sm.type != 'in'";
      }
      if (isset($filter['show_out']) && !$filter['show_out']) {
        $sql .= " AND sm.type != 'out'";
      }
    }

    $stmt = $this->conn->prepare($sql);
    $searchTerm = "%{$search}%";
    $stmt->bindValue(':search1', $searchTerm, PDO::PARAM_STR);
    $stmt->bindValue(':search2', $searchTerm, PDO::PARAM_STR);
    $stmt->bindValue(':search3', $searchTerm, PDO::PARAM_STR);
    $stmt->execute();
    return (int)$stmt->fetch(PDO::FETCH_ASSOC)['count'];
  }

  public function getFilteredCount($filters)
  {
    $sql = "SELECT COUNT(*) as count 
            FROM stock_movements sm
            JOIN products p ON sm.product_id = p.id 
            WHERE 1=1";

    if (isset($filters['show_in']) && !$filters['show_in']) {
      $sql .= " AND sm.type != 'in'";
    }
    if (isset($filters['show_out']) && !$filters['show_out']) {
      $sql .= " AND sm.type != 'out'";
    }

    $stmt = $this->conn->prepare($sql);
    $stmt->execute();
    return (int)$stmt->fetch(\PDO::FETCH_ASSOC)['count'];
  }

  public function count()
  {
    $stmt = $this->conn->prepare("SELECT COUNT(*) FROM stock_movements");
    $stmt->execute();
    return (int)$stmt->fetchColumn();
  }
}
