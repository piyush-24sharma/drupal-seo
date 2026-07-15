<?php

declare(strict_types=1);

namespace Drupal\bulk_import_tools\Service\Ai;

use Drupal\bulk_import_tools\Exception\ImportException;
use Drupal\Core\Config\ConfigFactoryInterface;
use GuzzleHttp\ClientInterface;
use Psr\Log\LoggerInterface;

/**
 * Gemini client for generating normalized JSON content from prompts.
 */
final readonly class GeminiClient {

  private const CONFIG_NAME = 'bulk_import_tools.settings';

  public function __construct(
    private ClientInterface $httpClient,
    private ConfigFactoryInterface $configFactory,
    private LoggerInterface $logger,
  ) {}

  /**
   * Sends a normalization prompt to Gemini and returns decoded JSON.
   */
  public function generateJson(string $prompt): array {

    $config = $this->configFactory->get(self::CONFIG_NAME);

    if (!$config->get('ai.enabled')) {
      throw new ImportException('Gemini normalization is not enabled.');
    }

    $apiKey = trim((string) $config->get('ai.api_key'));
    if ($apiKey === '') {
      throw new ImportException('Gemini API key is not configured.');
    }

    $model = trim((string) ($config->get('ai.model') ?? 'gemini-flash-latest'));
    $model = preg_replace('#^models/#', '', $model) ?? $model;

    try {
      $response = $this->httpClient->request(
        'POST',
        sprintf(
          'https://generativelanguage.googleapis.com/v1beta/models/%s:generateContent',
          rawurlencode($model),
        ),
        [
          'query' => [
            'key' => $apiKey,
          ],
          'headers' => [
            'Content-Type' => 'application/json',
          ],
          'json' => [
            'contents' => [
              [
                'parts' => [
                  [
                    'text' => $prompt,
                  ],
                ],
              ],
            ],
            'generationConfig' => [
              'temperature' => 0,
              'responseMimeType' => 'application/json',
            ],
          ],
          'timeout' => 60,
        ],
      );
    }
    catch (\Throwable $exception) {
      $this->logger->error(
        'Gemini normalization request failed: @message',
        [
          '@message' => $exception->getMessage(),
        ],
      );

      throw new ImportException(
        'Gemini normalization request failed: ' . $exception->getMessage(),
      );
    }

    $payload = json_decode(
      (string) $response->getBody(),
      TRUE,
    );

    $text = $payload['candidates'][0]['content']['parts'][0]['text'] ?? '';

    if (!is_string($text) || trim($text) === '') {
      throw new ImportException('Gemini returned an empty normalization response.');
    }

    $decoded = json_decode($this->cleanJsonText($text), TRUE);

    if (!is_array($decoded)) {
      throw new ImportException('Gemini returned invalid JSON.');
    }

    return $decoded;
  }

  /**
   * Removes common Markdown code fences from model output.
   */
  private function cleanJsonText(string $text): string {

    $text = trim($text);

    if (str_starts_with($text, '```')) {
      $text = preg_replace('/^```(?:json)?\s*/', '', $text) ?? $text;
      $text = preg_replace('/\s*```$/', '', $text) ?? $text;
    }

    return trim($text);
  }

}
