<?php

namespace App\Helpers;

use Exception;

/**
 * TenantLimitHelper
 * 
 * Centralized helper for checking tenant resource limits
 * Eliminates duplicate limit checking logic across models
 */
class TenantLimitHelper
{
  /**
   * Check if user has reached the limit for a specific entity type
   * 
   * @param int $userId User ID
   * @param string $entityType Entity type (e.g., 'product', 'category', 'supplier')
   * @param callable $countCallback Callback function to count current entities
   * @return void
   * @throws Exception If limit is reached
   */
  public static function checkLimit(int $userId, string $entityType, callable $countCallback): void
  {
    try {
      // Get current tenant ID from session or context
      $tenantId = $_SESSION['tenant_id'] ?? null;
      if (!$tenantId) {
        // If no tenant context, skip limit check (for backwards compatibility)
        return;
      }

      // Get tenant configurations
      $masterConn = getMasterConnection();
      require_once __DIR__ . '/../Models/Tenant.php';
      $tenantModel = new \App\Models\Tenant($masterConn);
      $configs = $tenantModel->getTenantConfigurations($tenantId);

      // Determine the config key based on entity type
      $configKey = 'max_' . $entityType . 's';

      // Check if limit exists in configuration
      if (!isset($configs[$configKey])) {
        // No limit configured, allow creation
        return;
      }

      $maxLimit = (int)$configs[$configKey];

      // Count current entities using the provided callback
      $currentCount = $countCallback();

      // Check if limit is reached
      if ($currentCount >= $maxLimit) {
        $entityName = ucfirst($entityType);
        throw new Exception(
          "{$entityName} limit reached. You can have a maximum of {$maxLimit} {$entityType}s. " .
            "Please delete some {$entityType}s or upgrade your plan to add more."
        );
      }
    } catch (Exception $e) {
      // If it's our custom limit exception, re-throw it
      if (strpos($e->getMessage(), 'limit reached') !== false) {
        throw $e;
      }
      // For other errors (like missing tenant info), log and continue
      error_log("Error checking {$entityType} limit: " . $e->getMessage());
    }
  }

  /**
   * Get the current limit for an entity type
   * 
   * @param string $entityType Entity type
   * @return int|null Limit value or null if not set
   */
  public static function getLimit(string $entityType): ?int
  {
    try {
      $tenantId = $_SESSION['tenant_id'] ?? null;
      if (!$tenantId) {
        return null;
      }

      $masterConn = getMasterConnection();
      require_once __DIR__ . '/../Models/Tenant.php';
      $tenantModel = new \App\Models\Tenant($masterConn);
      $configs = $tenantModel->getTenantConfigurations($tenantId);

      $configKey = 'max_' . $entityType . 's';
      return isset($configs[$configKey]) ? (int)$configs[$configKey] : null;
    } catch (Exception $e) {
      error_log("Error getting {$entityType} limit: " . $e->getMessage());
      return null;
    }
  }

  /**
   * Check if user is close to reaching their limit (within 80%)
   * 
   * @param int $userId User ID
   * @param string $entityType Entity type
   * @param callable $countCallback Callback to count current entities
   * @return bool True if close to limit
   */
  public static function isNearLimit(int $userId, string $entityType, callable $countCallback): bool
  {
    $limit = self::getLimit($entityType);
    if (!$limit) {
      return false;
    }

    $currentCount = $countCallback();
    return $currentCount >= ($limit * 0.8);
  }
}
