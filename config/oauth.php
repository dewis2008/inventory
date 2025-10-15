<?php

/**
 * OAuth 2.0 Configuration
 * 
 * This file contains OAuth provider settings for Google and Facebook authentication.
 * Credentials are loaded from .env file for security.
 * 
 * SETUP INSTRUCTIONS:
 * 
 * 1. Copy .env.example to .env
 * 2. Update credentials in .env file:
 *    - GOOGLE_CLIENT_ID
 *    - GOOGLE_CLIENT_SECRET
 *    - FACEBOOK_APP_ID
 *    - FACEBOOK_APP_SECRET
 * 
 * 3. Google OAuth Setup:
 *    - Go to https://console.cloud.google.com/
 *    - Create/select project, enable Google+ API
 *    - Create OAuth 2.0 Client ID
 *    - Set authorized redirect URI: http://localhost/inventory/public/auth/google/callback
 *    - Copy Client ID and Client Secret to .env file
 * 
 * 4. Facebook OAuth Setup:
 *    - Go to https://developers.facebook.com/
 *    - Create app, add Facebook Login product
 *    - Set valid OAuth redirect URI: http://localhost/inventory/public/auth/facebook/callback
 *    - Copy App ID and App Secret to .env file
 * 
 * SECURITY NOTES:
 * - Credentials are stored in .env file (not committed to version control)
 * - Update redirect URIs in .env for production (use HTTPS)
 * - Never commit .env file to version control
 */

// Load environment variables
require_once __DIR__ . '/env.php';

class OAuthConfig
{
  // Google OAuth Settings (loaded from .env)
  const GOOGLE_CLIENT_ID = null; // Will be loaded from env
  const GOOGLE_CLIENT_SECRET = null; // Will be loaded from env
  const GOOGLE_REDIRECT_URI = null; // Will be loaded from env

  // Facebook OAuth Settings (loaded from .env)
  const FACEBOOK_APP_ID = null; // Will be loaded from env
  const FACEBOOK_APP_SECRET = null; // Will be loaded from env
  const FACEBOOK_REDIRECT_URI = null; // Will be loaded from env

  /**
   * Get Google OAuth provider configuration
   * 
   * @return array Configuration for Google OAuth
   */
  public static function getGoogleConfig()
  {
    return [
      'clientId' => EnvLoader::get('GOOGLE_CLIENT_ID', 'YOUR_GOOGLE_CLIENT_ID'),
      'clientSecret' => EnvLoader::get('GOOGLE_CLIENT_SECRET', 'YOUR_GOOGLE_CLIENT_SECRET'),
      'redirectUri' => EnvLoader::get('GOOGLE_REDIRECT_URI', 'http://localhost/inventory/public/auth/google/callback'),
    ];
  }

  /**
   * Get Facebook OAuth provider configuration
   * 
   * @return array Configuration for Facebook OAuth
   */
  public static function getFacebookConfig()
  {
    return [
      'clientId' => EnvLoader::get('FACEBOOK_APP_ID', 'YOUR_FACEBOOK_APP_ID'),
      'clientSecret' => EnvLoader::get('FACEBOOK_APP_SECRET', 'YOUR_FACEBOOK_APP_SECRET'),
      'redirectUri' => EnvLoader::get('FACEBOOK_REDIRECT_URI', 'http://localhost/inventory/public/auth/facebook/callback'),
      'graphApiVersion' => 'v18.0', // Facebook Graph API version
    ];
  }

  /**
   * Check if Google OAuth is configured
   * 
   * @return bool True if Google OAuth credentials are set
   */
  public static function isGoogleConfigured()
  {
    $clientId = EnvLoader::get('GOOGLE_CLIENT_ID');
    $clientSecret = EnvLoader::get('GOOGLE_CLIENT_SECRET');

    return !empty($clientId) &&
      !empty($clientSecret) &&
      $clientId !== 'YOUR_GOOGLE_CLIENT_ID' &&
      $clientSecret !== 'YOUR_GOOGLE_CLIENT_SECRET';
  }

  /**
   * Check if Facebook OAuth is configured
   * 
   * @return bool True if Facebook OAuth credentials are set
   */
  public static function isFacebookConfigured()
  {
    $appId = EnvLoader::get('FACEBOOK_APP_ID');
    $appSecret = EnvLoader::get('FACEBOOK_APP_SECRET');

    return !empty($appId) &&
      !empty($appSecret) &&
      $appId !== 'YOUR_FACEBOOK_APP_ID' &&
      $appSecret !== 'YOUR_FACEBOOK_APP_SECRET';
  }
}
