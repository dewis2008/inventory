<?php

namespace App\Traits;

use Exception;

/**
 * ResponseHandler Trait
 * 
 * Provides standardized response handling for both AJAX and regular requests
 */
trait ResponseHandler
{
  /**
   * Handle operation result with appropriate response based on request type
   * 
   * @param array $result Result array with 'success' and 'message' keys
   * @param string $redirectUrl URL to redirect to on success (non-AJAX)
   * @param string|null $successMessage Optional custom success message
   * @throws Exception If operation failed
   */
  protected function handleResponse(array $result, string $redirectUrl, ?string $successMessage = null): void
  {
    if ($result['success']) {
      $message = $successMessage ?? $result['message'] ?? 'Operation successful';

      if ($this->isAjaxRequest()) {
        $this->jsonResponse([
          'success' => true,
          'message' => $message
        ]);
      }

      // For regular form submissions
      $_SESSION['swal_success'] = true;
      $_SESSION['swal_message'] = $message;
      header("Location: $redirectUrl");
      exit();
    }

    throw new Exception($result['message'] ?? 'Operation failed');
  }

  /**
   * Handle error with appropriate response based on request type
   * 
   * @param Exception $e Exception object
   * @param string $redirectUrl URL to redirect to (non-AJAX)
   * @param int $statusCode HTTP status code for AJAX response
   */
  protected function handleError(Exception $e, string $redirectUrl, int $statusCode = 400): void
  {
    if ($this->isAjaxRequest()) {
      $this->jsonResponse([
        'success' => false,
        'message' => $e->getMessage()
      ], $statusCode);
    }

    // For regular form submissions
    $_SESSION['swal_error'] = true;
    $_SESSION['swal_message'] = $e->getMessage();
    header("Location: $redirectUrl");
    exit();
  }

  /**
   * Send JSON response and terminate execution
   * 
   * @param array $data Data to encode as JSON
   * @param int $statusCode HTTP status code (default 200)
   */
  protected function jsonResponse(array $data, int $statusCode = 200): void
  {
    // Clean any output buffer
    if (ob_get_level()) {
      ob_clean();
    }

    header('Content-Type: application/json');
    http_response_code($statusCode);
    echo json_encode($data);
    exit();
  }

  /**
   * Send success JSON response
   * 
   * @param mixed $data Data to include in response
   * @param string $message Success message
   */
  protected function jsonSuccess($data = null, string $message = 'Success'): void
  {
    $response = ['success' => true, 'message' => $message];

    if ($data !== null) {
      if (is_array($data)) {
        $response = array_merge($response, $data);
      } else {
        $response['data'] = $data;
      }
    }

    $this->jsonResponse($response);
  }

  /**
   * Send error JSON response
   * 
   * @param string $message Error message
   * @param int $statusCode HTTP status code
   */
  protected function jsonError(string $message, int $statusCode = 400): void
  {
    $this->jsonResponse([
      'success' => false,
      'message' => $message
    ], $statusCode);
  }

  /**
   * Redirect to a URL
   * 
   * @param string $url URL to redirect to
   */
  protected function redirect(string $url): void
  {
    header("Location: $url");
    exit();
  }

  /**
   * Redirect with success message
   * 
   * @param string $url URL to redirect to
   * @param string $message Success message
   */
  protected function redirectWithSuccess(string $url, string $message): void
  {
    $_SESSION['swal_success'] = true;
    $_SESSION['swal_message'] = $message;
    $this->redirect($url);
  }

  /**
   * Redirect with error message
   * 
   * @param string $url URL to redirect to
   * @param string $message Error message
   */
  protected function redirectWithError(string $url, string $message): void
  {
    $_SESSION['swal_error'] = true;
    $_SESSION['swal_message'] = $message;
    $this->redirect($url);
  }
}
