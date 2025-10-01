<?php

namespace App\Helpers;

/**
 * Pagination
 * 
 * Simple pagination object with rendering capabilities
 */
class Pagination
{
  private $currentPage;
  private $totalPages;
  private $totalItems;
  private $itemsPerPage;
  private $params;

  public function __construct($currentPage, $totalPages, $totalItems, $itemsPerPage, $params = [])
  {
    $this->currentPage = max(1, $currentPage);
    $this->totalPages = max(1, $totalPages);
    $this->totalItems = $totalItems;
    $this->itemsPerPage = $itemsPerPage;
    $this->params = $params;
  }

  public function render()
  {
    // If there are fewer items than items per page, don't show pagination
    if ($this->totalItems <= $this->itemsPerPage) {
      return '';
    }

    $html = '';

    // Previous button
    if ($this->currentPage > 1) {
      $html .= $this->renderPageLink($this->currentPage - 1, '<i class="fas fa-chevron-left"></i>', 'prev-next');
    }

    // First page
    $html .= $this->renderPageLink(1, '1');

    // Ellipsis for skipped pages at the beginning
    if ($this->currentPage > 3) {
      $html .= '<span class="pagination-gap">...</span>';
    }

    // Pages around current
    $start = max(2, $this->currentPage - 1);
    $end = min($this->totalPages - 1, $this->currentPage + 1);

    for ($i = $start; $i <= $end; $i++) {
      if ($i <= 1 || $i >= $this->totalPages) {
        continue; // Skip first and last page as they're handled separately
      }
      $html .= $this->renderPageLink($i, $i);
    }

    // Ellipsis for skipped pages at the end
    if ($this->currentPage < $this->totalPages - 2) {
      $html .= '<span class="pagination-gap">...</span>';
    }

    // Last page, if more than one page
    if ($this->totalPages > 1) {
      $html .= $this->renderPageLink($this->totalPages, $this->totalPages);
    }

    // Next button
    if ($this->currentPage < $this->totalPages) {
      $html .= $this->renderPageLink($this->currentPage + 1, '<i class="fas fa-chevron-right"></i>', 'prev-next');
    }

    return $html;
  }

  private function renderPageLink($page, $text, $class = '')
  {
    // Create a copy of filter parameters and add page parameter
    $params = $this->params;
    $params['page'] = $page;

    $queryString = http_build_query($params);

    // Add 'active' class if this is the current page
    $classes = ['pagination-button'];
    if ($class) {
      $classes[] = $class;
    }
    if ($page == $this->currentPage) {
      $classes[] = 'active';
    }

    return sprintf(
      '<a href="?%s" data-page="%d" class="%s" data-pagination>%s</a>',
      $queryString,
      $page,
      implode(' ', $classes),
      $text
    );
  }

  public function getPaginationMetadata()
  {
    return [
      'currentPage' => (int)$this->currentPage,
      'totalPages' => (int)$this->totalPages,
      'totalItems' => (int)$this->totalItems,
      'itemsPerPage' => (int)$this->itemsPerPage
    ];
  }

  public function getCurrentPage()
  {
    return $this->currentPage;
  }

  public function getTotalPages()
  {
    return $this->totalPages;
  }

  public function getTotalItems()
  {
    return $this->totalItems;
  }

  public function getItemsPerPage()
  {
    return $this->itemsPerPage;
  }
}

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
   * Build Pagination object
   * 
   * @param int $page Current page number
   * @param int $totalRecords Total number of records
   * @param int $perPage Records per page
   * @param array $params Additional parameters for pagination links
   * @return Pagination
   */
  public static function build(
    int $page,
    int $totalRecords,
    int $perPage = self::DEFAULT_PER_PAGE,
    array $params = []
  ): Pagination {
    $totalPages = ceil($totalRecords / $perPage);
    return new Pagination($page, $totalPages, $totalRecords, $perPage, $params);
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
