<?php

/**
 * Email Configuration
 * Configure email settings for sending notifications
 * 
 * Email credentials are loaded from .env file
 * See .env.example for required variables
 */

// Load environment variables
require_once __DIR__ . '/env.php';

class EmailConfig
{
  /**
   * Get email method from environment
   */
  private static function getMethod()
  {
    return EnvLoader::get('EMAIL_METHOD', 'mail');
  }

  /**
   * Get SMTP host from environment
   */
  private static function getSmtpHost()
  {
    return EnvLoader::get('EMAIL_SMTP_HOST', 'smtp.gmail.com');
  }

  /**
   * Get SMTP port from environment
   */
  private static function getSmtpPort()
  {
    return (int) EnvLoader::get('EMAIL_SMTP_PORT', 587);
  }

  /**
   * Get SMTP username from environment
   */
  private static function getSmtpUsername()
  {
    return EnvLoader::get('EMAIL_SMTP_USERNAME', '');
  }

  /**
   * Get SMTP password from environment
   */
  private static function getSmtpPassword()
  {
    return EnvLoader::get('EMAIL_SMTP_PASSWORD', '');
  }

  /**
   * Get SMTP encryption from environment
   */
  private static function getSmtpEncryption()
  {
    return EnvLoader::get('EMAIL_SMTP_ENCRYPTION', 'tls');
  }

  /**
   * Get from email from environment
   */
  private static function getFromEmail()
  {
    return EnvLoader::get('EMAIL_FROM_EMAIL', 'noreply@inventory-system.local');
  }

  /**
   * Get from name from environment
   */
  private static function getFromName()
  {
    return EnvLoader::get('EMAIL_FROM_NAME', 'Inventory Management System');
  }

  /**
   * Get support email from environment
   */
  private static function getSupportEmail()
  {
    return EnvLoader::get('EMAIL_SUPPORT_EMAIL', 'support@inventory-system.local');
  }

  /**
   * Get company name from environment
   */
  private static function getCompanyName()
  {
    return EnvLoader::get('EMAIL_COMPANY_NAME', 'Inventory Management System');
  }

  /**
   * Get email configuration array
   */
  public static function getConfig()
  {
    return [
      'method' => self::getMethod(),
      'smtp' => [
        'host' => self::getSmtpHost(),
        'port' => self::getSmtpPort(),
        'username' => self::getSmtpUsername(),
        'password' => self::getSmtpPassword(),
        'encryption' => self::getSmtpEncryption(),
      ],
      'from' => [
        'email' => self::getFromEmail(),
        'name' => self::getFromName(),
      ],
      'support_email' => self::getSupportEmail(),
      'company_name' => self::getCompanyName(),
    ];
  }

  /**
   * Check if SMTP is configured
   */
  public static function isSmtpConfigured()
  {
    return self::getMethod() === 'smtp' &&
      !empty(self::getSmtpHost()) &&
      !empty(self::getSmtpUsername()) &&
      !empty(self::getSmtpPassword());
  }
}
