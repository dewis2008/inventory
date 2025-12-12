<?php

namespace App\Helpers;

/**
 * FilterBuilder
 * 
 * Builds filter arrays from request parameters
 */
class FilterBuilder
{
  /**
   * Build standard active/inactive status filter from GET parameters
   * 
   * @param array $get GET parameters
   * @return array Filter array with show_active and show_inactive keys
   */
  public static function buildStatusFilter(array $get): array
  {
    $showActive = isset($get['show_active'])
      ? ($get['show_active'] === '1' || strtolower($get['show_active']) === 'true')
      : true;
    $showInactive = isset($get['show_inactive'])
      ? ($get['show_inactive'] === '1' || strtolower($get['show_inactive']) === 'true')
      : true;

    // WooCommerce status filters
    $showPublished = isset($get['show_published'])
      ? ($get['show_published'] === '1' || strtolower($get['show_published']) === 'true')
      : true;
    $showDraft = isset($get['show_draft'])
      ? ($get['show_draft'] === '1' || strtolower($get['show_draft']) === 'true')
      : true;
    $showPending = isset($get['show_pending'])
      ? ($get['show_pending'] === '1' || strtolower($get['show_pending']) === 'true')
      : true;

    // Special case: if all filters are explicitly unchecked, show no results
    if (
      !$showActive && !$showInactive && !$showPublished && !$showDraft && !$showPending &&
      (isset($get['show_active']) || isset($get['show_inactive']) ||
        isset($get['show_published']) || isset($get['show_draft']) || isset($get['show_pending']))
    ) {
      return [
        'show_active' => false,
        'show_inactive' => false,
        'show_published' => false,
        'show_draft' => false,
        'show_pending' => false,
        'show_no_filters' => true  // Flag to indicate no filters are enabled
      ];
    }

    return [
      'show_active' => $showActive,
      'show_inactive' => $showInactive,
      'show_published' => $showPublished,
      'show_draft' => $showDraft,
      'show_pending' => $showPending
    ];
  }

  /**
   * Build product-specific filter including stock status
   * 
   * @param array $get GET parameters
   * @return array Filter array
   */
  public static function buildProductFilter(array $get): array
  {
    $filter = self::buildStatusFilter($get);
    $filter['stock_status'] = $get['stock_status'] ?? null;
    $filter['category'] = isset($get['category']) && $get['category'] !== ''
      ? (int)$get['category']
      : null;
    $filter['supplier'] = isset($get['supplier']) && $get['supplier'] !== ''
      ? (int)$get['supplier']
      : null;

    return $filter;
  }

  /**
   * Build stock movement filter (in/out)
   * 
   * @param array $get GET parameters
   * @return array Filter array
   */
  public static function buildStockMovementFilter(array $get): array
  {
    return [
      'show_in' => isset($get['show_in'])
        ? $get['show_in'] === '1' || strtolower($get['show_in']) === 'true'
        : true,
      'show_out' => isset($get['show_out'])
        ? $get['show_out'] === '1' || strtolower($get['show_out']) === 'true'
        : true
    ];
  }

  /**
   * Build filter parameters for pagination links
   * 
   * @param array $filter Filter array
   * @param string $type Filter type ('status', 'product', 'stock_movement')
   * @return array Parameters for pagination
   */
  public static function buildFilterParams(array $filter, string $type = 'status'): array
  {
    $params = [];

    switch ($type) {
      case 'product':
        // Handle special case where no filters are enabled
        if (isset($filter['show_no_filters']) && $filter['show_no_filters']) {
          $params['show_active'] = '0';
          $params['show_inactive'] = '0';
        } else {
          $params['show_active'] = !empty($filter['show_active']) ? '1' : '0';
          $params['show_inactive'] = !empty($filter['show_inactive']) ? '1' : '0';
        }
        if (isset($filter['stock_status'])) {
          $params['stock_status'] = $filter['stock_status'];
        }
        if (isset($filter['category'])) {
          $params['category'] = $filter['category'];
        }
        if (isset($filter['supplier'])) {
          $params['supplier'] = $filter['supplier'];
        }
        break;

      case 'stock_movement':
        $params['show_in'] = !empty($filter['show_in']) ? '1' : '0';
        $params['show_out'] = !empty($filter['show_out']) ? '1' : '0';
        break;

      case 'status':
      default:
        // Handle special case where no filters are enabled
        if (isset($filter['show_no_filters']) && $filter['show_no_filters']) {
          $params['show_active'] = '0';
          $params['show_inactive'] = '0';
        } else {
          $params['show_active'] = !empty($filter['show_active']) ? '1' : '0';
          $params['show_inactive'] = !empty($filter['show_inactive']) ? '1' : '0';
        }
        break;
    }

    return $params;
  }
}
