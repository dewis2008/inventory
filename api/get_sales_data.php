<?php
require_once __DIR__ . '/config/database.php';

$period = $_GET['period'] ?? 'monthly';

$query = match ($period) {
  'weekly' => "SELECT 
        DATE_FORMAT(created_at, '%W') as label,
        COUNT(*) as value
        FROM products 
        WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
        GROUP BY DATE(created_at)
        ORDER BY created_at ASC",

  'yearly' => "SELECT 
        DATE_FORMAT(created_at, '%Y') as label,
        COUNT(*) as value
        FROM products 
        GROUP BY YEAR(created_at)
        ORDER BY created_at ASC",

  default => "SELECT 
        DATE_FORMAT(created_at, '%b') as label,
        COUNT(*) as value
        FROM products 
        WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
        GROUP BY DATE_FORMAT(created_at, '%m-%Y')
        ORDER BY created_at ASC"
};

$result = $conn->query($query);
$data = [
  'labels' => [],
  'values' => []
];

while ($row = $result->fetch_assoc()) {
  $data['labels'][] = $row['label'];
  $data['values'][] = (int)$row['value'];
}

header('Content-Type: application/json');
echo json_encode($data);
