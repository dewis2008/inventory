<?php

namespace App\Helpers;

/**
 * PaginationBuilder
 * 
 * Builds pagination objects and parameters
 */
class PaginationBuilder
{
  /**
   * Default number of items per page
   */
  const DEFAULT_PER_PAGE = 16;

  /**
   * Build FilteredPagination object
   * 
   * @param int $page Current page number
   * @param int $totalRecords Total number of records
   * @param int $perPage Records per page
   * @param array $params Additional parameters for pagination links
   * @return FilteredPagination
   */
  public static function build(
    int $page,
    int $totalRecords,
    int $perPage = self::DEFAULT_PER_PAGE,
    array $params = []
  ): FilteredPagination {
    $totalPages = ceil($totalRecords / $perPage);
    return new FilteredPagination($page, $totalPages, $totalRecords, $perPage, $params);
  }

  /**
   * Extract pagination parameters from request
   * 
   * @param array $get GET parameters
   * @return array Pagination parameters
   */
  public static function extractParams(array $get): array
  {
    return [
      'page' => isset($get['page']) ? max(1, (int)$get['page']) : 1,
      'per_page' => isset($get['per_page']) ? max(1, (int)$get['per_page']) : self::DEFAULT_PER_PAGE,
      'search' => $get['q'] ?? $get['search'] ?? ''
    ];
  }

  /**
   * Build pagination link parameters from request
   * 
   * @param array $get GET parameters
   * @param array $additionalParams Additional parameters to include
   * @return array Parameters for pagination links
   */
  public static function buildLinkParams(array $get, array $additionalParams = []): array
  {
    $params = [
      'per_page' => $get['per_page'] ?? self::DEFAULT_PER_PAGE
    ];

    // Add search parameter if present
    if (!empty($get['q'])) {
      $params['q'] = $get['q'];
    } elseif (!empty($get['search'])) {
      $params['search'] = $get['search'];
    }

    // Add sort parameters if present
    if (isset($get['sort_column']) && isset($get['sort_direction'])) {
      $params['sort_column'] = $get['sort_column'];
      $params['sort_direction'] = $get['sort_direction'];
    }

    return array_merge($params, $additionalParams);
  }

  /**
   * Calculate offset from page and per_page values
   * 
   * @param int $page Page number
   * @param int $perPage Records per page
   * @return int Offset for database query
   */
  public static function calculateOffset(int $page, int $perPage): int
  {
    return ($page - 1) * $perPage;
  }

  /**
   * Validate and adjust page number
   * 
   * @param int $page Page number
   * @param int $totalPages Total number of pages
   * @return int Valid page number
   */
  public static function validatePage(int $page, int $totalPages): int
  {
    if ($page > $totalPages && $totalPages > 0) {
      return $totalPages;
    }

    if ($page < 1) {
      return 1;
    }

    return $page;
  }
}
