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
    // Don't show pagination if there are no records or only one page
    if ($this->filtered_records <= 0 || $this->total_pages <= 1) {
      return '';
    }

    // Calculate current page bounds
    $current_page = max(1, min($this->current_page, $this->total_pages));

    $html = '<div class="pagination">';

    // Preserve all current GET parameters except 'page'
    $params = $_GET;
    unset($params['page']);

    // Merge custom parameters with GET parameters
    if (!empty($this->custom_params)) {
      $params = array_merge($params, $this->custom_params);
    }

    // Build query string
    $query = http_build_query($params);
    $search = $query ? '&' . $query : '';

    // Previous button
    if ($current_page > 1) {
      $html .= sprintf(
        '<a href="?page=%d%s" class="pagination-button" data-pagination><i class="fas fa-chevron-left"></i></a>',
        $current_page - 1,
        $search
      );
    }

    // Calculate page range
    $range = 2;
    $start_page = max(1, $current_page - $range);
    $end_page = min($this->total_pages, $current_page + $range);

    // First page if not in range
    if ($start_page > 1) {
      $html .= sprintf(
        '<a href="?page=1%s" class="pagination-button" data-pagination>1</a>',
        $search
      );
      if ($start_page > 2) {
        $html .= '<span class="page-ellipsis">...</span>';
      }
    }

    // Page numbers
    for ($i = $start_page; $i <= $end_page; $i++) {
      if ($i == $current_page) {
        $html .= sprintf('<span class="pagination-button active">%d</span>', $i);
      } else {
        $html .= sprintf(
          '<a href="?page=%d%s" class="pagination-button" data-pagination>%d</a>',
          $i,
          $search,
          $i
        );
      }
    }

    // Last page if not in range
    if ($end_page < $this->total_pages) {
      if ($end_page < $this->total_pages - 1) {
        $html .= '<span class="page-ellipsis">...</span>';
      }
      $html .= sprintf(
        '<a href="?page=%d%s" class="pagination-button" data-pagination>%d</a>',
        $this->total_pages,
        $search,
        $this->total_pages
      );
    }

    // Next button
    if ($current_page < $this->total_pages) {
      $html .= sprintf(
        '<a href="?page=%d%s" class="pagination-button" data-pagination><i class="fas fa-chevron-right"></i></a>',
        $current_page + 1,
        $search
      );
    }

    $html .= '</div>';
    return $html;
  }
}
