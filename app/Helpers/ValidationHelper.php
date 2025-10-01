<?php

namespace App\Helpers;

/**
 * ValidationHelper
 * 
 * Provides common validation methods
 */
class ValidationHelper
{
  /**
   * Validate email address
   * 
   * @param string $email Email to validate
   * @return string|null Error message or null if valid
   */
  public static function validateEmail(string $email): ?string
  {
    $email = trim($email);

    if (empty($email)) {
      return 'Email is required';
    }

    if (strlen($email) > 255) {
      return 'Email must not exceed 255 characters';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
      return 'Please enter a valid email address';
    }

    // Enhanced email validation
    if (!preg_match('/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/', $email)) {
      return 'Email format is invalid';
    }

    // Check for invalid email patterns
    if (
      strpos($email, '..') !== false ||
      substr($email, 0, 1) === '.' ||
      substr($email, -1) === '.'
    ) {
      return 'Email contains invalid formatting';
    }

    return null;
  }

  /**
   * Validate phone number
   * 
   * @param string $phone Phone number to validate
   * @param bool $required Whether phone is required
   * @return string|null Error message or null if valid
   */
  public static function validatePhone(string $phone, bool $required = false): ?string
  {
    $phone = trim($phone);

    if (empty($phone)) {
      return $required ? 'Phone number is required' : null;
    }

    if (strlen($phone) > 20) {
      return 'Phone number must not exceed 20 characters';
    }

    if (!preg_match('/^[\+]?[0-9\s\-\(\)\.]{7,20}$/', $phone)) {
      return 'Please enter a valid phone number';
    }

    // Check minimum digit count
    $digitCount = preg_replace('/\D/', '', $phone);
    if (strlen($digitCount) < 7) {
      return 'Phone number must contain at least 7 digits';
    }

    return null;
  }

  /**
   * Validate name field
   * 
   * @param string $name Name to validate
   * @param int $minLength Minimum length
   * @param int $maxLength Maximum length
   * @param string $fieldName Field name for error messages
   * @return string|null Error message or null if valid
   */
  public static function validateName(
    string $name,
    int $minLength = 2,
    int $maxLength = 255,
    string $fieldName = 'Name'
  ): ?string {
    $name = trim($name);

    if (empty($name)) {
      return "$fieldName is required";
    }

    if (strlen($name) < $minLength) {
      return "$fieldName must be at least $minLength characters long";
    }

    if (strlen($name) > $maxLength) {
      return "$fieldName must not exceed $maxLength characters";
    }

    return null;
  }

  /**
   * Validate supplier name with allowed characters
   * 
   * @param string $name Name to validate
   * @param int $minLength Minimum length
   * @param int $maxLength Maximum length
   * @return string|null Error message or null if valid
   */
  public static function validateSupplierName(
    string $name,
    int $minLength = 2,
    int $maxLength = 255
  ): ?string {
    $basicValidation = self::validateName($name, $minLength, $maxLength, 'Supplier name');
    if ($basicValidation !== null) {
      return $basicValidation;
    }

    // Check for valid name characters
    if (!preg_match('/^[a-zA-Z0-9\s\-\'\.&]+$/', trim($name))) {
      return 'Supplier name contains invalid characters. Only letters, numbers, spaces, hyphens, apostrophes, periods, and & are allowed';
    }

    return null;
  }

  /**
   * Validate required field
   * 
   * @param mixed $value Value to check
   * @param string $fieldName Field name for error message
   * @return string|null Error message or null if valid
   */
  public static function validateRequired($value, string $fieldName): ?string
  {
    if (empty($value) && $value !== '0' && $value !== 0) {
      return "$fieldName is required";
    }

    return null;
  }

  /**
   * Validate numeric value
   * 
   * @param mixed $value Value to validate
   * @param string $fieldName Field name for error message
   * @param float|null $min Minimum value
   * @param float|null $max Maximum value
   * @return string|null Error message or null if valid
   */
  public static function validateNumeric(
    $value,
    string $fieldName,
    ?float $min = null,
    ?float $max = null
  ): ?string {
    if (!is_numeric($value)) {
      return "$fieldName must be a number";
    }

    $numValue = floatval($value);

    if ($min !== null && $numValue < $min) {
      return "$fieldName cannot be less than $min";
    }

    if ($max !== null && $numValue > $max) {
      return "$fieldName cannot be greater than $max";
    }

    return null;
  }

  /**
   * Validate status value
   * 
   * @param string $status Status to validate
   * @param array $validStatuses Valid status values
   * @return string|null Error message or null if valid
   */
  public static function validateStatus(
    string $status,
    array $validStatuses = ['active', 'inactive']
  ): ?string {
    if (!in_array($status, $validStatuses)) {
      return 'Invalid status value. Must be one of: ' . implode(', ', $validStatuses);
    }

    return null;
  }

  /**
   * Validate array of values
   * 
   * @param array $data Data to validate
   * @param array $rules Validation rules
   * @return array Array of errors (empty if valid)
   */
  public static function validate(array $data, array $rules): array
  {
    $errors = [];

    foreach ($rules as $field => $fieldRules) {
      $value = $data[$field] ?? null;

      foreach ($fieldRules as $rule => $params) {
        $error = null;

        switch ($rule) {
          case 'required':
            $error = self::validateRequired($value, $params);
            break;
          case 'email':
            $error = self::validateEmail($value ?? '');
            break;
          case 'phone':
            $error = self::validatePhone($value ?? '', $params ?? false);
            break;
          case 'name':
            $min = $params['min'] ?? 2;
            $max = $params['max'] ?? 255;
            $fieldName = $params['field_name'] ?? ucfirst($field);
            $error = self::validateName($value ?? '', $min, $max, $fieldName);
            break;
          case 'numeric':
            $min = $params['min'] ?? null;
            $max = $params['max'] ?? null;
            $error = self::validateNumeric($value, ucfirst($field), $min, $max);
            break;
          case 'status':
            $error = self::validateStatus($value ?? '', $params ?? ['active', 'inactive']);
            break;
        }

        if ($error !== null) {
          $errors[$field] = $error;
          break; // Stop at first error for this field
        }
      }
    }

    return $errors;
  }
}
