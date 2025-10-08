<?php

namespace App\Controllers;

use App\Traits\AjaxTrait;
use App\Traits\RequiresAuth;
use App\Traits\ResponseHandler;
use App\Traits\ImageHandler;
use App\Traits\CrudOperationsTrait;
use App\Helpers\PaginationBuilder;
use App\Helpers\FilterBuilder;
use App\Helpers\SortHelper;

/**
 * BaseController
 * 
 * Base controller class providing common functionality for all controllers
 */
abstract class BaseController
{
  use AjaxTrait, RequiresAuth, ResponseHandler, ImageHandler, CrudOperationsTrait;

  /**
   * Database connection
   * @var \PDO
   */
  protected $conn;

  /**
   * Base URL for the application
   * @var string
   */
  protected $baseUrl = '/inventory/public';

  /**
   * Constructor
   * 
   * @param \PDO $conn Database connection
   */
  public function __construct($conn)
  {
    $this->conn = $conn;
  }

  /**
   * Get pagination parameters from request
   * 
   * @return array Pagination parameters
   */
  protected function getPaginationParams(): array
  {
    return PaginationBuilder::extractParams($_GET);
  }

  /**
   * Get filter parameters for status-based entities
   * 
   * @param string $type Filter type ('status', 'product', 'stock_movement')
   * @return array Filter array
   */
  protected function getFilterParams(string $type = 'status'): array
  {
    switch ($type) {
      case 'product':
        return FilterBuilder::buildProductFilter($_GET);
      case 'stock_movement':
        return FilterBuilder::buildStockMovementFilter($_GET);
      case 'status':
      default:
        return FilterBuilder::buildStatusFilter($_GET);
    }
  }

  /**
   * Get sort parameters from request
   * 
   * @return array|null Sort parameters
   */
  protected function getSortParams(): ?array
  {
    $sort = SortHelper::extractFromRequest($_GET);

    // If no explicit sort in URL, fall back to cookie set by client-side sorter
    if (!$sort) {
      $cookieName = $this->inferSortCookieName();
      if ($cookieName && isset($_COOKIE[$cookieName])) {
        $raw = strtolower(trim($_COOKIE[$cookieName])); // e.g. "name-asc"
        if (strpos($raw, '-') !== false) {
          [$column, $direction] = explode('-', $raw, 2);
          if (!empty($column) && !empty($direction)) {
            $sort = ['column' => $column, 'direction' => $direction];
          }
        }
      }
    }

    return $sort;
  }

  /**
   * Infer cookie name for SSR sort fallback based on current route.
   * This mirrors names used in GridSorter (productSortPreference, etc.).
   */
  private function inferSortCookieName(): ?string
  {
    $uri = $this->getRequestUri();
    if (strpos($uri, '/products') !== false) {
      return 'productSortPreference';
    }
    if (strpos($uri, '/categories') !== false) {
      return 'categorySortPreference';
    }
    if (strpos($uri, '/suppliers') !== false) {
      return 'supplierSortPreference';
    }
    if (strpos($uri, '/stock-movements') !== false || strpos($uri, '/stockMovements') !== false) {
      return 'stockMovementsSortPreference';
    }
    return null;
  }

  /**
   * Build pagination link parameters
   * 
   * @param array $filter Filter parameters
   * @param array|null $sort Sort parameters
   * @param string $filterType Type of filter
   * @return array Parameters for pagination links
   */
  protected function buildPaginationLinkParams(
    array $filter,
    ?array $sort,
    string $filterType = 'status'
  ): array {
    $params = PaginationBuilder::buildLinkParams($_GET);

    // Add filter parameters
    $filterParams = FilterBuilder::buildFilterParams($filter, $filterType);
    $params = array_merge($params, $filterParams);

    // Add sort parameters
    if ($sort) {
      $sortParams = SortHelper::getSortParams($sort);
      $params = array_merge($params, $sortParams);
    }

    return $params;
  }

  /**
   * Validate page number and adjust if needed
   * 
   * @param int $page Current page
   * @param int $totalPages Total pages
   * @return int Valid page number
   */
  protected function validatePage(int $page, int $totalPages): int
  {
    return PaginationBuilder::validatePage($page, $totalPages);
  }

  /**
   * Calculate offset for database query
   * 
   * @param int $page Page number
   * @param int $perPage Records per page
   * @return int Offset value
   */
  protected function calculateOffset(int $page, int $perPage): int
  {
    return PaginationBuilder::calculateOffset($page, $perPage);
  }

  /**
   * Render a view
   * 
   * @param string $viewPath Path to view file
   * @param array $data Data to pass to view
   */
  protected function render(string $viewPath, array $data = []): void
  {
    // Extract data to make variables available in view
    extract($data);

    require_once __DIR__ . '/../Views/' . $viewPath;
  }

  /**
   * Get current request URI
   * 
   * @return string Request URI
   */
  protected function getRequestUri(): string
  {
    return $_SERVER['REQUEST_URI'] ?? '';
  }

  /**
   * Get current request method
   * 
   * @return string Request method (GET, POST, etc.)
   */
  protected function getRequestMethod(): string
  {
    return $_SERVER['REQUEST_METHOD'] ?? 'GET';
  }
}
