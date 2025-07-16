<?php

namespace App\Models;

use PDO;
use Exception;

class Tenant
{
  private $conn;

  public function __construct($conn)
  {
    $this->conn = $conn;
  }

  /**
   * Get all tenants with pagination and filtering
   */
  public function getAllTenants($page = 1, $limit = 20, $search = '', $status = '')
  {
    $offset = ($page - 1) * $limit;

    $sql = "SELECT t.*, gu.email as admin_email, gu.first_name, gu.last_name
                FROM tenants t
                LEFT JOIN global_users gu ON t.admin_user_id = gu.id
                WHERE 1=1";

    $params = [];

    if (!empty($search)) {
      $sql .= " AND (t.name LIKE ? OR t.database_name LIKE ? OR gu.email LIKE ?)";
      $searchTerm = "%{$search}%";
      $params[] = $searchTerm;
      $params[] = $searchTerm;
      $params[] = $searchTerm;
    }

    if (!empty($status)) {
      $sql .= " AND t.status = ?";
      $params[] = $status;
    }

    $sql .= " ORDER BY t.created_at DESC LIMIT ? OFFSET ?";
    $params[] = $limit;
    $params[] = $offset;

    $stmt = $this->conn->prepare($sql);
    foreach ($params as $i => $param) {
      $stmt->bindValue($i + 1, $param, is_int($param) ? PDO::PARAM_INT : PDO::PARAM_STR);
    }

    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }

  /**
   * Get tenant count with optional filtering
   */
  public function getTenantCount($search = '', $status = '')
  {
    $sql = "SELECT COUNT(*) FROM tenants t
                LEFT JOIN global_users gu ON t.admin_user_id = gu.id
                WHERE 1=1";

    $params = [];

    if (!empty($search)) {
      $sql .= " AND (t.name LIKE ? OR t.database_name LIKE ? OR gu.email LIKE ?)";
      $searchTerm = "%{$search}%";
      $params[] = $searchTerm;
      $params[] = $searchTerm;
      $params[] = $searchTerm;
    }

    if (!empty($status)) {
      $sql .= " AND t.status = ?";
      $params[] = $status;
    }

    $stmt = $this->conn->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchColumn();
  }

  /**
   * Get tenant by ID
   */
  public function getTenantById($tenantId)
  {
    $sql = "SELECT t.*, gu.email as admin_email, gu.first_name, gu.last_name
                FROM tenants t
                LEFT JOIN global_users gu ON t.admin_user_id = gu.id
                WHERE t.id = ?";

    $stmt = $this->conn->prepare($sql);
    $stmt->execute([$tenantId]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
  }

  /**
   * Update tenant domain
   */
  public function updateTenantDomain($tenantId, $domain)
  {
    $sql = "UPDATE tenants SET domain = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?";
    $stmt = $this->conn->prepare($sql);
    return $stmt->execute([$domain, $tenantId]);
  }

  /**
   * Update tenant status
   */
  public function updateTenantStatus($tenantId, $status)
  {
    $sql = "UPDATE tenants SET status = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?";
    $stmt = $this->conn->prepare($sql);
    return $stmt->execute([$status, $tenantId]);
  }

  /**
   * Log tenant action
   */
  public function logTenantAction($tenantId, $action, $details = null, $performedBy = null)
  {
    $sql = "INSERT INTO tenant_audit_log (tenant_id, action, details, performed_by, ip_address, user_agent)
                VALUES (?, ?, ?, ?, ?, ?)";

    $detailsJson = $details ? json_encode($details) : null;
    $ipAddress = $_SERVER['REMOTE_ADDR'] ?? null;
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? null;

    $stmt = $this->conn->prepare($sql);
    return $stmt->execute([
      $tenantId,
      $action,
      $detailsJson,
      $performedBy,
      $ipAddress,
      $userAgent
    ]);
  }

  /**
   * Get recent tenant activities
   */
  public function getRecentActivities($limit = 10)
  {
    $sql = "SELECT tal.*, t.name as tenant_name, gu.email as performed_by_email
                FROM tenant_audit_log tal
                LEFT JOIN tenants t ON tal.tenant_id = t.id
                LEFT JOIN global_users gu ON tal.performed_by = gu.id
                ORDER BY tal.created_at DESC
                LIMIT ?";

    $stmt = $this->conn->prepare($sql);
    $stmt->bindValue(1, $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }

  /**
   * Get tenant by domain
   */
  public function getTenantByDomain($domain)
  {
    $sql = "SELECT t.*, gu.email as admin_email, gu.first_name, gu.last_name
                FROM tenants t
                LEFT JOIN global_users gu ON t.admin_user_id = gu.id
                WHERE t.domain = ? AND t.status = 'active'";

    $stmt = $this->conn->prepare($sql);
    $stmt->execute([$domain]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
  }

  /**
   * Get tenant configurations
   */
  public function getTenantConfigurations($tenantId)
  {
    $sql = "SELECT config_key, config_value, data_type FROM tenant_configurations WHERE tenant_id = ?";
    $stmt = $this->conn->prepare($sql);
    $stmt->execute([$tenantId]);

    $configs = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
      $value = $row['config_value'];

      // Convert value based on data type
      switch ($row['data_type']) {
        case 'integer':
          $value = (int)$value;
          break;
        case 'boolean':
          $value = filter_var($value, FILTER_VALIDATE_BOOLEAN);
          break;
        case 'json':
          $value = json_decode($value, true);
          break;
        default:
          // Keep as string
          break;
      }

      $configs[$row['config_key']] = $value;
    }

    return $configs;
  }

  /**
   * Update tenant configuration
   */
  public function updateTenantConfiguration($tenantId, $configKey, $configValue, $dataType = 'string')
  {
    // Convert value to string for storage
    $stringValue = $configValue;
    if ($dataType === 'json') {
      $stringValue = json_encode($configValue);
    } elseif ($dataType === 'boolean') {
      $stringValue = $configValue ? 'true' : 'false';
    }

    $sql = "INSERT INTO tenant_configurations (tenant_id, config_key, config_value, data_type)
                VALUES (?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE
                config_value = VALUES(config_value),
                data_type = VALUES(data_type),
                updated_at = CURRENT_TIMESTAMP";

    $stmt = $this->conn->prepare($sql);
    return $stmt->execute([$tenantId, $configKey, $stringValue, $dataType]);
  }

  /**
   * Check if tenant exists and is active
   */
  public function isActiveTenant($tenantId)
  {
    $sql = "SELECT COUNT(*) FROM tenants WHERE id = ? AND status = 'active'";
    $stmt = $this->conn->prepare($sql);
    $stmt->execute([$tenantId]);
    return $stmt->fetchColumn() > 0;
  }

  /**
   * Get tenant users
   */
  public function getTenantUsers($tenantId)
  {
    $sql = "SELECT tu.*, gu.email, gu.first_name, gu.last_name
                FROM tenant_users tu
                LEFT JOIN global_users gu ON tu.user_id = gu.id
                WHERE tu.tenant_id = ? AND tu.status = 'active'
                ORDER BY tu.role, gu.first_name";

    $stmt = $this->conn->prepare($sql);
    $stmt->execute([$tenantId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }

  /**
   * Add user to tenant
   */
  public function addTenantUser($tenantId, $globalUserId, $localUserId, $role = 'user')
  {
    try {
      $this->conn->beginTransaction();

      // Add to tenant_users
      $sql = "INSERT INTO tenant_users (tenant_id, user_id, role) VALUES (?, ?, ?)";
      $stmt = $this->conn->prepare($sql);
      $stmt->execute([$tenantId, $localUserId, $role]);

      // Add to global_user_tenant_access
      $sql = "INSERT INTO global_user_tenant_access (global_user_id, tenant_id, local_user_id, role)
                    VALUES (?, ?, ?, ?)";
      $stmt = $this->conn->prepare($sql);
      $stmt->execute([$globalUserId, $tenantId, $localUserId, $role]);

      $this->conn->commit();
      return true;
    } catch (Exception $e) {
      $this->conn->rollback();
      throw $e;
    }
  }

  /**
   * Remove user from tenant
   */
  public function removeTenantUser($tenantId, $localUserId)
  {
    try {
      $this->conn->beginTransaction();

      // Update status in tenant_users
      $sql = "UPDATE tenant_users SET status = 'inactive' WHERE tenant_id = ? AND user_id = ?";
      $stmt = $this->conn->prepare($sql);
      $stmt->execute([$tenantId, $localUserId]);

      // Update status in global_user_tenant_access
      $sql = "UPDATE global_user_tenant_access SET status = 'inactive' 
                    WHERE tenant_id = ? AND local_user_id = ?";
      $stmt = $this->conn->prepare($sql);
      $stmt->execute([$tenantId, $localUserId]);

      $this->conn->commit();
      return true;
    } catch (Exception $e) {
      $this->conn->rollback();
      throw $e;
    }
  }

  /**
   * Get tenant migration status
   */
  public function getTenantMigrations($tenantId)
  {
    $sql = "SELECT * FROM tenant_migrations WHERE tenant_id = ? ORDER BY executed_at DESC";
    $stmt = $this->conn->prepare($sql);
    $stmt->execute([$tenantId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }

  /**
   * Record migration execution
   */
  public function recordMigration($tenantId, $migrationName, $version)
  {
    $sql = "INSERT INTO tenant_migrations (tenant_id, migration_name, version) VALUES (?, ?, ?)";
    $stmt = $this->conn->prepare($sql);
    return $stmt->execute([$tenantId, $migrationName, $version]);
  }
}
