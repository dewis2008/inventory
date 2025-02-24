<?php

namespace App\Helpers;

class Pagination
{
  private $total_records;
  private $records_per_page;
  private $current_page;
  private $total_pages;
  private $offset;

  public function __construct($total_records, $records_per_page = null)
  {
    $this->total_records = $total_records;
    // Get per_page from URL or use default
    $this->records_per_page = $records_per_page ?? (isset($_GET['per_page']) ? (int)$_GET['per_page'] : 16);
    $this->current_page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
    $this->total_pages = ceil($this->total_records / $this->records_per_page);
    $this->offset = ($this->current_page - 1) * $this->records_per_page;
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
    $html = '<div class="pagination">';

    // Add per_page to pagination links
    $per_page = isset($_GET['per_page']) ? '&per_page=' . (int)$_GET['per_page'] : '';
    $search = (isset($_GET['search']) ? '&search=' . urlencode($_GET['search']) : '') . $per_page;

    if ($this->total_pages <= 1) return '';

    // Previous button
    if ($this->current_page > 1) {
      $html .= sprintf(
        '<a href="?page=%d%s" class="pagination-button prev-next" data-pagination><i class="fas fa-chevron-left"></i></a>',
        $this->current_page - 1,
        $search
      );
    }

    // First page
    $html .= sprintf(
      '<a href="?page=1%s" class="pagination-button%s" data-pagination>1</a>',
      $search,
      $this->current_page === 1 ? ' active' : ''
    );

    // Middle pages
    for (
      $i = max(2, $this->current_page - 1);
      $i <= min($this->total_pages - 1, $this->current_page + 1);
      $i++
    ) {
      $html .= sprintf(
        '<a href="?page=%d%s" class="pagination-button%s" data-pagination>%d</a>',
        $i,
        $search,
        $this->current_page === $i ? ' active' : '',
        $i
      );
    }

    // Last page if not already included and if there's more than one page
    if ($this->total_pages > 1 && $this->current_page + 1 < $this->total_pages) {
      // Show gap if there are pages in between
      if ($this->current_page + 2 < $this->total_pages) {
        $html .= '<span class="pagination-gap">...</span>';
      }
    }

    // Always show last page if total pages > 1
    if ($this->total_pages > 1) {
      $html .= sprintf(
        '<a href="?page=%d%s" class="pagination-button%s" data-pagination>%d</a>',
        $this->total_pages,
        $search,
        $this->current_page == $this->total_pages ? ' active' : '',
        $this->total_pages
      );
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
