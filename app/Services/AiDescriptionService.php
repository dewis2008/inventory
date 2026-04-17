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
          'content' => 'You are a senior e-commerce copywriter. You write structured, HTML-formatted product descriptions that are easy to read, SEO-optimised, and sales-driven. You always respond with a valid JSON object and nothing else.'
        ],
        [
          'role' => 'user',
          'content' => $prompt
        ]
      ],
      'response_format' => ['type' => 'json_object'],
      'max_completion_tokens' => 1000,
      'temperature' => 0.5,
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
    $name     = $p['name'];
    $category = $p['category'] ?? '';
    $brand    = $p['brand']    ?? '';
    $price    = $p['price']    ?? '';
    $weight   = $p['weight']   ?? '';
    $tags     = $p['tags']     ?? '';

    // Build a readable data block — only include lines that have a value
    $data = "Product: {$name}";
    if ($category) $data .= "\nCategory: {$category}";
    if ($brand)    $data .= "\nBrand: {$brand}";
    if ($price)    $data .= "\nPrice: {$price}";
    if ($weight)   $data .= "\nWeight: {$weight} kg";
    if ($tags)     $data .= "\nSEO keywords: {$tags}";

    return <<<PROMPT
Generate an e-commerce product description in English for the product below.

--- PRODUCT DATA ---
{$data}
--------------------

OUTPUT RULES — follow every rule exactly:

1. FULL DESCRIPTION ("description" key)
   Use this exact HTML structure — no other tags allowed:

   <p><strong>[Engaging opening sentence that includes the product name "{$name}" and its top benefit. Max 20 words.]</strong></p>

   <p>[One-sentence plain summary of what the product is and who it is for. Max 25 words.]</p>

   <p><strong>Key benefits</strong></p>
   <ul>
     <li>[Benefit 1 — what the buyer gains. Max 12 words.]</li>
     <li>[Benefit 2. Max 12 words.]</li>
     <li>[Benefit 3. Max 12 words.]</li>
   </ul>

   <p><strong>Product features</strong></p>
   <ul>
     <li>[Feature 1 — specific, factual. Max 12 words.]</li>
     <li>[Feature 2. Max 12 words.]</li>
     <li>[Feature 3. Max 12 words.]</li>
   </ul>

   <p>[One practical usage example sentence. Start with "Perfect for" or "Ideal for". Max 20 words.]</p>

   <p>[Call to action. One confident sentence. No exclamation marks. Max 15 words.]</p>

2. SHORT DESCRIPTION ("short_description" key)
   - Plain text only, no HTML
   - One sentence, maximum 155 characters
   - Must include the product name "{$name}"
   - Focus on the single biggest benefit
   - End with a full stop

3. STYLE RULES (apply to all text)
   - Active voice, present tense
   - Short sentences — max 20 words each
   - Flesch Reading Ease target: 60–70 (conversational, clear)
   - Gunning Fog Index target: below 12 (no complex words)
   - Weave SEO keywords from the list naturally — never force them
   - No filler words: "amazing", "incredible", "revolutionary", "game-changer", "unleash", "cutting-edge"
   - Never invent specs or features not listed in the product data above

Return ONLY a valid JSON object with exactly these two keys:
{
  "description": "<full HTML description as specified above>",
  "short_description": "<plain text, one sentence, max 155 chars>"
}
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
      $body = json_decode($response, true);
      $detail = $body['error']['message'] ?? $response;
      throw new \RuntimeException('AI API error (HTTP ' . $httpCode . '): ' . $detail);
    }

    return json_decode($response, true);
  }
}
