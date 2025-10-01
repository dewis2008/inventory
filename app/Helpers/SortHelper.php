<?php

namespace App\Helpers;

/**
 * SortHelper
 * 
 * Provides sorting parameter extraction and validation
 */
class SortHelper
{
  /**
   * Extract sort parameters from request
   * 
   * @param array $get GET parameters
   * @return array|null Sort array with 'column' and 'direction' or null
   */
  public static function extractFromRequest(array $get): ?array
  {
    if (isset($get['sort_column']) && isset($get['sort_direction'])) {
      return [
        'column' => $get['sort_column'],
        'direction' => $get['sort_direction']
      ];
    }

    return null;
  }

  /**
   * Validate sort parameters against allowed columns
   * 
   * @param array|null $sort Sort array
   * @param array $allowedColumns Allowed column names
   * @param string $defaultColumn Default column if invalid
   * @param string $defaultDirection Default direction if invalid
   * @return array Validated sort array
   */
  public static function validate(
    ?array $sort,
    array $allowedColumns,
    string $defaultColumn = 'created_at',
    string $defaultDirection = 'DESC'
  ): array {
    if (!$sort || !is_array($sort)) {
      return ['column' => $defaultColumn, 'direction' => $defaultDirection];
    }

    $column = $sort['column'] ?? $defaultColumn;
    $direction = $sort['direction'] ?? $defaultDirection;

    // Validate column
    if (!in_array($column, $allowedColumns)) {
      $column = $defaultColumn;
    }

    // Validate direction
    $direction = strtoupper($direction);
    if (!in_array($direction, ['ASC', 'DESC'])) {
      $direction = $defaultDirection;
    }

    return ['column' => $column, 'direction' => $direction];
  }

  /**
   * Build ORDER BY clause for SQL query
   * 
   * @param array|null $sort Sort parameters
   * @param array $columnMap Mapping of logical names to SQL column names
   * @param string $defaultColumn Default column
   * @param string $defaultDirection Default direction
   * @return string ORDER BY clause (without 'ORDER BY')
   */
  public static function buildOrderByClause(
    ?array $sort,
    array $columnMap,
    string $defaultColumn = 'created_at',
    string $defaultDirection = 'DESC'
  ): string {
    if (!$sort || !is_array($sort)) {
      $column = $columnMap[$defaultColumn] ?? $defaultColumn;
      return "$column $defaultDirection";
    }

    $column = $sort['column'] ?? $defaultColumn;
    $direction = strtoupper($sort['direction'] ?? $defaultDirection);

    // Map logical column name to actual SQL column
    $sqlColumn = $columnMap[$column] ?? $columnMap[$defaultColumn] ?? $defaultColumn;

    // Validate direction
    if (!in_array($direction, ['ASC', 'DESC'])) {
      $direction = $defaultDirection;
    }

    return "$sqlColumn $direction";
  }

  /**
   * Get sort parameters for pagination links
   * 
   * @param array|null $sort Sort parameters
   * @return array Parameters for pagination
   */
  public static function getSortParams(?array $sort): array
  {
    if (!$sort || !is_array($sort)) {
      return [];
    }

    $params = [];

    if (isset($sort['column'])) {
      $params['sort_column'] = $sort['column'];
    }

    if (isset($sort['direction'])) {
      $params['sort_direction'] = $sort['direction'];
    }

    return $params;
  }

  /**
   * Toggle sort direction (for UI)
   * 
   * @param string $currentDirection Current direction
   * @return string Toggled direction
   */
  public static function toggleDirection(string $currentDirection): string
  {
    $direction = strtoupper($currentDirection);
    return $direction === 'ASC' ? 'DESC' : 'ASC';
  }
}
