<?php

namespace App\Helpers;

class FilteredPagination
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

  /**
   * Get current page number
   * @return int
   */
  public function getCurrentPage()
  {
    return $this->currentPage;
  }

  /**
   * Get total pages
   * @return int
   */
  public function getTotalPages()
  {
    return $this->totalPages;
  }

  /**
   * Get total items
   * @return int
   */
  public function getTotalItems()
  {
    return $this->totalItems;
  }

  /**
   * Get items per page
   * @return int
   */
  public function getItemsPerPage()
  {
    return $this->itemsPerPage;
  }
}
