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
    $sql = "SELECT sm.*, p.name as product_name,
            pv.id as variation_db_id,
            pv.sku as variation_sku,
            GROUP_CONCAT(CONCAT(pvav.value) SEPARATOR ', ') as variation_attributes
            FROM stock_movements sm
            JOIN products p ON sm.product_id = p.id
            LEFT JOIN product_variations pv ON sm.variation_id = pv.id
            LEFT JOIN product_variation_attribute_values pvav ON pv.id = pvav.variation_id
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

    // Group by movement ID to handle variation attributes aggregation
    $sql .= " GROUP BY sm.id";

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

      // Build ORDER BY clause without string interpolation
      if ($direction === 'ASC') {
        $sql .= " ORDER BY " . $column . " ASC";
      } else {
        $sql .= " ORDER BY " . $column . " DESC";
      }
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

  public function createMovement($userId, $productId, $quantity, $type, $reference = null, $notes = null, $variationId = null)
  {
    try {
      $this->conn->beginTransaction();

      // Determine if this is a variation movement
      $isVariation = !empty($variationId);
      $currentStock = 0;

      if ($isVariation) {
        // Check variation belongs to the product and get current stock
        $sql = "SELECT pv.stock_quantity, p.user_id
                FROM product_variations pv
                JOIN products p ON pv.parent_id = p.id
                WHERE pv.id = ? AND pv.parent_id = ? AND p.user_id = ?";
        $params = [$variationId, $productId, $userId];

        $stmt = $this->conn->prepare($sql);
        foreach ($params as $i => $param) {
          $stmt->bindValue($i + 1, $param, PDO::PARAM_INT);
        }
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$result) {
          throw new Exception('Variation not found or access denied');
        }

        $currentStock = $result['stock_quantity'];

        if ($type === 'out' && $currentStock < $quantity) {
          throw new Exception('Insufficient stock. Current variation stock: ' . $currentStock);
        }
      } else {
        // Check product belongs to user and get current stock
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
      }

      // Insert movement with user_id and optional variation_id
      $baseColumns = ['product_id', 'variation_id', 'quantity', 'type', 'reference', 'notes'];
      $columns = array_merge(['user_id'], $baseColumns);
      $values = array_merge([$userId], [$productId, $variationId, $quantity, $type, $reference, $notes]);
      $placeholders = str_repeat('?,', count($columns) - 1) . '?';

      $sql = "INSERT INTO stock_movements (" . implode(', ', $columns) . ") VALUES ({$placeholders})";
      $stmt = $this->conn->prepare($sql);

      foreach ($values as $i => $value) {
        $stmt->bindValue($i + 1, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
      }

      if (!$stmt->execute()) {
        throw new Exception('Failed to create movement');
      }

      // Update stock (product or variation)
      if ($isVariation) {
        $sql = "UPDATE product_variations pv
                JOIN products p ON pv.parent_id = p.id
                SET pv.stock_quantity = pv.stock_quantity " . ($type === 'in' ? '+' : '-') . " ?
                WHERE pv.id = ? AND p.user_id = ?";
        $params = [$quantity, $variationId, $userId];

        $stmt = $this->conn->prepare($sql);
        foreach ($params as $i => $param) {
          $stmt->bindValue($i + 1, $param, PDO::PARAM_INT);
        }

        if (!$stmt->execute()) {
          throw new Exception('Failed to update variation stock');
        }

        // Update parent product stock from all variations
        $productModel = new Product($this->conn);
        $productModel->updateParentStockFromVariations($userId, $productId);
      } else {
        $sql = "UPDATE products
                SET stock = stock " . ($type === 'in' ? '+' : '-') . " ?
                WHERE id = ? AND user_id = ?";
        $params = [$quantity, $productId, $userId];

        $stmt = $this->conn->prepare($sql);
        foreach ($params as $i => $param) {
          $stmt->bindValue($i + 1, $param, PDO::PARAM_INT);
        }

        if (!$stmt->execute()) {
          throw new Exception('Failed to update stock');
        }
      }

      $this->conn->commit();

      // Check and send low stock alert if needed (after successful commit)
      $newStock = $type === 'in' ? $currentStock + $quantity : $currentStock - $quantity;
      if ($isVariation) {
        $this->checkVariationLowStockAlert($userId, $variationId, $newStock, $currentStock);
      } else {
        $this->checkLowStockAlert($userId, $productId, $newStock, $currentStock);
      }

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
    $sql = "SELECT sm.*, p.name as product_name,
            pv.id as variation_db_id,
            pv.sku as variation_sku,
            GROUP_CONCAT(CONCAT(pvav.value) SEPARATOR ', ') as variation_attributes
            FROM stock_movements sm
            JOIN products p ON sm.product_id = p.id
            LEFT JOIN product_variations pv ON sm.variation_id = pv.id
            LEFT JOIN product_variation_attribute_values pvav ON pv.id = pvav.variation_id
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

    // Group by movement ID to handle variation attributes aggregation
    $sql .= " GROUP BY sm.id";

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

      // Build ORDER BY clause without string interpolation
      if ($direction === 'ASC') {
        $sql .= " ORDER BY " . $column . " ASC";
      } else {
        $sql .= " ORDER BY " . $column . " DESC";
      }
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

  /**
   * Check and send low stock alert for a variation
   *
   * @param int $userId
   * @param int $variationId
   * @param int $newStock New stock level
   * @param int $previousStock Previous stock level
   */
  private function checkVariationLowStockAlert($userId, $variationId, $newStock, $previousStock)
  {
    try {
      // Get variation details with attributes
      $sql = "SELECT pv.*, p.name as product_name,
              GROUP_CONCAT(CONCAT(pvav.value) SEPARATOR ', ') as variation_attributes
              FROM product_variations pv
              JOIN products p ON pv.parent_id = p.id
              LEFT JOIN product_variation_attribute_values pvav ON pv.id = pvav.variation_id
              WHERE pv.id = ? AND p.user_id = ?
              GROUP BY pv.id";
      $stmt = $this->conn->prepare($sql);
      $stmt->execute([$variationId, $userId]);
      $variation = $stmt->fetch(PDO::FETCH_ASSOC);

      if (!$variation || !$variation['enable_low_stock_alert']) {
        return; // No alert needed
      }

      // Get threshold (use variation-specific or global default)
      $threshold = $variation['low_stock_amount'];
      if ($threshold === null) {
        $threshold = \App\Controllers\SettingsController::getSetting($this->conn, $userId, 'low_stock_threshold', 25);
      }

      // Only send if crossing threshold downward
      if ($newStock <= $threshold && $previousStock > $threshold) {
        $alertHelper = new LowStockAlertHelper($this->conn, $userId);

        // Build variation display name with attributes
        $variationName = $variation['product_name'];
        if (!empty($variation['variation_attributes'])) {
          $variationName .= ' - ' . $variation['variation_attributes'];
        }
        if (!empty($variation['sku'])) {
          $variationName .= ' (SKU: ' . $variation['sku'] . ')';
        }

        // Send alert for the variation
        $alertHelper->sendLowStockEmail($variationName, $variation['sku'] ?? '', $newStock, $threshold);
      }
    } catch (\Exception $e) {
      // Log error but don't fail the stock movement
      error_log("Error checking variation low stock alert: " . $e->getMessage());
    }
  }
}
