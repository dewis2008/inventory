<?php

namespace App\Helpers;

/**
 * Database Schema Helper
 * Provides methods to detect schema capabilities and generate adaptive queries
 */
class DatabaseSchemaHelper
{
  private static $columnCache = [];

  /**
   * Check if a table has a specific column
   */
  public static function hasColumn($connection, $tableName, $columnName)
  {
    $cacheKey = $tableName . '.' . $columnName;

    if (isset(self::$columnCache[$cacheKey])) {
      return self::$columnCache[$cacheKey];
    }

    try {
      // Sanitize table name and column name to prevent SQL injection
      $tableName = preg_replace('/[^a-zA-Z0-9_]/', '', $tableName);
      $columnName = preg_replace('/[^a-zA-Z0-9_]/', '', $columnName);

      // Get database name from connection
      $databaseName = $connection->query("SELECT DATABASE()")->fetchColumn();

      $stmt = $connection->prepare("
        SELECT COLUMN_NAME 
        FROM INFORMATION_SCHEMA.COLUMNS 
        WHERE TABLE_SCHEMA = ? 
        AND TABLE_NAME = ? 
        AND COLUMN_NAME = ?
      ");
      $stmt->execute([$databaseName, $tableName, $columnName]);
      $hasColumn = $stmt->rowCount() > 0;

      self::$columnCache[$cacheKey] = $hasColumn;
      return $hasColumn;
    } catch (\Exception $e) {
      error_log("Error checking column {$tableName}.{$columnName}: " . $e->getMessage());
      return false;
    }
  }

  /**
   * Generate adaptive WHERE clause for user filtering
   */
  public static function getUserWhereClause($connection, $tableName, $userId = null, $alias = '')
  {
    $tableRef = empty($alias) ? $tableName : $alias;

    if (self::hasColumn($connection, $tableName, 'user_id')) {
      return $userId !== null ? " AND {$tableRef}.user_id = ?" : "";
    }

    // For individual user databases, no user filtering needed
    return "";
  }

  /**
   * Generate adaptive INSERT columns for user-aware tables
   */
  public static function getInsertColumns($connection, $tableName, $baseColumns, $userId = null)
  {
    if (self::hasColumn($connection, $tableName, 'user_id') && $userId !== null) {
      return array_merge(['user_id'], $baseColumns);
    }

    return $baseColumns;
  }

  /**
   * Generate adaptive INSERT values for user-aware tables
   */
  public static function getInsertValues($connection, $tableName, $baseValues, $userId = null)
  {
    if (self::hasColumn($connection, $tableName, 'user_id') && $userId !== null) {
      return array_merge([$userId], $baseValues);
    }

    return $baseValues;
  }

  /**
   * Generate adaptive placeholders for INSERT
   */
  public static function getInsertPlaceholders($connection, $tableName, $baseCount, $userId = null)
  {
    $count = $baseCount;
    if (self::hasColumn($connection, $tableName, 'user_id') && $userId !== null) {
      $count += 1;
    }

    return str_repeat('?,', $count - 1) . '?';
  }
}
