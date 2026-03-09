<?php

namespace App\Services;

class AiDescriptionService
{
  private string $apiKey;
  private string $model = 'gpt-4o-mini';

  public function __construct()
  {
    $this->apiKey = $_ENV['OPENAI_API_KEY'] ?? '';
  }

  public function generateDescriptions(array $productData): array
  {
    $prompt = $this->buildPrompt($productData);

    $payload = [
      'model' => $this->model,
      'messages' => [
        [
          'role' => 'system',
          'content' => 'You are an expert e-commerce copywriter. Generate compelling product descriptions.'
        ],
        [
          'role' => 'user',
          'content' => $prompt
        ]
      ],
      'response_format' => ['type' => 'json_object'],
      'max_tokens' => 500,
      'temperature' => 0.7,
    ];

    $response = $this->makeRequest('https://api.openai.com/v1/chat/completions', $payload);

    $content = json_decode($response['choices'][0]['message']['content'], true);

    return [
      'description'       => $content['description'] ?? '',
      'short_description' => $content['short_description'] ?? '',
    ];
  }

  private function buildPrompt(array $p): string
  {
    $details = "Product name: {$p['name']}";
    if (!empty($p['category']))  $details .= "\nCategory: {$p['category']}";
    if (!empty($p['brand']))     $details .= "\nBrand: {$p['brand']}";
    if (!empty($p['sku']))       $details .= "\nSKU: {$p['sku']}";
    if (!empty($p['price']))     $details .= "\nPrice: {$p['price']}";
    if (!empty($p['weight']))    $details .= "\nWeight: {$p['weight']}kg";
    if (!empty($p['tags']))      $details .= "\nTags: {$p['tags']}";

    return <<<PROMPT
        Generate a product description for the following product.

        {$details}

        Return a JSON object with exactly these two keys:
        - "description": A detailed plain-text description (2-3 paragraphs, no HTML tags)
        - "short_description": A plain-text summary under 160 characters

        Be specific, benefit-focused, and persuasive. Do not invent technical specs.
        PROMPT;
  }

  private function makeRequest(string $url, array $payload): array
  {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
      CURLOPT_RETURNTRANSFER => true,
      CURLOPT_POST           => true,
      CURLOPT_HTTPHEADER     => [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $this->apiKey,
      ],
      CURLOPT_POSTFIELDS     => json_encode($payload),
      CURLOPT_TIMEOUT        => 30,
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

    if ($httpCode !== 200) {
      throw new \RuntimeException('AI API error: HTTP ' . $httpCode);
    }

    return json_decode($response, true);
  }
}
