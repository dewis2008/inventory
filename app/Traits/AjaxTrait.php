<?php

namespace App\Traits;

/**
 * AjaxTrait
 * 
 * Provides AJAX request detection functionality
 */
trait AjaxTrait
{
  /**
   * Check if the current request is an AJAX request
   * 
   * @return bool True if AJAX request, false otherwise
   */
  protected function isAjaxRequest(): bool
  {
    return isset($_SERVER['HTTP_X_REQUESTED_WITH']) &&
      strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
  }

  /**
   * Check if the current request method is POST
   * 
   * @return bool
   */
  protected function isPostRequest(): bool
  {
    return $_SERVER['REQUEST_METHOD'] === 'POST';
  }

  /**
   * Check if the current request method is GET
   * 
   * @return bool
   */
  protected function isGetRequest(): bool
  {
    return $_SERVER['REQUEST_METHOD'] === 'GET';
  }
}
