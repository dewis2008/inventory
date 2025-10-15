<?php

namespace App\Helpers;

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/../../config/email.php';

/**
 * Email Helper
 * Handles sending emails for password resets and notifications
 */
class EmailHelper
{
  /**
   * Send email verification link
   * 
   * @param string $toEmail Recipient email address
   * @param string $toName Recipient name
   * @param string $verificationToken Verification token
   * @return bool True if email sent successfully
   */
  public static function sendEmailVerification($toEmail, $toName, $verificationToken)
  {
    $config = \EmailConfig::getConfig();
    $subject = 'Verify Your Email Address - ' . $config['company_name'];

    $message = self::getEmailVerificationTemplate($toName, $verificationToken);

    return self::sendEmail($toEmail, $toName, $subject, $message);
  }

  /**
   * Send password reset code via email
   * 
   * @param string $toEmail Recipient email address
   * @param string $toName Recipient name
   * @param string $code 6-digit verification code
   * @return bool True if email sent successfully
   */
  public static function sendPasswordResetCode($toEmail, $toName, $code)
  {
    $config = \EmailConfig::getConfig();
    $subject = 'Password Reset Code - ' . $config['company_name'];

    $message = self::getPasswordResetTemplate($toName, $code);

    return self::sendEmail($toEmail, $toName, $subject, $message);
  }

  /**
   * Send email using configured method (mail or SMTP)
   * 
   * @param string $toEmail Recipient email
   * @param string $toName Recipient name
   * @param string $subject Email subject
   * @param string $message Email body (HTML)
   * @return bool True if sent successfully
   */
  public static function sendEmail($toEmail, $toName, $subject, $message)
  {
    $config = \EmailConfig::getConfig();

    try {
      if ($config['method'] === 'smtp' || \EmailConfig::isSmtpConfigured()) {
        // Use PHPMailer for SMTP
        return self::sendEmailViaSMTP($toEmail, $toName, $subject, $message, $config);
      } else {
        // Use PHP's built-in mail function (not recommended for production)
        return self::sendEmailViaMail($toEmail, $toName, $subject, $message, $config);
      }
    } catch (Exception $e) {
      error_log("Email sending failed: " . $e->getMessage());
      return false;
    }
  }

  /**
   * Send email via SMTP using PHPMailer
   * 
   * @param string $toEmail Recipient email
   * @param string $toName Recipient name
   * @param string $subject Email subject
   * @param string $message Email body (HTML)
   * @param array $config Email configuration
   * @return bool True if sent successfully
   */
  private static function sendEmailViaSMTP($toEmail, $toName, $subject, $message, $config)
  {
    try {
      $mail = new PHPMailer(true);

      // Server settings
      $mail->isSMTP();
      $mail->Host       = $config['smtp']['host'];
      $mail->SMTPAuth   = true;
      $mail->Username   = $config['smtp']['username'];
      $mail->Password   = $config['smtp']['password'];
      $mail->SMTPSecure = $config['smtp']['encryption'];
      $mail->Port       = $config['smtp']['port'];
      $mail->CharSet    = 'UTF-8';

      // Recipients
      $mail->setFrom($config['from']['email'], $config['from']['name']);
      $mail->addAddress($toEmail, $toName);
      $mail->addReplyTo($config['support_email'], $config['company_name']);

      // Content
      $mail->isHTML(true);
      $mail->Subject = $subject;
      $mail->Body    = $message;
      $mail->AltBody = strip_tags($message);

      $mail->send();
      error_log("Email sent successfully to {$toEmail} via SMTP");
      return true;
    } catch (Exception $e) {
      error_log("SMTP email failed to {$toEmail}: {$mail->ErrorInfo}");
      return false;
    }
  }

  /**
   * Send email via PHP's mail() function
   * 
   * @param string $toEmail Recipient email
   * @param string $toName Recipient name
   * @param string $subject Email subject
   * @param string $message Email body (HTML)
   * @param array $config Email configuration
   * @return bool True if sent successfully
   */
  private static function sendEmailViaMail($toEmail, $toName, $subject, $message, $config)
  {
    $headers = [];
    $headers[] = "MIME-Version: 1.0";
    $headers[] = "Content-type: text/html; charset=UTF-8";
    $headers[] = "From: {$config['from']['name']} <{$config['from']['email']}>";
    $headers[] = "Reply-To: {$config['support_email']}";
    $headers[] = "X-Mailer: PHP/" . phpversion();

    $success = mail($toEmail, $subject, $message, implode("\r\n", $headers));

    if (!$success) {
      error_log("Failed to send email to {$toEmail}: mail() returned false");
    } else {
      error_log("Email sent successfully to {$toEmail} via mail()");
    }

    return $success;
  }

  /**
   * Get HTML template for email verification
   * 
   * @param string $name User's name
   * @param string $token Verification token
   * @return string HTML email content
   */
  private static function getEmailVerificationTemplate($name, $token)
  {
    $config = \EmailConfig::getConfig();
    $companyName = $config['company_name'];
    $supportEmail = $config['support_email'];

    // Build verification URL
    $baseUrl = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https://' : 'http://';
    $baseUrl .= $_SERVER['HTTP_HOST'];
    $verificationUrl = $baseUrl . '/inventory/public/verify-email?token=' . urlencode($token);

    return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Verify Your Email</title>
  <style>
    @import url('https://fonts.googleapis.com/css2?family=Open+Sans:wght@400;500;600;700&display=swap');
    
    body {
      font-family: 'Open Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
      line-height: 1.6;
      color: #1e293b;
      max-width: 600px;
      margin: 0 auto;
      padding: 20px;
      background: linear-gradient(135deg, #f5f7fa 0%, #e3f2fd 100%);
    }
    .container {
      background: #ffffff;
      border-radius: 12px;
      padding: 40px;
      box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
    }
    .header {
      text-align: center;
      border-bottom: 3px solid transparent;
      border-image: linear-gradient(90deg, #1976d2, #1565c0) 1;
      padding-bottom: 25px;
      margin-bottom: 35px;
    }
    .header h1 {
      background: linear-gradient(135deg, #0d47a1, #1565c0);
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
      background-clip: text;
      margin: 0;
      font-size: 28px;
      font-weight: 700;
      letter-spacing: -0.5px;
    }
    .greeting {
      font-size: 16px;
      color: #1e293b;
      margin-bottom: 20px;
    }
    .greeting strong {
      color: #1976d2;
      font-weight: 600;
    }
    .message {
      color: #475569;
      font-size: 15px;
      line-height: 1.7;
      margin-bottom: 25px;
    }
    .verify-button-container {
      text-align: center;
      margin: 35px 0;
    }
    .verify-button {
      display: inline-block;
      padding: 16px 40px;
      background: linear-gradient(135deg, #1976d2 0%, #1565c0 100%);
      color: white;
      text-decoration: none;
      border-radius: 8px;
      font-weight: 600;
      font-size: 16px;
      box-shadow: 0 8px 25px rgba(25, 118, 210, 0.3);
      transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    .verify-button:hover {
      transform: translateY(-2px);
      box-shadow: 0 12px 30px rgba(25, 118, 210, 0.4);
    }
    .info {
      background: linear-gradient(135deg, #e3f2fd 0%, #f8f9fa 100%);
      border-left: 4px solid #1976d2;
      padding: 18px 20px;
      margin: 25px 0;
      border-radius: 8px;
      font-size: 14px;
      color: #1e293b;
    }
    .info strong {
      color: #1976d2;
      font-weight: 600;
    }
    .alt-link {
      background: #f8f9fa;
      border: 1px solid #e2e8f0;
      padding: 15px;
      margin: 25px 0;
      border-radius: 8px;
      font-size: 13px;
      word-break: break-all;
    }
    .alt-link p {
      margin: 5px 0;
      color: #64748b;
    }
    .alt-link a {
      color: #1976d2;
      text-decoration: none;
    }
    .security-notice {
      background: rgba(255, 243, 205, 0.3);
      border-left: 4px solid #ffc107;
      padding: 18px 20px;
      margin: 25px 0;
      border-radius: 8px;
      font-size: 14px;
    }
    .security-notice strong {
      color: #f57c00;
      font-weight: 600;
      display: block;
      margin-bottom: 8px;
    }
    .security-notice ul {
      margin: 10px 0;
      padding-left: 20px;
      color: #64748b;
    }
    .security-notice li {
      margin-bottom: 6px;
    }
    .footer {
      text-align: center;
      margin-top: 35px;
      padding-top: 25px;
      border-top: 2px solid #e2e8f0;
      font-size: 13px;
      color: #64748b;
    }
    .footer a {
      color: #1976d2;
      text-decoration: none;
      font-weight: 600;
      transition: color 0.3s ease;
    }
    .footer a:hover {
      color: #0d47a1;
      text-decoration: underline;
    }
    .footer p {
      margin: 8px 0;
    }
    .company-name {
      color: #1976d2;
      font-weight: 600;
    }
    @media only screen and (max-width: 600px) {
      body {
        padding: 10px;
      }
      .container {
        padding: 25px 20px;
      }
      .header h1 {
        font-size: 24px;
      }
      .verify-button {
        padding: 14px 30px;
        font-size: 15px;
      }
    }
  </style>
</head>
<body>
  <div class="container">
    <div class="header">
      <h1>Welcome to {$companyName}!</h1>
    </div>
    
    <p class="greeting">Hello <strong>{$name}</strong>,</p>
    
    <p class="message">Thank you for registering with <span class="company-name">{$companyName}</span>! To complete your registration and start using your account, please verify your email address by clicking the button below:</p>
    
    <div class="verify-button-container">
      <a href="{$verificationUrl}" class="verify-button">Verify Email Address</a>
    </div>
    
    <div class="info">
      <strong>Important:</strong> This verification link will expire in <strong>24 hours</strong> for security reasons.
    </div>
    
    <div class="alt-link">
      <p><strong>Button not working?</strong> Copy and paste this link into your browser:</p>
      <a href="{$verificationUrl}">{$verificationUrl}</a>
    </div>
    
    <div class="security-notice">
      <strong>If you didn't create this account:</strong>
      <ul>
        <li>You can safely ignore this email</li>
        <li>Your email will not be used without verification</li>
        <li>Contact us if you believe someone is misusing your email address</li>
      </ul>
    </div>
    
    <div class="footer">
      <p>Need help? Contact us at <a href="mailto:{$supportEmail}">{$supportEmail}</a></p>
      <p style="margin-top: 15px; color: #94a3b8;">&copy; 2025 <span class="company-name">{$companyName}</span>. All rights reserved.</p>
    </div>
  </div>
</body>
</html>
HTML;
  }

  /**
   * Get HTML template for password reset email
   * 
   * @param string $name User's name
   * @param string $code Verification code
   * @return string HTML email content
   */
  private static function getPasswordResetTemplate($name, $code)
  {
    $config = \EmailConfig::getConfig();
    $companyName = $config['company_name'];
    $supportEmail = $config['support_email'];

    return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Password Reset Code</title>
  <style>
    @import url('https://fonts.googleapis.com/css2?family=Open+Sans:wght@400;500;600;700&display=swap');
    
    body {
      font-family: 'Open Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
      line-height: 1.6;
      color: #1e293b;
      max-width: 600px;
      margin: 0 auto;
      padding: 20px;
      background: linear-gradient(135deg, #f5f7fa 0%, #e3f2fd 100%);
    }
    .container {
      background: #ffffff;
      border-radius: 12px;
      padding: 40px;
      box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
    }
    .header {
      text-align: center;
      border-bottom: 3px solid transparent;
      border-image: linear-gradient(90deg, #1976d2, #1565c0) 1;
      padding-bottom: 25px;
      margin-bottom: 35px;
    }
    .header h1 {
      background: linear-gradient(135deg, #0d47a1, #1565c0);
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
      background-clip: text;
      margin: 0;
      font-size: 28px;
      font-weight: 700;
      letter-spacing: -0.5px;
    }
    .greeting {
      font-size: 16px;
      color: #1e293b;
      margin-bottom: 20px;
    }
    .greeting strong {
      color: #1976d2;
      font-weight: 600;
    }
    .message {
      color: #475569;
      font-size: 15px;
      line-height: 1.7;
      margin-bottom: 25px;
    }
    .code-box {
      background: linear-gradient(135deg, #1976d2 0%, #1565c0 100%);
      color: white;
      text-align: center;
      padding: 35px;
      border-radius: 12px;
      margin: 30px 0;
      box-shadow: 0 8px 25px rgba(25, 118, 210, 0.3);
    }
    .code-label {
      font-size: 14px;
      font-weight: 500;
      margin-bottom: 15px;
      opacity: 0.95;
      letter-spacing: 0.5px;
      text-transform: uppercase;
    }
    .code {
      font-size: 42px;
      font-weight: 700;
      letter-spacing: 12px;
      margin: 15px 0;
      text-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
      font-family: 'Courier New', monospace;
    }
    .info {
      background: linear-gradient(135deg, #e3f2fd 0%, #f8f9fa 100%);
      border-left: 4px solid #1976d2;
      padding: 18px 20px;
      margin: 25px 0;
      border-radius: 8px;
      font-size: 14px;
      color: #1e293b;
    }
    .info strong {
      color: #1976d2;
      font-weight: 600;
    }
    .security-notice {
      background: rgba(255, 243, 205, 0.3);
      border-left: 4px solid #ffc107;
      padding: 18px 20px;
      margin: 25px 0;
      border-radius: 8px;
      font-size: 14px;
    }
    .security-notice strong {
      color: #f57c00;
      font-weight: 600;
      display: block;
      margin-bottom: 8px;
    }
    .security-notice ul {
      margin: 10px 0;
      padding-left: 20px;
      color: #64748b;
    }
    .security-notice li {
      margin-bottom: 6px;
    }
    .disclaimer {
      color: #64748b;
      font-size: 14px;
      line-height: 1.6;
      margin-top: 20px;
      padding: 15px;
      background: #f8f9fa;
      border-radius: 8px;
    }
    .footer {
      text-align: center;
      margin-top: 35px;
      padding-top: 25px;
      border-top: 2px solid #e2e8f0;
      font-size: 13px;
      color: #64748b;
    }
    .footer a {
      color: #1976d2;
      text-decoration: none;
      font-weight: 600;
      transition: color 0.3s ease;
    }
    .footer a:hover {
      color: #0d47a1;
      text-decoration: underline;
    }
    .footer p {
      margin: 8px 0;
    }
    .company-name {
      color: #1976d2;
      font-weight: 600;
    }
    @media only screen and (max-width: 600px) {
      body {
        padding: 10px;
      }
      .container {
        padding: 25px 20px;
      }
      .header h1 {
        font-size: 24px;
      }
      .code {
        font-size: 32px;
        letter-spacing: 8px;
      }
      .code-box {
        padding: 25px;
      }
    }
  </style>
</head>
<body>
  <div class="container">
    <div class="header">
      <h1>Password Reset Request</h1>
    </div>
    
    <p class="greeting">Hello <strong>{$name}</strong>,</p>
    
    <p class="message">You recently requested to reset your password for your <span class="company-name">{$companyName}</span> account. Use the verification code below to complete the password reset process:</p>
    
    <div class="code-box">
      <div class="code-label">Your Verification Code</div>
      <div class="code">{$code}</div>
    </div>
    
    <div class="info">
      <strong>Important:</strong> This code will expire in <strong>15 minutes</strong> for security reasons.
    </div>
    
    <div class="security-notice">
      <strong>If you didn't request a password reset:</strong>
      <ul>
        <li>You can safely ignore this email</li>
        <li>Your password will remain unchanged</li>
        <li>Consider changing your password if you believe your account may be compromised</li>
      </ul>
    </div>
    
    <div class="disclaimer">
      <strong>Security Reminder:</strong> Never share this code with anyone. <span class="company-name">{$companyName}</span> will never ask you for this verification code via email, phone, or any other method.
    </div>
    
    <div class="footer">
      <p>Need help? Contact us at <a href="mailto:{$supportEmail}">{$supportEmail}</a></p>
      <p style="margin-top: 15px; color: #94a3b8;">&copy; 2025 <span class="company-name">{$companyName}</span>. All rights reserved.</p>
    </div>
  </div>
</body>
</html>
HTML;
  }

  /**
   * Generate a random 6-digit verification code
   * 
   * @return string 6-digit code
   */
  public static function generateVerificationCode()
  {
    return str_pad((string)random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
  }

  /**
   * Test email configuration by sending a test email
   * 
   * @param string $toEmail Test recipient
   * @return bool True if test successful
   */
  public static function testEmailConfig($toEmail)
  {
    $config = \EmailConfig::getConfig();
    $subject = 'Email Configuration Test - ' . $config['company_name'];
    $message = '<h1>Email Test</h1><p>If you received this email, your email configuration is working correctly!</p>';

    return self::sendEmail($toEmail, 'Test User', $subject, $message);
  }
}
