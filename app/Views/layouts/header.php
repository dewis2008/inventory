<?php
$baseUrl = '/inventory/public';

// Get currency settings for current user
$currencyCode = 'USD';
$currencySymbol = '$';
$lowStockThreshold = 25;
if (isset($_SESSION['user_id'])) {
  try {
    require_once __DIR__ . '/../../Controllers/SettingsController.php';
    require_once __DIR__ . '/../../Helpers/CurrencyHelper.php';

    $conn = $GLOBALS['conn'] ?? null;
    if ($conn) {
      $currencyCode = \App\Controllers\SettingsController::getSetting($conn, $_SESSION['user_id'], 'default_currency', 'USD');
      $currencySymbol = \App\Helpers\CurrencyHelper::getSymbol($currencyCode);
      $lowStockThreshold = \App\Controllers\SettingsController::getSetting($conn, $_SESSION['user_id'], 'low_stock_threshold', 25);
    }
  } catch (Exception $e) {
    // Use defaults if error occurs
    error_log("Error getting currency settings: " . $e->getMessage());
  }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="color-scheme" content="light only">
  <title><?php echo $pageTitle ?? 'Inventory System'; ?></title>
  <!-- Styles -->
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <script src="<?php echo $baseUrl; ?>/js/processing-notification.js"></script>
  <link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/sidenav.css">
  <link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/pagination.css">
  <link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/buttons.css">
  <link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/bulk-delete-processing.css">
  <link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/sweetalert-custom.css">
  <?php if (!empty($showSyncWidget)): ?>
    <link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/sync-status-widget.css">
  <?php endif; ?>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

  <!-- Global App Configuration -->
  <script>
    window.appConfig = {
      baseUrl: '<?php echo $baseUrl; ?>',
      currency: {
        code: '<?php echo $currencyCode; ?>',
        symbol: '<?php echo $currencySymbol; ?>'
      },
      inventory: {
        lowStockThreshold: <?php echo $lowStockThreshold; ?>
      }
    };
  </script>
  <script src="<?php echo $baseUrl; ?>/js/currency-formatter.js"></script>
</head>

<body>
  <?php include_once __DIR__ . '/sidenav.php'; ?>

  <?php if (!empty($showSyncWidget)): ?>
    <div class="sync-status-widget" id="sync-status-widget" aria-live="polite">
      <button type="button" class="sync-status-toggle" id="sync-status-toggle" aria-expanded="false" aria-controls="sync-status-panel">
        <span class="sync-status-dot" id="sync-status-dot"></span>
        <span class="sync-status-label">Sync Status</span>
        <span class="sync-status-pill" id="sync-status-pill">Idle</span>
        <i class="fas fa-chevron-down" id="sync-status-chevron" aria-hidden="true"></i>
      </button>

      <div class="sync-status-panel" id="sync-status-panel" hidden>
        <div class="sync-status-panel-header">
          <strong>Recent Sync Updates</strong>
          <button type="button" class="sync-status-refresh" id="sync-status-refresh" title="Refresh sync status" aria-label="Refresh sync status">
            <i class="fas fa-rotate"></i>
          </button>
        </div>
        <div class="sync-status-summary" id="sync-status-summary">No sync activity yet.</div>
        <div class="sync-status-list" id="sync-status-list"></div>
        <div class="sync-status-footer">
          <span>Runs in background automatically</span>
        </div>
      </div>
    </div>
  <?php endif; ?>
