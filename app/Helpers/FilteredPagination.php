<?php

namespace App\Helpers;

class FilteredPagination
{
  /**
   * Adjust pagination based on filter parameters
   * 
   * @param array $items Full array of items
   * @param array $params Filter parameters
   * @param int $perPage Items per page
   * @param int $currentPage Current page number
   * @return array Filtered items for the current page
   */
  public static function getFilteredItems($items, $params, $perPage = 16, $currentPage = 1)
  {
    // Apply filters
    $filteredItems = self::applyFilters($items, $params);

    // Get total filtered count
    $totalFilteredCount = count($filteredItems);

    // Calculate total pages
    $totalPages = ceil($totalFilteredCount / $perPage);

    // Validate current page
    if ($currentPage > $totalPages && $totalPages > 0) {
      $currentPage = $totalPages;
    }

    // Calculate offset
    $offset = ($currentPage - 1) * $perPage;

    // Get items for current page
    $pagedItems = array_slice($filteredItems, $offset, $perPage);

    return [
      'items' => $pagedItems,
      'total' => $totalFilteredCount,
      'currentPage' => $currentPage,
      'totalPages' => $totalPages,
      'perPage' => $perPage
    ];
  }

  /**
   * Apply filters to items array
   * 
   * @param array $items Items to filter
   * @param array $params Filter parameters
   * @return array Filtered items
   */
  private static function applyFilters($items, $params)
  {
    $result = [];

    // Handle stock movements
    if (isset($params['show_in']) || isset($params['show_out'])) {
      $showIn = isset($params['show_in']) ? $params['show_in'] !== '0' : true;
      $showOut = isset($params['show_out']) ? $params['show_out'] !== '0' : true;

      foreach ($items as $item) {
        $type = isset($item['type']) ? $item['type'] : '';

        if (($type === 'in' && $showIn) ||
          ($type === 'out' && $showOut)
        ) {
          $result[] = $item;
        }
      }
    }
    // Handle products
    else if (isset($params['show_active']) || isset($params['show_inactive']) || isset($params['stock_status'])) {
      $showActive = isset($params['show_active']) ? $params['show_active'] !== '0' : true;
      $showInactive = isset($params['show_inactive']) ? $params['show_inactive'] !== '0' : true;
      $showLowStock = isset($params['stock_status']) && $params['stock_status'] === 'low';

      foreach ($items as $item) {
        $status = isset($item['status']) ? $item['status'] : 'active'; // Default to active
        $isActive = $status === 'active';

        // Be careful with stock value, use default if not set
        $stock = isset($item['stock']) ? (int)$item['stock'] : 100;
        $isLowStock = $showLowStock ? ($stock <= 25) : false;

        if (($isActive && $showActive) || (!$isActive && $showInactive)) {
          // For low stock filter, only include if it matches
          if (!$showLowStock || $isLowStock) {
            $result[] = $item;
          }
        }
      }
    } else {
      // No filters applied
      return $items;
    }

    return $result;
  }

  /**
   * Generate pagination HTML
   * 
   * @param int $totalPages Total number of pages
   * @param int $currentPage Current page
   * @param array $params URL parameters to preserve
   * @return string Pagination HTML
   */
  public static function renderPagination($totalPages, $currentPage, $params = [])
  {
    if ($totalPages <= 1) {
      return '';
    }

    $html = '<div class="pagination">';

    // Previous button
    if ($currentPage > 1) {
      $html .= self::renderPageLink($currentPage - 1, '<i class="fas fa-chevron-left"></i>', $params, 'pagination-button prev-next');
    }

    // First page
    $html .= self::renderPageLink(1, '1', $params, 'pagination-button' . ($currentPage == 1 ? ' active' : ''));

    // Calculate range
    $startPage = max(2, $currentPage - 2);
    $endPage = min($totalPages - 1, $currentPage + 2);

    // Ellipsis after first page
    if ($startPage > 2) {
      $html .= '<span class="pagination-gap">...</span>';
    }

    // Middle pages
    for ($i = $startPage; $i <= $endPage; $i++) {
      $html .= self::renderPageLink($i, $i, $params, 'pagination-button' . ($currentPage == $i ? ' active' : ''));
    }

    // Ellipsis before last page
    if ($endPage < $totalPages - 1) {
      $html .= '<span class="pagination-gap">...</span>';
    }

    // Last page
    if ($totalPages > 1) {
      $html .= self::renderPageLink($totalPages, $totalPages, $params, 'pagination-button' . ($currentPage == $totalPages ? ' active' : ''));
    }

    // Next button
    if ($currentPage < $totalPages) {
      $html .= self::renderPageLink($currentPage + 1, '<i class="fas fa-chevron-right"></i>', $params, 'pagination-button prev-next');
    }

    $html .= '</div>';
    return $html;
  }

  /**
   * Helper to render a page link
   */
  private static function renderPageLink($page, $text, $params, $class = 'pagination-button')
  {
    $newParams = $params;
    $newParams['page'] = $page;
    $queryString = http_build_query($newParams);

    return '<a href="?' . $queryString . '" class="' . $class . '" data-pagination>' . $text . '</a>';
  }
}
