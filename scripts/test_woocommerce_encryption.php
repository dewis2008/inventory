<?php

/**
 * Test WooCommerce API Encryption
 *
 * This script tests that the WooCommerceAPI model correctly
 * encrypts credentials when saving and decrypts when retrieving.
 *
 * Usage:
 *   php scripts/test_woocommerce_encryption.php
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/Models/WooCommerceAPI.php';

echo "=== Testing WooCommerce API Encryption ===\n\n";

try {
    // Get a database connection
    $conn = getMasterConnection();
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Find an existing user or use NULL for system-wide API key
    $stmt = $conn->query("SELECT id FROM users LIMIT 1");
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    $testUserId = $user ? $user['id'] : null;

    if ($testUserId) {
        echo "Using test user ID: $testUserId\n\n";
    } else {
        echo "No users found, using NULL (system-wide API key)\n\n";
    }

    $apiModel = new App\Models\WooCommerceAPI($conn, $testUserId);

    // Test credentials
    $testName = "Encryption Test Store " . time();
    $testConsumerKey = "ck_test_" . bin2hex(random_bytes(16));
    $testConsumerSecret = "cs_test_" . bin2hex(random_bytes(16));
    $testAppPassword = "pass_test_" . bin2hex(random_bytes(16));

    echo "Test 1: Adding WooCommerce API with automatic encryption\n";
    echo "  Consumer Key (plaintext): $testConsumerKey\n";
    echo "  Consumer Secret (plaintext): $testConsumerSecret\n";
    echo "  App Password (plaintext): $testAppPassword\n\n";

    $result = $apiModel->add(
        $testName,
        'https://test-store.example.com',
        $testConsumerKey,
        $testConsumerSecret,
        'admin',
        $testAppPassword,
        true
    );

    if (!$result['success']) {
        throw new Exception("Failed to add API: " . $result['message']);
    }

    $apiId = $result['id'];
    echo "  ✓ API added successfully with ID: $apiId\n\n";

    // Verify data is encrypted in database
    echo "Test 2: Verifying data is encrypted in database\n";
    $stmt = $conn->prepare("SELECT consumer_key, consumer_secret, app_password FROM woocommerce_apis WHERE id = ?");
    $stmt->execute([$apiId]);
    $rawData = $stmt->fetch(PDO::FETCH_ASSOC);

    echo "  Stored consumer_key: " . substr($rawData['consumer_key'], 0, 50) . "...\n";
    echo "  Stored consumer_secret: " . substr($rawData['consumer_secret'], 0, 50) . "...\n";
    echo "  Stored app_password: " . substr($rawData['app_password'], 0, 50) . "...\n\n";

    if (strpos($rawData['consumer_key'], 'ENC:') !== 0) {
        throw new Exception("Consumer key is not encrypted in database!");
    }
    if (strpos($rawData['consumer_secret'], 'ENC:') !== 0) {
        throw new Exception("Consumer secret is not encrypted in database!");
    }
    if (strpos($rawData['app_password'], 'ENC:') !== 0) {
        throw new Exception("App password is not encrypted in database!");
    }

    echo "  ✓ All fields are properly encrypted (start with 'ENC:')\n\n";

    // Retrieve and verify automatic decryption
    echo "Test 3: Retrieving API with automatic decryption\n";
    $api = $apiModel->getById($apiId);

    if (!$api) {
        throw new Exception("Failed to retrieve API");
    }

    echo "  Retrieved consumer_key: {$api['consumer_key']}\n";
    echo "  Retrieved consumer_secret: {$api['consumer_secret']}\n";
    echo "  Retrieved app_password: {$api['app_password']}\n\n";

    if ($api['consumer_key'] !== $testConsumerKey) {
        throw new Exception("Decrypted consumer key doesn't match original!");
    }
    if ($api['consumer_secret'] !== $testConsumerSecret) {
        throw new Exception("Decrypted consumer secret doesn't match original!");
    }
    if ($api['app_password'] !== $testAppPassword) {
        throw new Exception("Decrypted app password doesn't match original!");
    }

    echo "  ✓ All fields decrypted correctly and match original values\n\n";

    // Test getAll() method
    echo "Test 4: Testing getAll() method with decryption\n";
    $allApis = $apiModel->getAll();

    $found = false;
    foreach ($allApis as $testApi) {
        if ($testApi['id'] == $apiId) {
            $found = true;
            if ($testApi['consumer_key'] !== $testConsumerKey) {
                throw new Exception("getAll() didn't decrypt properly!");
            }
        }
    }

    if (!$found) {
        throw new Exception("API not found in getAll() results");
    }

    echo "  ✓ getAll() method decrypts credentials correctly\n\n";

    // Test update with encryption
    echo "Test 5: Testing update with re-encryption\n";
    $newConsumerKey = "ck_updated_" . bin2hex(random_bytes(16));

    $updateResult = $apiModel->update(
        $apiId,
        $testName,
        'https://test-store.example.com',
        $newConsumerKey,  // New key
        $testConsumerSecret,
        'admin',
        $testAppPassword,
        true
    );

    if (!$updateResult['success']) {
        throw new Exception("Failed to update API: " . $updateResult['message']);
    }

    // Verify updated value is encrypted and decrypts correctly
    $updatedApi = $apiModel->getById($apiId);
    if ($updatedApi['consumer_key'] !== $newConsumerKey) {
        throw new Exception("Updated key doesn't match!");
    }

    echo "  ✓ Update successfully re-encrypts and decrypts credentials\n\n";

    // Cleanup
    echo "Test 6: Cleanup\n";
    $deleteResult = $apiModel->delete($apiId);

    if (!$deleteResult['success']) {
        throw new Exception("Failed to delete test API: " . $deleteResult['message']);
    }

    echo "  ✓ Test API deleted successfully\n\n";

    echo "=== All Tests Passed! ===\n\n";
    echo "Your WooCommerce API encryption is working correctly:\n";
    echo "✓ Credentials are encrypted before saving\n";
    echo "✓ Data is stored encrypted in database (with 'ENC:' prefix)\n";
    echo "✓ Credentials are automatically decrypted when retrieved\n";
    echo "✓ All methods (add, getById, getAll, update) work correctly\n\n";
    echo "You can now safely use the WooCommerceAPI model in your application.\n";
    echo "All sensitive credentials will be encrypted automatically.\n";

} catch (Exception $e) {
    echo "\n!!! ERROR !!!\n";
    echo "Test failed: " . $e->getMessage() . "\n";
    echo "\nPlease check:\n";
    echo "- ENCRYPTION_KEY is set in .env file\n";
    echo "- Database fields have been upgraded (run scripts/upgrade_encryption_fields.php)\n";
    echo "- app/Utils/Encryptor.php exists\n";
    exit(1);
}
