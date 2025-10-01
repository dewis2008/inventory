<?php

namespace App\Helpers;

/**
 * DataNormalizer
 * 
 * Provides methods to normalize and sanitize data arrays
 * Ensures consistent data types for JSON responses
 */
class DataNormalizer
{
  /**
   * Normalize an array of records based on a schema
   * 
   * @param array $records Array of records to normalize
   * @param array $schema Schema defining field types and defaults
   * @return array Normalized records
   */
  public static function normalizeArray(array $records, array $schema): array
  {
    if (!is_array($records)) {
      return [];
    }

    $normalized = [];
    foreach ($records as $record) {
      $normalized[] = self::normalizeRecord($record, $schema);
    }

    return $normalized;
  }

  /**
   * Normalize a single record based on a schema
   * 
   * @param array $record Record to normalize
   * @param array $schema Schema defining field types and defaults
   * @return array Normalized record
   */
  public static function normalizeRecord(array $record, array $schema): array
  {
    $normalized = [];

    foreach ($schema as $field => $config) {
      $type = $config['type'] ?? 'string';
      $default = $config['default'] ?? null;
      $value = $record[$field] ?? $default;

      $normalized[$field] = self::castValue($value, $type, $default);
    }

    return $normalized;
  }

  /**
   * Cast a value to a specific type
   * 
   * @param mixed $value Value to cast
   * @param string $type Target type ('int', 'string', 'float', 'bool', 'array')
   * @param mixed $default Default value if casting fails
   * @return mixed Casted value
   */
  private static function castValue($value, string $type, $default)
  {
    switch ($type) {
      case 'int':
        return (int)($value ?? $default ?? 0);
      
      case 'float':
        return (float)($value ?? $default ?? 0.0);
      
      case 'bool':
        return (bool)($value ?? $default ?? false);
      
      case 'array':
        return is_array($value) ? $value : ($default ?? []);
      
      case 'string':
      default:
        return (string)($value ?? $default ?? '');
    }
  }

  /**
   * Common schema for suppliers
   */
  public static function getSupplierSchema(): array
  {
    return [
      'id' => ['type' => 'int', 'default' => 0],
      'name' => ['type' => 'string', 'default' => ''],
      'email' => ['type' => 'string', 'default' => ''],
      'phone' => ['type' => 'string', 'default' => ''],
      'status' => ['type' => 'string', 'default' => 'active'],
      'image' => ['type' => 'string', 'default' => ''],
      'product_count' => ['type' => 'int', 'default' => 0],
    ];
  }

  /**
   * Common schema for stock movements
   */
  public static function getStockMovementSchema(): array
  {
    return [
      'id' => ['type' => 'int', 'default' => 0],
      'product_id' => ['type' => 'int', 'default' => 0],
      'product_name' => ['type' => 'string', 'default' => ''],
      'quantity' => ['type' => 'int', 'default' => 0],
      'type' => ['type' => 'string', 'default' => ''],
      'reference' => ['type' => 'string', 'default' => ''],
      'notes' => ['type' => 'string', 'default' => ''],
      'created_at' => ['type' => 'string', 'default' => ''],
    ];
  }

  /**
   * Common schema for categories
   */
  public static function getCategorySchema(): array
  {
    return [
      'id' => ['type' => 'int', 'default' => 0],
      'name' => ['type' => 'string', 'default' => ''],
      'description' => ['type' => 'string', 'default' => ''],
      'status' => ['type' => 'string', 'default' => 'active'],
      'image' => ['type' => 'string', 'default' => ''],
      'product_count' => ['type' => 'int', 'default' => 0],
    ];
  }

  /**
   * Common schema for products
   */
  public static function getProductSchema(): array
  {
    return [
      'id' => ['type' => 'int', 'default' => 0],
      'name' => ['type' => 'string', 'default' => ''],
      'sku' => ['type' => 'string', 'default' => ''],
      'description' => ['type' => 'string', 'default' => ''],
      'price' => ['type' => 'float', 'default' => 0.0],
      'stock' => ['type' => 'int', 'default' => 0],
      'category_id' => ['type' => 'int', 'default' => 0],
      'category_name' => ['type' => 'string', 'default' => ''],
      'supplier_id' => ['type' => 'int', 'default' => 0],
      'supplier_name' => ['type' => 'string', 'default' => ''],
      'status' => ['type' => 'string', 'default' => 'active'],
      'image' => ['type' => 'string', 'default' => ''],
    ];
  }
}

