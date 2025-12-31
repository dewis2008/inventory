-- ============================================================================
-- Database Schema for Encrypted API Key Storage
-- ============================================================================
--
-- OWASP Security Compliance:
-- - All sensitive fields are designed to store encrypted data
-- - VARCHAR sizes accommodate base64-encoded encrypted values
-- - No plaintext credentials stored
-- - User isolation through foreign keys
-- - Audit trail with timestamps
--
-- Prerequisites:
-- - ENCRYPTION_KEY environment variable must be set
-- - app/Utils/Encryptor.php must be available
--
-- ============================================================================

-- Drop table if exists (for clean setup)
-- DROP TABLE IF EXISTS api_keys;

-- ============================================================================
-- API Keys Table
-- ============================================================================
--
-- This table stores encrypted API credentials for third-party services.
-- All sensitive fields (api_key, api_secret, etc.) will be encrypted
-- at the application level before storage.
--

CREATE TABLE IF NOT EXISTS api_keys (
    -- Primary identifier
    id INT AUTO_INCREMENT PRIMARY KEY,

    -- User association (for multi-tenant systems)
    -- Use NULL for system-wide API keys
    user_id INT NULL,

    -- API identification
    service_name VARCHAR(100) NOT NULL COMMENT 'Service name (e.g., "stripe", "woocommerce", "mailgun")',
    environment VARCHAR(20) NOT NULL DEFAULT 'production' COMMENT 'Environment: production, staging, development',

    -- Encrypted credentials
    -- VARCHAR(500) accommodates encrypted data with IV/nonce and auth tags
    api_key VARCHAR(500) NOT NULL COMMENT 'Encrypted API key/consumer key',
    api_secret VARCHAR(500) NULL COMMENT 'Encrypted API secret/consumer secret',

    -- Optional encrypted fields for services requiring additional auth
    access_token VARCHAR(500) NULL COMMENT 'Encrypted OAuth access token',
    refresh_token VARCHAR(500) NULL COMMENT 'Encrypted OAuth refresh token',

    -- API configuration (non-sensitive, can be plaintext)
    api_url VARCHAR(255) NULL COMMENT 'Base API URL or endpoint',
    api_version VARCHAR(20) NULL COMMENT 'API version',

    -- Status and metadata
    is_active TINYINT(1) NOT NULL DEFAULT 1 COMMENT 'Whether this API key is currently active',
    expires_at DATETIME NULL COMMENT 'Expiration date for rotating keys',
    last_used_at DATETIME NULL COMMENT 'Last time this API key was used',

    -- Additional metadata (JSON for flexibility)
    metadata JSON NULL COMMENT 'Additional non-sensitive configuration as JSON',

    -- Audit trail
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    created_by INT NULL COMMENT 'User ID who created this record',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    updated_by INT NULL COMMENT 'User ID who last updated this record',

    -- Indexes for performance
    INDEX idx_user_service (user_id, service_name),
    INDEX idx_service_env (service_name, environment),
    INDEX idx_active (is_active),
    INDEX idx_expires (expires_at),

    -- Unique constraint to prevent duplicate configurations
    UNIQUE KEY unique_api_config (user_id, service_name, environment),

    -- Foreign key constraints (uncomment if you have a users table)
    -- FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    -- FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
    -- FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL,

    -- Character set for international support
    CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci

) ENGINE=InnoDB COMMENT='Encrypted API credentials storage';

-- ============================================================================
-- API Key Rotation Log (Optional but Recommended)
-- ============================================================================
--
-- Track API key rotation for audit and compliance purposes.
-- Helps maintain security by enforcing key rotation policies.
--

CREATE TABLE IF NOT EXISTS api_key_rotation_log (
    id INT AUTO_INCREMENT PRIMARY KEY,

    -- Reference to the API key
    api_key_id INT NOT NULL,

    -- Rotation details
    rotation_reason VARCHAR(100) NULL COMMENT 'Reason for rotation (e.g., "scheduled", "compromised", "manual")',
    rotated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    rotated_by INT NULL COMMENT 'User ID who performed the rotation',

    -- Old key hash (for verification, NOT the actual key)
    -- Store SHA-256 hash of the old encrypted value for comparison
    old_key_hash VARCHAR(64) NULL COMMENT 'SHA-256 hash of old encrypted key',

    -- Status
    rotation_status ENUM('success', 'failed', 'pending') NOT NULL DEFAULT 'success',
    notes TEXT NULL COMMENT 'Additional notes about the rotation',

    -- Indexes
    INDEX idx_api_key (api_key_id),
    INDEX idx_rotated_at (rotated_at),

    -- Foreign key
    FOREIGN KEY (api_key_id) REFERENCES api_keys(id) ON DELETE CASCADE,

    CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci

) ENGINE=InnoDB COMMENT='API key rotation audit log';

-- ============================================================================
-- Security Audit Log (Optional but Recommended)
-- ============================================================================
--
-- Log all access to sensitive API credentials for security monitoring.
-- Helps detect unauthorized access and troubleshoot issues.
--

CREATE TABLE IF NOT EXISTS api_key_access_log (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,

    -- Reference to the API key
    api_key_id INT NOT NULL,

    -- Access details
    accessed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    accessed_by INT NULL COMMENT 'User ID who accessed the key',

    -- Context
    operation VARCHAR(50) NOT NULL COMMENT 'Operation: decrypt, test_connection, rotate, etc.',
    ip_address VARCHAR(45) NULL COMMENT 'IP address (supports IPv6)',
    user_agent VARCHAR(255) NULL COMMENT 'User agent string',

    -- Result
    success TINYINT(1) NOT NULL DEFAULT 1 COMMENT 'Whether the operation was successful',
    error_message VARCHAR(255) NULL COMMENT 'Error message if failed',

    -- Indexes (partitioning recommended for large datasets)
    INDEX idx_api_key (api_key_id),
    INDEX idx_accessed_at (accessed_at),
    INDEX idx_accessed_by (accessed_by),
    INDEX idx_operation (operation),

    -- Foreign key
    FOREIGN KEY (api_key_id) REFERENCES api_keys(id) ON DELETE CASCADE,

    CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci

) ENGINE=InnoDB COMMENT='API key access audit log';

-- ============================================================================
-- Example Data (Development/Testing Only)
-- ============================================================================
--
-- DO NOT insert real API keys here!
-- These are examples showing the structure.
-- In production, insert through the application layer where encryption happens.
--

-- Example 1: System-wide Stripe API key
-- INSERT INTO api_keys (user_id, service_name, environment, api_key, api_secret, api_url, is_active)
-- VALUES (
--     NULL,
--     'stripe',
--     'production',
--     'ENC:...',  -- Encrypted using Encryptor::encrypt()
--     'ENC:...',  -- Encrypted using Encryptor::encrypt()
--     'https://api.stripe.com',
--     1
-- );

-- Example 2: User-specific WooCommerce API
-- INSERT INTO api_keys (user_id, service_name, environment, api_key, api_secret, api_url, is_active)
-- VALUES (
--     123,
--     'woocommerce',
--     'production',
--     'ENC:...',  -- Encrypted consumer key
--     'ENC:...',  -- Encrypted consumer secret
--     'https://mystore.com/wp-json/wc/v3',
--     1
-- );

-- ============================================================================
-- Security Best Practices
-- ============================================================================
--
-- 1. ENCRYPTION KEY MANAGEMENT:
--    - Store ENCRYPTION_KEY in environment variables, not in code or database
--    - Use different keys for development, staging, and production
--    - Back up your encryption key securely (if lost, data cannot be decrypted)
--    - Rotate encryption keys periodically (requires re-encrypting all data)
--
-- 2. DATABASE SECURITY:
--    - Enable MySQL encryption at rest (InnoDB encryption)
--    - Use SSL/TLS for database connections
--    - Restrict database user permissions (least privilege)
--    - Regular security patches and updates
--
-- 3. ACCESS CONTROL:
--    - Implement role-based access control (RBAC)
--    - Log all access to sensitive data
--    - Use prepared statements to prevent SQL injection
--    - Implement rate limiting on API key operations
--
-- 4. MONITORING:
--    - Monitor api_key_access_log for suspicious patterns
--    - Alert on failed decryption attempts (possible tampering)
--    - Track API key usage and rotation compliance
--    - Regular security audits
--
-- 5. COMPLIANCE:
--    - Document key management procedures
--    - Implement key rotation policies
--    - Maintain audit logs for compliance (SOC 2, PCI-DSS, GDPR)
--    - Regular security assessments
--
-- ============================================================================
