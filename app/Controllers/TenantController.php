<?php

namespace App\Controllers;

use App\Models\Tenant;
use Exception;

require_once __DIR__ . '/../../config/tenant_database.php';

class TenantController
{
  private $tenantModel;
  private $masterConnection;

  public function __construct()
  {
    $this->masterConnection = getMasterConnection();
    $this->tenantModel = new Tenant($this->masterConnection);
  }

  /**
   * Create a new tenant
   */
  public function createTenant()
  {
    try {
      if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception("Invalid request method");
      }

      $name = trim($_POST['tenant_name'] ?? '');
      $adminEmail = trim($_POST['admin_email'] ?? '');
      $adminPassword = $_POST['admin_password'] ?? '';
      $adminFirstName = trim($_POST['admin_first_name'] ?? '');
      $adminLastName = trim($_POST['admin_last_name'] ?? '');
      $domain = trim($_POST['domain'] ?? '');

      // Validate inputs
      if (empty($name) || empty($adminEmail) || empty($adminPassword)) {
        throw new Exception("Tenant name, admin email, and password are required");
      }

      if (!filter_var($adminEmail, FILTER_VALIDATE_EMAIL)) {
        throw new Exception("Invalid email format");
      }

      if (strlen($adminPassword) < 8) {
        throw new Exception("Password must be at least 8 characters long");
      }

      // Hash password
      $hashedPassword = password_hash($adminPassword, PASSWORD_DEFAULT);

      // Create tenant using stored procedure
      $stmt = $this->masterConnection->prepare("
                CALL CreateTenant(?, ?, ?, ?, ?, @tenant_id, @success, @message)
            ");
      $stmt->execute([
        $name,
        $adminEmail,
        $hashedPassword,
        $adminFirstName,
        $adminLastName
      ]);

      // Get results
      $result = $this->masterConnection->query("SELECT @tenant_id as tenant_id, @success as success, @message as message")->fetch();

      if ($result['success']) {
        // Create actual tenant database and schema
        $tenantManager = \TenantDatabaseManager::getInstance();
        $dbResult = $tenantManager->createTenantDatabase(
          $result['tenant_id'],
          $name,
          1 // Admin user ID in tenant database
        );

        if ($dbResult['success']) {
          // Create admin user in tenant database
          $tenantConn = $tenantManager->getTenantConnection($result['tenant_id']);
          $this->createTenantAdminUser($tenantConn, [
            'email' => $adminEmail,
            'password_hash' => $hashedPassword,
            'first_name' => $adminFirstName,
            'last_name' => $adminLastName
          ]);

          // Update domain if provided
          if (!empty($domain)) {
            $this->tenantModel->updateTenantDomain($result['tenant_id'], $domain);
          }

          header('Content-Type: application/json');
          echo json_encode([
            'success' => true,
            'message' => 'Tenant created successfully',
            'tenant_id' => $result['tenant_id'],
            'database' => $dbResult['database']
          ]);
        } else {
          throw new Exception("Failed to create tenant database");
        }
      } else {
        throw new Exception($result['message']);
      }
    } catch (Exception $e) {
      header('Content-Type: application/json');
      http_response_code(400);
      echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
      ]);
    }
  }

  /**
   * Create admin user in tenant database
   */
  private function createTenantAdminUser($tenantConnection, $userData)
  {
    $username = explode('@', $userData['email'])[0]; // Use email prefix as username

    $stmt = $tenantConnection->prepare("
            INSERT INTO users (username, email, password_hash, first_name, last_name, status)
            VALUES (?, ?, ?, ?, ?, 'active')
        ");

    return $stmt->execute([
      $username,
      $userData['email'],
      $userData['password_hash'],
      $userData['first_name'],
      $userData['last_name']
    ]);
  }

  /**
   * List all tenants
   */
  public function listTenants()
  {
    try {
      $page = max(1, intval($_GET['page'] ?? 1));
      $limit = max(1, min(100, intval($_GET['limit'] ?? 20)));
      $search = trim($_GET['search'] ?? '');
      $status = $_GET['status'] ?? '';

      $tenants = $this->tenantModel->getAllTenants($page, $limit, $search, $status);
      $totalCount = $this->tenantModel->getTenantCount($search, $status);

      header('Content-Type: application/json');
      echo json_encode([
        'success' => true,
        'data' => $tenants,
        'pagination' => [
          'current_page' => $page,
          'total_pages' => ceil($totalCount / $limit),
          'total_count' => $totalCount,
          'limit' => $limit
        ]
      ]);
    } catch (Exception $e) {
      header('Content-Type: application/json');
      http_response_code(500);
      echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
      ]);
    }
  }

  /**
   * Get tenant details
   */
  public function getTenant($tenantId)
  {
    try {
      if (empty($tenantId)) {
        throw new Exception("Tenant ID is required");
      }

      $tenant = $this->tenantModel->getTenantById($tenantId);

      if (!$tenant) {
        throw new Exception("Tenant not found");
      }

      // Get tenant statistics
      $stats = $this->getTenantStatistics($tenantId);
      $tenant['statistics'] = $stats;

      header('Content-Type: application/json');
      echo json_encode([
        'success' => true,
        'data' => $tenant
      ]);
    } catch (Exception $e) {
      header('Content-Type: application/json');
      http_response_code(404);
      echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
      ]);
    }
  }

  /**
   * Get tenant statistics
   */
  private function getTenantStatistics($tenantId)
  {
    try {
      $tenantManager = \TenantDatabaseManager::getInstance();
      $tenantConn = $tenantManager->getTenantConnection($tenantId);

      $stats = [];

      // Count users
      $stmt = $tenantConn->query("SELECT COUNT(*) as count FROM users WHERE status = 'active'");
      $stats['active_users'] = $stmt->fetchColumn();

      // Count products
      $stmt = $tenantConn->query("SELECT COUNT(*) as count FROM products WHERE status = 'active'");
      $stats['total_products'] = $stmt->fetchColumn();

      // Count categories
      $stmt = $tenantConn->query("SELECT COUNT(*) as count FROM categories WHERE status = 'active'");
      $stats['total_categories'] = $stmt->fetchColumn();

      // Count suppliers
      $stmt = $tenantConn->query("SELECT COUNT(*) as count FROM suppliers WHERE status = 'active'");
      $stats['total_suppliers'] = $stmt->fetchColumn();

      // Recent activity count (last 30 days)
      $stmt = $tenantConn->query("
                SELECT COUNT(*) as count FROM activity_log 
                WHERE timestamp >= DATE_SUB(NOW(), INTERVAL 30 DAY)
            ");
      $stats['recent_activities'] = $stmt->fetchColumn();

      // Database size estimation
      $tenantDbName = 'tenant_' . $tenantId;
      $stmt = $this->masterConnection->prepare("
                SELECT ROUND(SUM(data_length + index_length) / 1024 / 1024, 1) AS db_size_mb
                FROM information_schema.tables 
                WHERE table_schema = ?
            ");
      $stmt->execute([$tenantDbName]);
      $stats['database_size_mb'] = $stmt->fetchColumn() ?: 0;

      return $stats;
    } catch (Exception $e) {
      error_log("Failed to get tenant statistics: " . $e->getMessage());
      return [];
    }
  }

  /**
   * Update tenant status
   */
  public function updateTenantStatus()
  {
    try {
      if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception("Invalid request method");
      }

      $tenantId = intval($_POST['tenant_id'] ?? 0);
      $status = $_POST['status'] ?? '';
      $performedBy = intval($_SESSION['global_user_id'] ?? 1);

      if (!$tenantId || !in_array($status, ['active', 'inactive', 'suspended'])) {
        throw new Exception("Invalid tenant ID or status");
      }

      if ($status === 'inactive') {
        // Use stored procedure for deactivation
        $stmt = $this->masterConnection->prepare("
                    CALL DeactivateTenant(?, ?, @success, @message)
                ");
        $stmt->execute([$tenantId, $performedBy]);

        $result = $this->masterConnection->query("SELECT @success as success, @message as message")->fetch();

        if ($result['success']) {
          header('Content-Type: application/json');
          echo json_encode([
            'success' => true,
            'message' => $result['message']
          ]);
        } else {
          throw new Exception($result['message']);
        }
      } else {
        // Direct update for other statuses
        $updated = $this->tenantModel->updateTenantStatus($tenantId, $status);

        if ($updated) {
          // Log the action
          $this->tenantModel->logTenantAction($tenantId, 'STATUS_UPDATED', [
            'new_status' => $status
          ], $performedBy);

          header('Content-Type: application/json');
          echo json_encode([
            'success' => true,
            'message' => 'Tenant status updated successfully'
          ]);
        } else {
          throw new Exception("Failed to update tenant status");
        }
      }
    } catch (Exception $e) {
      header('Content-Type: application/json');
      http_response_code(400);
      echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
      ]);
    }
  }

  /**
   * Backup tenant database
   */
  public function backupTenant()
  {
    try {
      if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception("Invalid request method");
      }

      $tenantId = intval($_POST['tenant_id'] ?? 0);

      if (!$tenantId) {
        throw new Exception("Tenant ID is required");
      }

      $tenant = $this->tenantModel->getTenantById($tenantId);
      if (!$tenant) {
        throw new Exception("Tenant not found");
      }

      // Create backup using mysqldump
      $backupPath = $this->createTenantBackup($tenant['database_name']);

      // Log the backup
      $this->tenantModel->logTenantAction($tenantId, 'DATABASE_BACKUP', [
        'backup_file' => basename($backupPath),
        'backup_size' => filesize($backupPath)
      ], $_SESSION['global_user_id'] ?? 1);

      header('Content-Type: application/json');
      echo json_encode([
        'success' => true,
        'message' => 'Backup created successfully',
        'backup_file' => basename($backupPath)
      ]);
    } catch (Exception $e) {
      header('Content-Type: application/json');
      http_response_code(500);
      echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
      ]);
    }
  }

  /**
   * Create database backup
   */
  private function createTenantBackup($databaseName)
  {
    $backupDir = dirname(__DIR__, 2) . '/backups/tenants';

    if (!is_dir($backupDir)) {
      mkdir($backupDir, 0755, true);
    }

    $timestamp = date('Y-m-d_H-i-s');
    $backupFile = "{$backupDir}/{$databaseName}_{$timestamp}.sql";

    $command = sprintf(
      'mysqldump --user=root --password= --host=localhost --socket=/Applications/XAMPP/xamppfiles/var/mysql/mysql.sock %s > %s',
      escapeshellarg($databaseName),
      escapeshellarg($backupFile)
    );

    exec($command, $output, $returnCode);

    if ($returnCode !== 0) {
      throw new Exception("Backup failed with exit code: " . $returnCode);
    }

    if (!file_exists($backupFile) || filesize($backupFile) === 0) {
      throw new Exception("Backup file was not created or is empty");
    }

    return $backupFile;
  }

  /**
   * Show tenant management dashboard
   */
  public function showDashboard()
  {
    try {
      // Get overview statistics
      $stats = [
        'total_tenants' => $this->tenantModel->getTenantCount(),
        'active_tenants' => $this->tenantModel->getTenantCount('', 'active'),
        'inactive_tenants' => $this->tenantModel->getTenantCount('', 'inactive'),
        'suspended_tenants' => $this->tenantModel->getTenantCount('', 'suspended')
      ];

      // Get recent tenant activities
      $recentActivities = $this->tenantModel->getRecentActivities(10);

      require_once __DIR__ . '/../Views/tenant/dashboard.php';
    } catch (Exception $e) {
      $_SESSION['error'] = $e->getMessage();
      header('Location: /inventory/public/');
      exit();
    }
  }
}
