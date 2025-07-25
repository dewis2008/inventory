<?php

require_once __DIR__ . '/tenant_database.php';
require_once __DIR__ . '/../app/bootstrap.php';

/**
 * Multi-Tenant Database Configuration
 * Now uses TenantDatabaseManager for tenant-specific database connections
 */

// Global variable to store current tenant context
$currentTenant = null;

/**
 * Initialize tenant context (typically called during authentication)
 */
function initializeTenant($tenantId)
{
  global $currentTenant;
  // Get tenant info directly from master database to avoid class loading issues
  try {
    $masterConn = getMasterConnection();
    $stmt = $masterConn->prepare("SELECT * FROM tenants WHERE id = ? AND status = 'active'");
    $stmt->execute([$tenantId]);
    $result = $stmt->fetch();

    if ($result === false) {
      error_log("Tenant not found or inactive: " . $tenantId);
      $currentTenant = null;
      return null;
    }

    $currentTenant = $result;
    return $currentTenant;
  } catch (Exception $e) {
    error_log("Failed to initialize tenant: " . $e->getMessage());
    $currentTenant = null;
    return null;
  }
}

/**
 * Get tenant-specific database connection
 */
function getConnection($tenantId = null)
{
  global $currentTenant;

  $manager = TenantDatabaseManager::getInstance();

  // If no tenant ID provided, use current tenant context
  if ($tenantId === null && $currentTenant !== null && is_array($currentTenant)) {
    $tenantId = $currentTenant['id'];
  }

  // If still no tenant ID, check if user is on public pages (login/register)
  if ($tenantId === null) {
    // Check if this is a public page that doesn't need tenant context
    $uri = $_SERVER['REQUEST_URI'] ?? '';
    $isPublicPage = (
      strpos($uri, '/login') !== false ||
      strpos($uri, '/register') !== false ||
      strpos($uri, 'auth') !== false
    );

    // Also check if this is account deletion in progress
    $isDeletionInProgress = (
      strpos($uri, '/account/delete') !== false
    );

    if ($isPublicPage || $isDeletionInProgress) {
      // For public pages or account deletion, return master connection (for auth operations)
      return $manager->getMasterConnection();
    }

    // For other pages, user needs to be authenticated
    throw new \Exception('Please log in to access your personal inventory.');
  }

  // Check if tenant exists before trying to get connection
  try {
    return $manager->getTenantConnection($tenantId);
  } catch (Exception $e) {
    // If tenant doesn't exist (possibly deleted during account deletion), return master connection
    if (
      strpos($e->getMessage(), 'Tenant not found') !== false ||
      strpos($e->getMessage(), 'inactive') !== false
    ) {

      // Check if this is happening during account deletion
      $uri = $_SERVER['REQUEST_URI'] ?? '';
      $isDeletionContext = (
        strpos($uri, '/account/delete') !== false ||
        strpos($uri, '/logout') !== false
      );

      if ($isDeletionContext) {
        error_log("Tenant {$tenantId} not found during deletion/logout context, using master connection");
        return $manager->getMasterConnection();
      }
    }

    // Re-throw the exception for other cases
    throw $e;
  }
}

/**
 * Get master database connection (for tenant management operations)
 */
function getMasterConnection()
{
  $manager = TenantDatabaseManager::getInstance();
  return $manager->getMasterConnection();
}

/**
 * Get current tenant information
 */
function getCurrentTenant()
{
  global $currentTenant;
  return is_array($currentTenant) ? $currentTenant : null;
}

/**
 * Legacy compatibility function - for gradual migration
 * This will use the default tenant database until migration is complete
 */
function getLegacyConnection()
{
  // Use the default tenant (ID 1) for existing functionality during migration
  return getConnection(1);
}

/**
 * Utility function to create tenant database
 * Note: Use the Tenant model directly for full tenant management operations
 */
function createTenantDatabase($tenantId, $tenantName, $adminUserId)
{
  $manager = TenantDatabaseManager::getInstance();
  return $manager->createTenantDatabase($tenantId, $tenantName, $adminUserId);
}
