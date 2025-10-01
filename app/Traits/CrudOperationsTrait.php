<?php

namespace App\Traits;

use App\Helpers\ActivityLogger;
use Exception;

/**
 * CrudOperationsTrait
 * 
 * Provides common CRUD operations for controllers
 * Reduces code duplication across Product, Category, and Supplier controllers
 */
trait CrudOperationsTrait
{
  /**
   * Handle bulk deletion of records
   * 
   * @param object $model Model instance with bulkDelete method
   * @param int $userId User ID
   * @param string $entityType Entity type for activity logging (e.g., 'product', 'category')
   * @return void (sends JSON response)
   */
  protected function handleBulkDelete($model, int $userId, string $entityType): void
  {
    try {
      // Parse JSON request body
      $data = json_decode(file_get_contents('php://input'), true);
      $ids = $data['ids'] ?? [];

      // Validate input
      if (empty($ids)) {
        throw new Exception('No items selected');
      }

      // Perform bulk deletion
      $result = $model->bulkDelete($userId, $ids);

      if ($result['success']) {
        // Log each deleted item
        $itemsKey = $entityType . 's'; // e.g., 'products', 'categories'
        if (isset($result[$itemsKey]) && is_array($result[$itemsKey])) {
          foreach ($result[$itemsKey] as $item) {
            ActivityLogger::log($entityType, $item['name'], 'deleted', null, $userId);
          }
        }
        ActivityLogger::broadcastDashboardUpdate([], $userId);
        $this->jsonSuccess(null, ucfirst($entityType) . 's deleted successfully');
      } else {
        throw new Exception($result['message']);
      }
    } catch (Exception $e) {
      $this->jsonError($e->getMessage(), 400);
    }
  }

  /**
   * Get details of a single record
   * Returns JSON for AJAX requests, redirects for regular requests
   * 
   * @param object $model Model instance with getById method
   * @param int $id Record ID
   * @param int $userId User ID
   * @param string $entityType Entity type (e.g., 'product', 'category')
   * @param string $redirectUrl URL to redirect to on error
   * @param callable|null $enrichData Optional callback to enrich data before returning
   * @return void (sends JSON response or renders view)
   */
  protected function handleDetails(
    $model,
    int $id,
    int $userId,
    string $entityType,
    string $redirectUrl,
    ?callable $enrichData = null
  ): void {
    try {
      // Fetch record from database (assuming model has a method like getProductById, getCategoryById, etc.)
      $methodName = 'get' . ucfirst($entityType) . 'ById';
      $record = $model->$methodName($userId, $id);

      // Handle record not found
      if (!$record) {
        if ($this->isAjaxRequest()) {
          $this->jsonError(ucfirst($entityType) . ' not found', 404);
        } else {
          $this->redirectWithError($redirectUrl, ucfirst($entityType) . ' not found');
        }
      }

      // Enrich data if callback provided
      if ($enrichData) {
        $record = $enrichData($record, $model, $userId, $id);
      }

      // Return appropriate response
      if ($this->isAjaxRequest()) {
        $this->jsonSuccess([$entityType => $record]);
      }

      // For non-AJAX requests, render details view (optional - can be handled by controller)
      $this->render($entityType . 's/details.php', [$entityType => $record]);
    } catch (Exception $e) {
      if ($this->isAjaxRequest()) {
        $this->jsonError('Error fetching ' . $entityType . ' details', 500);
      } else {
        $this->redirectWithError($redirectUrl, 'Error fetching ' . $entityType . ' details');
      }
    }
  }

  /**
   * Handle AJAX search with pagination
   * 
   * @param object $model Model instance
   * @param int $userId User ID
   * @param array $pagination Pagination parameters
   * @param array $filter Filter parameters
   * @param array|null $sort Sort parameters
   * @param string $filterType Filter type (e.g., 'product', 'status')
   * @param string $countMethod Method name to get filtered count
   * @param string $getAllMethod Method name to get all records
   * @param string $entityType Entity type for response key (e.g., 'products', 'categories')
   * @param callable|null $processResults Optional callback to process results before returning
   * @return void (sends JSON response)
   */
  protected function handleSearchAjax(
    $model,
    int $userId,
    array $pagination,
    array $filter,
    ?array $sort,
    string $filterType,
    string $countMethod,
    string $getAllMethod,
    string $entityType,
    ?callable $processResults = null
  ): void {
    try {
      // Get total filtered count
      $total = $model->$countMethod($userId, $filter, $pagination['search']);

      // Build pagination
      $paginationParams = $this->buildPaginationLinkParams($filter, $sort, $filterType);
      $paginationObj = \App\Helpers\PaginationBuilder::build(
        $pagination['page'],
        $total,
        $pagination['per_page'],
        $paginationParams
      );

      // Get records
      $records = $model->$getAllMethod(
        $userId,
        $pagination['per_page'],
        $this->calculateOffset($pagination['page'], $pagination['per_page']),
        $filter,
        $pagination['search'],
        $sort
      );

      // Process results if callback provided
      if ($processResults) {
        $records = $processResults($records, $model, $userId, $sort);
      }

      // Return JSON response
      $this->jsonSuccess([
        $entityType => $records,
        'total' => $total,
        'pagination' => $paginationObj->render()
      ]);
    } catch (Exception $e) {
      $this->jsonError($e->getMessage(), 400);
    }
  }

  /**
   * Handle AJAX search with custom search logic (for cases with different search methods)
   * 
   * @param object $model Model instance
   * @param int $userId User ID
   * @param array $pagination Pagination parameters
   * @param array $filter Filter parameters
   * @param array|null $sort Sort parameters
   * @param string $filterType Filter type
   * @param string $entityType Entity type for response key
   * @param callable $getDataCallback Callback to get data and count
   * @param callable|null $normalizeData Optional callback to normalize data
   * @return void (sends JSON response)
   */
  protected function handleSearchAjaxCustom(
    $model,
    int $userId,
    array $pagination,
    array $filter,
    ?array $sort,
    string $filterType,
    string $entityType,
    callable $getDataCallback,
    ?callable $normalizeData = null
  ): void {
    try {
      // Get data and count using callback
      ['records' => $records, 'total' => $total] = $getDataCallback($model, $userId, $pagination, $filter, $sort);

      // Build pagination
      $paginationParams = $this->buildPaginationLinkParams($filter, $sort, $filterType);
      $paginationObj = \App\Helpers\PaginationBuilder::build(
        $pagination['page'],
        $total,
        $pagination['per_page'],
        $paginationParams
      );

      // Normalize data if callback provided
      if ($normalizeData) {
        $records = $normalizeData($records);
      }

      // Return JSON response
      $this->jsonSuccess([
        $entityType => $records,
        'total' => $total,
        'pagination' => $paginationObj->render()
      ]);
    } catch (Exception $e) {
      error_log($entityType . ' searchAjax error: ' . $e->getMessage());
      error_log($entityType . ' searchAjax trace: ' . $e->getTraceAsString());
      $this->jsonError($e->getMessage(), 400);
    }
  }
}
