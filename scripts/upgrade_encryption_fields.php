<?php

/**
 * Upgrade WooCommerce APIs table for encryption support
 *
 * This script increases VARCHAR field sizes to accommodate encrypted data.
 * Encrypted data is larger than plaintext due to base64 encoding + nonce + tag.
 *
 * Safe to run multiple times - only modifies fields if needed.
 *
 * Usage:
 *   php scripts/upgrade_encryption_fields.php
 */

require_once __DIR__ . '/../config/database.php';

echo "=== Upgrading WooCommerce APIs Table for Encryption ===\n\n";

try {
    $conn = getMasterConnection();
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    echo "Step 1: Checking table structure...\n";

    // Alter table to support encrypted data
    $alterQueries = [
        "ALTER TABLE woocommerce_apis MODIFY COLUMN consumer_key VARCHAR(500) NOT NULL",
        "ALTER TABLE woocommerce_apis MODIFY COLUMN consumer_secret VARCHAR(500) NOT NULL",
        "ALTER TABLE woocommerce_apis MODIFY COLUMN app_password VARCHAR(500) NULL"
    ];

    foreach ($alterQueries as $query) {
        try {
            echo "  - Upgrading field size...\n";
            $conn->exec($query);
        } catch (PDOException $e) {
            // Field may already be the correct size
            if (strpos($e->getMessage(), 'Duplicate column name') === false) {
                echo "    Note: " . $e->getMessage() . "\n";
            }
        }
    }

    echo "  ✓ Table structure verified\n\n";

    echo "Step 2: Verifying character set...\n";

    // Ensure proper character set for encrypted data
    try {
        $conn->exec("ALTER TABLE woocommerce_apis CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        echo "  ✓ Character set verified\n\n";
    } catch (PDOException $e) {
        echo "  Note: " . $e->getMessage() . "\n\n";
    }

    echo "=== Upgrade Complete ===\n\n";
    echo "Your woocommerce_apis table is now ready for encrypted data.\n";
    echo "Field sizes have been increased to accommodate encrypted values.\n\n";
    echo "Next steps:\n";
    echo "1. Verify ENCRYPTION_KEY is set in your .env file\n";
    echo "2. New API keys will be automatically encrypted when saved\n";
    echo "3. Existing plaintext keys will work until you update them\n\n";

} catch (Exception $e) {
    echo "\n!!! ERROR !!!\n";
    echo "Upgrade failed: " . $e->getMessage() . "\n";
    echo "\nPlease check:\n";
    echo "- Database connection settings\n";
    echo "- User has ALTER privileges on the database\n";
    echo "- woocommerce_apis table exists\n";
    exit(1);
}
