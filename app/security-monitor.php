<?php
require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/Controllers/AuthController.php';
require_once __DIR__ . '/../app/Helpers/RateLimiter.php';

use App\Controllers\AuthController;
use App\Helpers\RateLimiter;

// Require authentication
AuthController::requireLogin();

// Check if user has admin privileges (for now, any logged-in user can view)
$currentUser = AuthController::getCurrentUser();
if (!$currentUser) {
  header('Location: /inventory/public/login');
  exit();
}

// Get rate limiting statistics
RateLimiter::setConnection(getConnection());
$stats = RateLimiter::getStatistics();

?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Security Monitor - Inventory Management</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
  <style>
    .security-card {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      color: white;
      border-radius: 15px;
      margin-bottom: 20px;
    }

    .stat-card {
      border-left: 4px solid #007bff;
      transition: transform 0.2s;
    }

    .stat-card:hover {
      transform: translateY(-2px);
    }

    .danger-stat {
      border-left-color: #dc3545;
    }

    .warning-stat {
      border-left-color: #ffc107;
    }

    .success-stat {
      border-left-color: #28a745;
    }
  </style>
</head>

<body>
  <div class="container-fluid">
    <div class="row">
      <div class="col-12">
        <div class="security-card">
          <div class="card-body p-4">
            <h1 class="card-title mb-0">
              <i class="fas fa-shield-alt"></i> Security Monitor
            </h1>
            <p class="card-text mt-2">Real-time security statistics and monitoring</p>
          </div>
        </div>
      </div>
    </div>

    <div class="row">
      <div class="col-md-3">
        <div class="card stat-card success-stat">
          <div class="card-body">
            <div class="d-flex justify-content-between">
              <div>
                <h6 class="card-title text-muted">Recent Login Attempts</h6>
                <h3 class="text-success"><?= $stats['recent_attempts']['total_attempts'] ?? 0 ?></h3>
              </div>
              <div class="align-self-center">
                <i class="fas fa-sign-in-alt fa-2x text-success"></i>
              </div>
            </div>
            <small class="text-muted">Last 15 minutes</small>
          </div>
        </div>
      </div>

      <div class="col-md-3">
        <div class="card stat-card <?= ($stats['recent_attempts']['successful_attempts'] ?? 0) > 0 ? 'success-stat' : 'warning-stat' ?>">
          <div class="card-body">
            <div class="d-flex justify-content-between">
              <div>
                <h6 class="card-title text-muted">Successful Logins</h6>
                <h3 class="text-<?= ($stats['recent_attempts']['successful_attempts'] ?? 0) > 0 ? 'success' : 'warning' ?>">
                  <?= $stats['recent_attempts']['successful_attempts'] ?? 0 ?>
                </h3>
              </div>
              <div class="align-self-center">
                <i class="fas fa-check-circle fa-2x text-<?= ($stats['recent_attempts']['successful_attempts'] ?? 0) > 0 ? 'success' : 'warning' ?>"></i>
              </div>
            </div>
            <small class="text-muted">Success rate:
              <?php
              $total = $stats['recent_attempts']['total_attempts'] ?? 0;
              $successful = $stats['recent_attempts']['successful_attempts'] ?? 0;
              $rate = $total > 0 ? round(($successful / $total) * 100, 1) : 0;
              echo $rate . '%';
              ?>
            </small>
          </div>
        </div>
      </div>

      <div class="col-md-3">
        <div class="card stat-card <?= ($stats['locked_accounts'] ?? 0) > 0 ? 'danger-stat' : 'success-stat' ?>">
          <div class="card-body">
            <div class="d-flex justify-content-between">
              <div>
                <h6 class="card-title text-muted">Locked Accounts</h6>
                <h3 class="text-<?= ($stats['locked_accounts'] ?? 0) > 0 ? 'danger' : 'success' ?>">
                  <?= $stats['locked_accounts'] ?? 0 ?>
                </h3>
              </div>
              <div class="align-self-center">
                <i class="fas fa-lock fa-2x text-<?= ($stats['locked_accounts'] ?? 0) > 0 ? 'danger' : 'success' ?>"></i>
              </div>
            </div>
            <small class="text-muted">Currently locked</small>
          </div>
        </div>
      </div>

      <div class="col-md-3">
        <div class="card stat-card">
          <div class="card-body">
            <div class="d-flex justify-content-between">
              <div>
                <h6 class="card-title text-muted">Unique IPs</h6>
                <h3 class="text-primary"><?= $stats['recent_attempts']['unique_ips'] ?? 0 ?></h3>
              </div>
              <div class="align-self-center">
                <i class="fas fa-globe fa-2x text-primary"></i>
              </div>
            </div>
            <small class="text-muted">Recent activity</small>
          </div>
        </div>
      </div>
    </div>

    <div class="row mt-4">
      <div class="col-12">
        <div class="card">
          <div class="card-header">
            <h5 class="mb-0">
              <i class="fas fa-info-circle"></i> Security Status
            </h5>
          </div>
          <div class="card-body">
            <div class="row">
              <div class="col-md-6">
                <div class="alert alert-success">
                  <h6><i class="fas fa-check"></i> Security Features Enabled</h6>
                  <ul class="mb-0">
                    <li>Rate limiting and account lockout</li>
                    <li>Strong password requirements</li>
                    <li>Session security headers</li>
                    <li>Database per tenant isolation</li>
                    <li>SQL injection protection</li>
                  </ul>
                </div>
              </div>
              <div class="col-md-6">
                <div class="alert alert-info">
                  <h6><i class="fas fa-shield-alt"></i> Current User</h6>
                  <p class="mb-1"><strong>Email:</strong> <?= htmlspecialchars($currentUser['email']) ?></p>
                  <p class="mb-1"><strong>Username:</strong> <?= htmlspecialchars($currentUser['username']) ?></p>
                  <p class="mb-0"><strong>Last Login:</strong> <?= $currentUser['last_login'] ?? 'N/A' ?></p>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="row mt-3">
      <div class="col-12 text-center">
        <a href="/inventory/public/dashboard" class="btn btn-primary">
          <i class="fas fa-arrow-left"></i> Back to Dashboard
        </a>
        <button class="btn btn-secondary" onclick="location.reload()">
          <i class="fas fa-sync-alt"></i> Refresh
        </button>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    // Auto-refresh every 30 seconds
    setTimeout(() => {
      location.reload();
    }, 30000);
  </script>
</body>

</html>