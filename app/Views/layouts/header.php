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