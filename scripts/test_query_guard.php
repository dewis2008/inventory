<?php

/**
 * QueryGuard Test Script
 *
 * This script tests the QueryGuard functionality to ensure that:
 * 1. Queries with WHERE user_id clauses are allowed
 * 2. Queries without WHERE clauses are blocked
 * 3. Queries without user_id filtering are blocked
 *
 * Run this from command line: php test_query_guard.php
 */

require_once __DIR__ . '/config/QueryGuard.php';

class QueryGuardTester
{
  private $passed = 0;
  private $failed = 0;
  private $tests = [];

  public function run()
  {
    echo "\n";
    echo "╔═══════════════════════════════════════════════════════════╗\n";
    echo "║           QueryGuard Security Test Suite                 ║\n";
    echo "╚═══════════════════════════════════════════════════════════╝\n";
    echo "\n";

    // Create mock PDO connection
    try {
      $dsn = "mysql:unix_socket=/Applications/XAMPP/xamppfiles/var/mysql/mysql.sock;dbname=test;charset=utf8mb4";
      $pdo = new PDO($dsn, 'root', '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
      ]);
    } catch (PDOException $e) {
      echo "❌ Cannot connect to database. Make sure MySQL is running.\n";
      echo "Error: " . $e->getMessage() . "\n\n";
      return;
    }

    // Create QueryGuard with user_id = 1
    $guard = new QueryGuard($pdo, 1);

    echo "Running security tests...\n\n";

    // Test 1: SELECT without WHERE should fail
    $this->test(
      "SELECT without WHERE clause (should BLOCK)",
      function () use ($guard) {
        $guard->prepare("SELECT * FROM products");
      },
      true // Should throw exception
    );

    // Test 2: SELECT with WHERE user_id should pass
    $this->test(
      "SELECT with WHERE user_id (should ALLOW)",
      function () use ($guard) {
        $guard->prepare("SELECT * FROM products WHERE user_id = ?");
      },
      false // Should NOT throw exception
    );

    // Test 3: SELECT with WHERE but no user_id should fail
    $this->test(
      "SELECT with WHERE but no user_id (should BLOCK)",
      function () use ($guard) {
        $guard->prepare("SELECT * FROM products WHERE status = 'active'");
      },
      true // Should throw exception
    );

    // Test 4: SELECT with table alias and user_id should pass
    $this->test(
      "SELECT with table alias p.user_id (should ALLOW)",
      function () use ($guard) {
        $guard->prepare("SELECT p.* FROM products p WHERE p.user_id = ?");
      },
      false // Should NOT throw exception
    );

    // Test 5: UPDATE without WHERE should fail
    $this->test(
      "UPDATE without WHERE clause (should BLOCK)",
      function () use ($guard) {
        $guard->prepare("UPDATE products SET stock = 100");
      },
      true // Should throw exception
    );

    // Test 6: UPDATE with WHERE user_id should pass
    $this->test(
      "UPDATE with WHERE user_id (should ALLOW)",
      function () use ($guard) {
        $guard->prepare("UPDATE products SET stock = 100 WHERE user_id = ? AND id = ?");
      },
      false // Should NOT throw exception
    );

    // Test 7: DELETE without WHERE should fail
    $this->test(
      "DELETE without WHERE clause (should BLOCK)",
      function () use ($guard) {
        $guard->prepare("DELETE FROM products");
      },
      true // Should throw exception
    );

    // Test 8: DELETE with WHERE user_id should pass
    $this->test(
      "DELETE with WHERE user_id (should ALLOW)",
      function () use ($guard) {
        $guard->prepare("DELETE FROM products WHERE user_id = ? AND id = ?");
      },
      false // Should NOT throw exception
    );

    // Test 9: Complex JOIN query with user_id should pass
    $this->test(
      "Complex JOIN with user_id (should ALLOW)",
      function () use ($guard) {
        $guard->prepare("
          SELECT p.*, c.name as category_name, s.name as supplier_name
          FROM products p
          LEFT JOIN categories c ON p.category_id = c.id
          LEFT JOIN suppliers s ON p.supplier_id = s.id
          WHERE p.user_id = ?
        ");
      },
      false // Should NOT throw exception
    );

    // Test 10: INSERT should always pass (no WHERE needed)
    $this->test(
      "INSERT statement (should ALLOW)",
      function () use ($guard) {
        $guard->prepare("INSERT INTO products (user_id, name, sku, price) VALUES (?, ?, ?, ?)");
      },
      false // Should NOT throw exception
    );

    // Test 11: Query on exempt table (users) without user_id should pass
    $this->test(
      "SELECT from exempt table 'users' (should ALLOW)",
      function () use ($guard) {
        $guard->prepare("SELECT * FROM users WHERE id = ?");
      },
      false // Should NOT throw exception
    );

    // Test 12: SELECT with WHERE 1=1 but no user_id should fail
    $this->test(
      "SELECT with WHERE 1=1 but no user_id (should BLOCK)",
      function () use ($guard) {
        $guard->prepare("SELECT * FROM products WHERE 1=1");
      },
      true // Should throw exception
    );

    // Test 13: Multiple WHERE conditions with user_id should pass
    $this->test(
      "SELECT with multiple WHERE including user_id (should ALLOW)",
      function () use ($guard) {
        $guard->prepare("SELECT * FROM products WHERE status = 'active' AND user_id = ? AND stock > 0");
      },
      false // Should NOT throw exception
    );

    // Print results
    echo "\n";
    echo "═══════════════════════════════════════════════════════════\n";
    echo "TEST RESULTS\n";
    echo "═══════════════════════════════════════════════════════════\n";
    echo "\n";

    foreach ($this->tests as $test) {
      $icon = $test['passed'] ? '✓' : '✗';
      $status = $test['passed'] ? 'PASS' : 'FAIL';
      echo "{$icon} {$status}: {$test['name']}\n";
      if (!$test['passed']) {
        echo "   Reason: {$test['reason']}\n";
      }
    }

    echo "\n";
    echo "Total Tests: " . count($this->tests) . "\n";
    echo "Passed: {$this->passed} ✓\n";
    echo "Failed: {$this->failed} ✗\n";
    echo "\n";

    if ($this->failed === 0) {
      echo "🎉 All tests passed! QueryGuard is working correctly.\n";
    } else {
      echo "⚠️  Some tests failed. Please review the QueryGuard implementation.\n";
    }

    echo "\n";
  }

  private function test($name, $callable, $shouldThrowException)
  {
    try {
      $callable();

      if ($shouldThrowException) {
        // Expected exception but didn't get one
        $this->failed++;
        $this->tests[] = [
          'name' => $name,
          'passed' => false,
          'reason' => 'Expected security exception but query was allowed'
        ];
      } else {
        // Expected success and got it
        $this->passed++;
        $this->tests[] = [
          'name' => $name,
          'passed' => true
        ];
      }
    } catch (Exception $e) {
      if ($shouldThrowException) {
        // Expected exception and got it
        $this->passed++;
        $this->tests[] = [
          'name' => $name,
          'passed' => true
        ];
      } else {
        // Didn't expect exception but got one
        $this->failed++;
        $this->tests[] = [
          'name' => $name,
          'passed' => false,
          'reason' => 'Unexpected exception: ' . $e->getMessage()
        ];
      }
    }
  }
}

// Run tests if executed directly
if (php_sapi_name() === 'cli') {
  $tester = new QueryGuardTester();
  $tester->run();
} else {
  echo "This script must be run from the command line.\n";
  echo "Usage: php test_query_guard.php\n";
}
