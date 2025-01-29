<?php

function getRecentActivities($limit)
{
  global $conn;

  $query = "SELECT * FROM activity_log ORDER BY timestamp DESC LIMIT ?";
  $stmt = $conn->prepare($query);
  $stmt->bindValue(1, $limit, PDO::PARAM_INT);
  $stmt->execute();

  return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function logActivity($type, $name, $action)
{
  global $conn;
  $stmt = $conn->prepare("INSERT INTO activity_log (item_type, item_name, action) VALUES (?, ?, ?)");

  // Use PDO bindValue instead of bind_param
  $stmt->bindValue(1, $type, PDO::PARAM_STR);
  $stmt->bindValue(2, $name, PDO::PARAM_STR);
  $stmt->bindValue(3, $action, PDO::PARAM_STR);

  return $stmt->execute();
}
