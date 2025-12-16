<?php

/**
 * Test delete webhook handling with WooCommerce product ID by making actual HTTP request
 */

// User and API IDs for testing
$userId = 32;
$apiId = 5;

// Get API credentials
$woocommerceApiUrl = 'http://192.168.0.64:8080/wp-json/wc/v3';
$consumerKey = 'ck_YOUR_KEY';
$consumerSecret = 'cs_YOUR_SECRET';

// Simulate a WooCommerce delete webhook payload
$deletePayload = [
  'id' => 64  // Only ID is sent on delete
];

echo "=== Testing Delete Webhook ===\n";
echo "WooCommerce Product ID: " . $deletePayload['id'] . "\n\n";

// Generate webhook signature (WooCommerce HMAC-SHA256)
$payload = json_encode($deletePayload);
$signature = base64_encode(hash_hmac('sha256', $payload, $consumerSecret, true));

// Your webhook endpoint
$webhookUrl = 'http://192.168.0.64/inventory/woocommerce-webhook?user_id=32&api_id=5';

echo "Sending DELETE webhook to: $webhookUrl\n";
echo "Payload: $payload\n\n";

// Make the webhook request
$ch = curl_init($webhookUrl);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
  'Content-Type: application/json',
  'X-WC-Webhook-Event: product.deleted',
  'X-WC-Webhook-Resource: product',
  'X-WC-Webhook-Signature: ' . $signature,
  'X-WC-Webhook-Topic: product.deleted',
  'X-WC-Webhook-ID: 59',
  'X-WC-Webhook-Delivery-ID: ' . time()
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "=== Response ===\n";
echo "HTTP Code: $httpCode\n";
echo "Response: $response\n\n";

// Decode response
$responseData = json_decode($response, true);
if ($responseData) {
  echo "Success: " . ($responseData['success'] ? 'Yes' : 'No') . "\n";
  echo "Message: " . ($responseData['message'] ?? 'N/A') . "\n";
  if (!empty($responseData['error'])) {
    echo "Error: " . $responseData['error'] . "\n";
  }
}

echo "\n";
