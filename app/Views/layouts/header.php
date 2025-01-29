<?php
$baseUrl = '/inventory/public';
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo $pageTitle ?? 'Inventory System'; ?></title>
  <!-- Styles -->
  <link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/sidenav.css">
  <link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/pagination.css">
  <link rel="stylesheet" href="<?php echo $baseUrl; ?>/css/buttons.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
  <!-- Scripts -->
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>

<body>
  <?php include_once __DIR__ . '/../../includes/sidenav.php'; ?>