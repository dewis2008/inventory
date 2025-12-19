<?php

namespace App\Helpers;

use App\Controllers\SettingsController;
use App\Helpers\EmailHelper;

/**
 * LowStockAlertHelper
 *
 * Handles low stock email alert functionality
 */
class LowStockAlertHelper
{
  private $conn;
  private $userId;

  public function __construct($conn, $userId)
  {
    $this->conn = $conn;
    $this->userId = $userId;
  }

  /**
   * Check if low stock alerts are enabled globally
   *
   * @return bool
   */
  public function areGlobalAlertsEnabled()
  {
    $enableAlerts = SettingsController::getSetting(
      $this->conn,
      $this->userId,
      'enable_low_stock_email',
      0
    );

    return (bool)$enableAlerts;
  }

  /**
   * Get the threshold for a specific product
   * Uses product-specific threshold if set, otherwise global threshold
   *
   * @param int $productId
   * @param int|null $productLowStockAmount Product-specific threshold
   * @return int
   */
  public function getThresholdForProduct($productId, $productLowStockAmount = null)
  {
    if ($productLowStockAmount !== null && $productLowStockAmount > 0) {
      return (int)$productLowStockAmount;
    }

    $globalThreshold = SettingsController::getSetting(
      $this->conn,
      $this->userId,
      'low_stock_threshold',
      25
    );

    return (int)$globalThreshold;
  }

  /**
   * Check if a product should trigger an alert
   *
   * @param array $product Product data with stock, enable_low_stock_alert, low_stock_amount
   * @param int|null $previousStock Previous stock level (null if new product)
   * @return bool
   */
  public function shouldTriggerAlert($product, $previousStock = null)
  {
    // Check if global alerts are enabled
    if (!$this->areGlobalAlertsEnabled()) {
      return false;
    }

    // Check if per-product alert is enabled
    if (empty($product['enable_low_stock_alert'])) {
      return false;
    }

    $currentStock = (int)($product['stock'] ?? 0);
    $threshold = $this->getThresholdForProduct(
      $product['id'] ?? null,
      $product['low_stock_amount'] ?? null
    );

    // If no previous stock (new product), check if current stock is at or below threshold
    if ($previousStock === null) {
      return $currentStock <= $threshold;
    }

    // Alert only when crossing the threshold (going from above to below/at threshold)
    // This prevents duplicate alerts for products already below threshold
    return $previousStock > $threshold && $currentStock <= $threshold;
  }

  /**
   * Send low stock alert email
   *
   * @param array $product Product data
   * @return bool Success status
   */
  public function sendAlert($product)
  {
    try {
      // Get user email
      $userStmt = $this->conn->prepare("SELECT email, first_name, last_name FROM users WHERE id = ?");
      $userStmt->execute([$this->userId]);
      $user = $userStmt->fetch();

      if (!$user || empty($user['email'])) {
        error_log("Cannot send low stock alert: User email not found for user ID {$this->userId}");
        return false;
      }

      $userName = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')) ?: 'User';
      $userEmail = $user['email'];

      // Prepare email content
      $productName = htmlspecialchars($product['name'] ?? 'Unknown Product');
      $productSku = htmlspecialchars($product['sku'] ?? 'N/A');
      $currentStock = (int)($product['stock'] ?? 0);
      $threshold = $this->getThresholdForProduct(
        $product['id'] ?? null,
        $product['low_stock_amount'] ?? null
      );

      $subject = "⚠️ Low Stock Alert: {$productName}";

      $message = "
<!DOCTYPE html>
<html>
<head>
    <meta charset='UTF-8'>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background-color: #f44336; color: white; padding: 20px; text-align: center; border-radius: 5px 5px 0 0; }
        .content { background-color: #f9f9f9; padding: 30px; border: 1px solid #ddd; border-top: none; }
        .product-info { background-color: white; padding: 15px; margin: 20px 0; border-left: 4px solid #f44336; }
        .product-info h3 { margin-top: 0; color: #f44336; }
        .info-row { margin: 10px 0; }
        .info-label { font-weight: bold; color: #555; }
        .stock-warning { background-color: #fff3cd; border: 1px solid #ffc107; padding: 15px; margin: 20px 0; border-radius: 5px; }
        .footer { text-align: center; padding: 20px; color: #777; font-size: 12px; }
        .btn { display: inline-block; padding: 10px 20px; background-color: #667eea; color: white; text-decoration: none; border-radius: 5px; margin: 10px 0; }
    </style>
</head>
<body>
    <div class='container'>
        <div class='header'>
            <h1 style='margin: 0;'>⚠️ Low Stock Alert</h1>
        </div>
        <div class='content'>
            <p>Hello {$userName},</p>
            <p>This is an automated alert to inform you that one of your products has reached a low stock level.</p>

            <div class='product-info'>
                <h3>Product Details</h3>
                <div class='info-row'>
                    <span class='info-label'>Product Name:</span> {$productName}
                </div>
                <div class='info-row'>
                    <span class='info-label'>SKU:</span> {$productSku}
                </div>
                <div class='info-row'>
                    <span class='info-label'>Current Stock:</span> <strong style='color: #f44336;'>{$currentStock} units</strong>
                </div>
                <div class='info-row'>
                    <span class='info-label'>Alert Threshold:</span> {$threshold} units
                </div>
            </div>

            <div class='stock-warning'>
                <strong>⚠️ Action Required:</strong> Please reorder this product to avoid stockouts and ensure continuous availability for your customers.
            </div>

            <p style='text-align: center;'>
                <a href='" . ($_ENV['APP_URL'] ?? 'http://localhost') . "/inventory/public/products' class='btn'>View Products</a>
            </p>

            <p>Best regards,<br>Your Inventory Management System</p>
        </div>
        <div class='footer'>
            <p>This is an automated notification. Please do not reply to this email.</p>
            <p>You can manage your alert settings in the Inventory Settings section.</p>
        </div>
    </div>
</body>
</html>";

      // Send email
      $emailHelper = new EmailHelper();
      $result = $emailHelper->sendEmail(
        $userEmail,
        $userName,
        $subject,
        $message
      );

      if ($result) {
        // Log the alert
        $this->logAlert($product['id'] ?? null, $currentStock, $threshold);
        return true;
      }

      return false;
    } catch (\Exception $e) {
      error_log("Failed to send low stock alert: " . $e->getMessage());
      return false;
    }
  }

  /**
   * Log alert to activity log for tracking
   *
   * @param int|null $productId
   * @param int $stock
   * @param int $threshold
   */
  private function logAlert($productId, $stock, $threshold)
  {
    try {
      // Check if user_id column exists
      $hasUserIdColumn = $this->checkUserIdColumnExists();

      $itemName = "Product ID: {$productId} - Stock: {$stock}/{$threshold}";

      if ($hasUserIdColumn) {
        $sql = "INSERT INTO activity_log (user_id, item_type, item_name, action)
                VALUES (?, ?, ?, ?)";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([$this->userId, 'alert', $itemName, 'Low Stock Alert']);
      } else {
        $sql = "INSERT INTO activity_log (item_type, item_name, action)
                VALUES (?, ?, ?)";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute(['alert', $itemName, 'Low Stock Alert']);
      }
    } catch (\Exception $e) {
      error_log("Failed to log alert: " . $e->getMessage());
    }
  }

  /**
   * Check if the activity_log table has a user_id column
   */
  private function checkUserIdColumnExists()
  {
    try {
      $stmt = $this->conn->prepare("SHOW COLUMNS FROM activity_log LIKE 'user_id'");
      $stmt->execute();
      return $stmt->rowCount() > 0;
    } catch (\Exception $e) {
      error_log("Error checking user_id column: " . $e->getMessage());
      return false;
    }
  }

  /**
   * Check and send alerts for a product after stock update
   *
   * @param int $productId
   * @param int $newStock
   * @param int|null $previousStock
   */
  public function checkAndSendAlert($productId, $newStock, $previousStock = null)
  {
    try {
      // Get product details
      $sql = "SELECT id, name, sku, stock, low_stock_amount, enable_low_stock_alert
              FROM products
              WHERE id = ? AND user_id = ?";

      $stmt = $this->conn->prepare($sql);
      $stmt->execute([$productId, $this->userId]);
      $product = $stmt->fetch();

      if (!$product) {
        return;
      }

      // Update stock in product array for check
      $product['stock'] = $newStock;

      if ($this->shouldTriggerAlert($product, $previousStock)) {
        $this->sendAlert($product);
      }
    } catch (\Exception $e) {
      error_log("Error checking alert for product {$productId}: " . $e->getMessage());
    }
  }

  /**
   * Send low stock email for a variation
   * This method bypasses global alert checks and sends based on variation-specific settings
   *
   * @param string $variationName Display name for the variation
   * @param string $variationSku SKU of the variation
   * @param int $currentStock Current stock level
   * @param int $threshold Alert threshold
   * @return bool Success status
   */
  public function sendLowStockEmail($variationName, $variationSku, $currentStock, $threshold)
  {
    try {
      // Get user email
      $userStmt = $this->conn->prepare("SELECT email, first_name, last_name FROM users WHERE id = ?");
      $userStmt->execute([$this->userId]);
      $user = $userStmt->fetch();

      if (!$user || empty($user['email'])) {
        error_log("Cannot send low stock alert: User email not found for user ID {$this->userId}");
        return false;
      }

      $userName = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')) ?: 'User';
      $userEmail = $user['email'];

      // Prepare email content
      $productName = htmlspecialchars($variationName);
      $productSku = htmlspecialchars($variationSku ?: 'N/A');

      $subject = "⚠️ Low Stock Alert: {$productName}";

      $message = "
<!DOCTYPE html>
<html>
<head>
    <meta charset='UTF-8'>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background-color: #f44336; color: white; padding: 20px; text-align: center; border-radius: 5px 5px 0 0; }
        .content { background-color: #f9f9f9; padding: 30px; border: 1px solid #ddd; border-top: none; }
        .product-info { background-color: white; padding: 15px; margin: 20px 0; border-left: 4px solid #f44336; }
        .product-info h3 { margin-top: 0; color: #f44336; }
        .info-row { margin: 10px 0; }
        .info-label { font-weight: bold; color: #555; }
        .stock-warning { background-color: #fff3cd; border: 1px solid #ffc107; padding: 15px; margin: 20px 0; border-radius: 5px; }
        .footer { text-align: center; padding: 20px; color: #777; font-size: 12px; }
        .btn { display: inline-block; padding: 10px 20px; background-color: #667eea; color: white; text-decoration: none; border-radius: 5px; margin: 10px 0; }
        .variation-badge { display: inline-block; background-color: #667eea; color: white; padding: 3px 8px; border-radius: 3px; font-size: 11px; margin-left: 5px; }
    </style>
</head>
<body>
    <div class='container'>
        <div class='header'>
            <h1 style='margin: 0;'>⚠️ Low Stock Alert - Variation</h1>
        </div>
        <div class='content'>
            <p>Hello {$userName},</p>
            <p>This is an automated alert to inform you that one of your product variations has reached a low stock level.</p>

            <div class='product-info'>
                <h3>Variation Details <span class='variation-badge'>VARIATION</span></h3>
                <div class='info-row'>
                    <span class='info-label'>Product/Variation:</span> {$productName}
                </div>
                <div class='info-row'>
                    <span class='info-label'>SKU:</span> {$productSku}
                </div>
                <div class='info-row'>
                    <span class='info-label'>Current Stock:</span> <strong style='color: #f44336;'>{$currentStock} units</strong>
                </div>
                <div class='info-row'>
                    <span class='info-label'>Alert Threshold:</span> {$threshold} units
                </div>
            </div>

            <div class='stock-warning'>
                <strong>⚠️ Action Required:</strong> Please reorder this product variation to avoid stockouts and ensure continuous availability for your customers.
            </div>

            <p style='text-align: center;'>
                <a href='" . ($_ENV['APP_URL'] ?? 'http://localhost') . "/inventory/public/products' class='btn'>View Products</a>
            </p>

            <p>Best regards,<br>Your Inventory Management System</p>
        </div>
        <div class='footer'>
            <p>This is an automated notification. Please do not reply to this email.</p>
            <p>You can manage variation alert settings when editing the product.</p>
        </div>
    </div>
</body>
</html>";

      // Send email
      $emailHelper = new EmailHelper();
      $result = $emailHelper->sendEmail(
        $userEmail,
        $userName,
        $subject,
        $message
      );

      if ($result) {
        // Log the alert
        $this->logVariationAlert($variationName, $variationSku, $currentStock, $threshold);
        return true;
      }

      return false;
    } catch (\Exception $e) {
      error_log("Failed to send variation low stock alert: " . $e->getMessage());
      return false;
    }
  }

  /**
   * Log variation alert to activity log
   *
   * @param string $variationName
   * @param string $sku
   * @param int $stock
   * @param int $threshold
   */
  private function logVariationAlert($variationName, $sku, $stock, $threshold)
  {
    try {
      // Check if user_id column exists
      $hasUserIdColumn = $this->checkUserIdColumnExists();

      $itemName = "{$variationName} (SKU: {$sku}) - Stock: {$stock}/{$threshold}";

      if ($hasUserIdColumn) {
        $sql = "INSERT INTO activity_log (user_id, item_type, item_name, action)
                VALUES (?, ?, ?, ?)";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([$this->userId, 'alert', $itemName, 'Low Stock Alert - Variation']);
      } else {
        $sql = "INSERT INTO activity_log (item_type, item_name, action)
                VALUES (?, ?, ?)";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute(['alert', $itemName, 'Low Stock Alert - Variation']);
      }
    } catch (\Exception $e) {
      error_log("Failed to log variation alert: " . $e->getMessage());
    }
  }
}
