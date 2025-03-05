<?php

namespace App\Helpers;

class Pagination
{
  private $total_records;
  private $filtered_records;
  private $records_per_page;
  private $current_page;
  private $total_pages;
  private $offset;
  private $custom_params = []; // Add this new property

  public function __construct($total_records, $filtered_records = null, $records_per_page = null)
  {
    $this->total_records = max(0, (int)$total_records);
    $this->filtered_records = max(0, (int)($filtered_records ?? $total_records));
    $this->records_per_page = max(1, (int)($records_per_page ?? ($_GET['per_page'] ?? 16)));

    // Calculate total pages based on filtered records, not total records
    $this->total_pages = max(1, ceil($this->filtered_records / $this->records_per_page));

    // Ensure current page is within valid range based on filtered pages
    $this->current_page = min(max(1, (int)($_GET['page'] ?? 1)), $this->total_pages);

    $this->offset = ($this->current_page - 1) * $this->records_per_page;

    // Copy filter parameters
    if (isset($_GET['show_active'])) {
      $this->custom_params['show_active'] = $_GET['show_active'];
    }
    if (isset($_GET['show_inactive'])) {
      $this->custom_params['show_inactive'] = $_GET['show_inactive'];
    }
    if (isset($_GET['stock_status'])) {
      $this->custom_params['stock_status'] = $_GET['stock_status'];
    }
  }

  // Add a method to set custom parameters
  public function setCustomParams($params)
  {
    $this->custom_params = $params;
    return $this;
  }

  public function getOffset()
  {
    return $this->offset;
  }

  public function getLimit()
  {
    return $this->records_per_page;
  }

  public function getCurrentPage()
  {
    return $this->current_page;
  }

  public function getTotalPages()
  {
    return $this->total_pages;
  }

  public function render()
  {
    if ($this->filtered_records <= $this->records_per_page || $this->total_pages <= 1) {
      return '';
    }

    $html = '<div class="pagination">';

    // Preserve all current GET parameters except 'page'
    $params = $_GET;
    unset($params['page']);

    // Merge custom parameters with GET parameters
    if (!empty($this->custom_params)) {
      $params = array_merge($params, $this->custom_params);
    }

    // Ensure filter parameters are preserved
    foreach (['show_active', 'show_inactive', 'stock_status'] as $param) {
      if (isset($_GET[$param])) {
        $params[$param] = $_GET[$param];
      }
    }

    // Build query string
    $query = http_build_query($params);
    $search = $query ? '&' . $query : '';

    // Helper function to render page button
    $renderPageButton = function ($pageNum) use ($search) {
      return sprintf(
        '<a href="?page=%d%s" class="pagination-button%s" data-pagination>%d</a>',
        $pageNum,
        $search,
        $this->current_page == $pageNum ? ' active' : '',
        $pageNum
      );
    };

    // Previous button
    if ($this->current_page > 1) {
      $html .= sprintf(
        '<a href="?page=%d%s" class="pagination-button prev-next" data-pagination><i class="fas fa-chevron-left"></i></a>',
        $this->current_page - 1,
        $search
      );
    }

    // First page
    $html .= $renderPageButton(1);

    // Calculate range of pages to show
    $startPage = max(2, $this->current_page - 2);
    $endPage = min($this->total_pages - 1, $this->current_page + 2);

    // Add first ellipsis if needed
    if ($startPage > 2) {
      $html .= '<span class="pagination-gap">...</span>';
    }

    // Middle pages
    for ($i = $startPage; $i <= $endPage; $i++) {
      $html .= $renderPageButton($i);
    }

    // Add last ellipsis if needed
    if ($endPage < $this->total_pages - 1) {
      $html .= '<span class="pagination-gap">...</span>';
    }

    // Last page if not first
    if ($this->total_pages > 1) {
      $html .= $renderPageButton($this->total_pages);
    }

    // Next button
    if ($this->current_page < $this->total_pages) {
      $html .= sprintf(
        '<a href="?page=%d%s" class="pagination-button prev-next" data-pagination><i class="fas fa-chevron-right"></i></a>',
        $this->current_page + 1,
        $search
      );
    }

    $html .= '</div>';
    return $html;
  }
}
