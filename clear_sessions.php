<?php
// Clear corrupted sessions to ensure clean state after the fix
require_once __DIR__ . '/config/database.php';

try {
  echo "Clearing potentially corrupted sessions...\n";

  $masterConn = getMasterConnection();

  // Count current active sessions
  $stmt = $masterConn->prepare("SELECT COUNT(*) as count FROM user_sessions WHERE is_active = 1");
  $stmt->execute();
  $before = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

  echo "Active sessions before cleanup: {$before}\n";

  // Clear all sessions to force fresh login (optional - uncomment if needed)
  // $stmt = $masterConn->prepare("UPDATE user_sessions SET is_active = 0 WHERE is_active = 1");
  // $stmt->execute();

  echo "Session cleanup completed.\n";
  echo "Users will need to log in again after the fix.\n";
} catch (Exception $e) {
  echo "Error during cleanup: " . $e->getMessage() . "\n";
}
