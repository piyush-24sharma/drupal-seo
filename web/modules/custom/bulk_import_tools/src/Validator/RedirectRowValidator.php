<?php

declare(strict_types=1);

namespace Drupal\bulk_import_tools\Validator;

use Drupal\bulk_import_tools\ValueObject\ImportError;
use Drupal\Core\Path\PathValidatorInterface;
use Drupal\Core\Config\ConfigFactoryInterface;

/**
 * Validates redirect rows from CSV import data.
 */
final readonly class RedirectRowValidator
{

  /**
   * Allowed redirect status codes.
   */
  private const VALID_STATUS_CODES = [
    301,
    302,
  ];

  public function __construct(
    private PathValidatorInterface $pathValidator,
    private ConfigFactoryInterface $configFactory,
  ) {}

  /**
   * Validate a redirect row.
   *
   * @param array $row
   *   CSV row.
   * @param int $line
   *   CSV line number.
   * @param array<string,bool> $knownSources
   *   Previously processed sources for duplicate detection.
   *
   * @return \Drupal\bulk_import_tools\ValueObject\ImportError[]
   *   An array of import errors.
   */
  public function validate(
    array $row,
    int $line,
    array &$knownSources = [],
  ): array {

    $errors = [];

    $rawSource = trim((string) ($row['source'] ?? ''));

    $destination = trim((string) ($row['destination'] ?? ''));

    $status = (int) ($row['status'] ?? 0);

    // Validate source before normalization.
    if (!$this->isValidSource($rawSource)) {

      $errors[] = new ImportError(
        $line,
        'source',
        'Source must be an internal path or a URL matching the configured Redirect Source Base URL.'
      );
    }

    // Normalize only after validation.
    $source = $this->normalizePath($rawSource);

    if ($destination === '') {

      $errors[] = new ImportError(
        $line,
        'destination',
        'Destination path is required.'
      );
    }

    /*
     * Same URL.
     */
    if (
      $source !== '/' &&
      $source === $this->normalizePath($destination)
    ) {

      $errors[] = new ImportError(
        $line,
        'destination',
        'Source and destination cannot be identical.'
      );
    }

    /*
     * Status validation.
     */
    if (!in_array($status, self::VALID_STATUS_CODES, TRUE)) {

      $errors[] = new ImportError(
        $line,
        'status',
        'Status code must be either 301 or 302.'
      );
    }

    /*
     * Duplicate source inside uploaded file.
     */
    if (isset($knownSources[$source])) {

      $errors[] = new ImportError(
        $line,
        'source',
        'Duplicate source URL found in uploaded file.'
      );
    } else {

      $knownSources[$source] = TRUE;
    }

    /*
     * Validate internal destination.
     */
    if (
      $destination !== '' &&
      str_starts_with($destination, '/') &&
      !$this->pathValidator->getUrlIfValid($destination)
    ) {

      $errors[] = new ImportError(
        $line,
        'destination',
        'Destination path does not exist.'
      );
    }

    return $errors;
  }

  /**
   * Normalize a path.
   */
  private function normalizePath(string $path): string
  {
    $path = trim($path);

    if ($path === '') {
      return '';
    }

    if (filter_var($path, FILTER_VALIDATE_URL)) {
      $parts = parse_url($path);

      $path = $parts['path'] ?? '';
    }

    if ($path === '') {
      return '';
    }

    if (!str_starts_with($path, '/')) {
      $path = '/' . $path;
    }

    return rtrim($path, '/') ?: '/';
  }

  /**
   * Returns TRUE if the URL belongs to the configured source site.
   */
  private function isAllowedSourceUrl(string $url): bool
  {
    if (!filter_var($url, FILTER_VALIDATE_URL)) {
      return FALSE;
    }

    $configuredBaseUrl = trim((string) $this->configFactory
      ->get('bulk_import_tools.settings')
      ->get('redirect_source_base_url'));

    if ($configuredBaseUrl === '') {
      return FALSE;
    }
    \Drupal::logger('bulk_import_tools')->notice(
      'Configured=@configured URL=@url ConfigHost=@configHost UrlHost=@urlHost Result=@result',
      [
        '@configured' => $configuredBaseUrl,
        '@url' => $url,
        '@configHost' => (string) parse_url($configuredBaseUrl, PHP_URL_HOST),
        '@urlHost' => (string) parse_url($url, PHP_URL_HOST),
        '@result' => strtolower((string) parse_url($url, PHP_URL_HOST))
          === strtolower((string) parse_url($configuredBaseUrl, PHP_URL_HOST))
          ? 'TRUE'
          : 'FALSE',
      ]
    );
    return strtolower((string) parse_url($url, PHP_URL_HOST))
      === strtolower((string) parse_url($configuredBaseUrl, PHP_URL_HOST));
  }

  /**
   * Determines whether the source value is acceptable.
   */
  private function isValidSource(string $source): bool
  {
    $source = trim($source);

    if ($source === '') {
      return FALSE;
    }

    // Full URL.
    if (filter_var($source, FILTER_VALIDATE_URL)) {
      return $this->isAllowedSourceUrl($source);
    }

    // Reject domain-like values without a scheme.
    if (preg_match('/^(www\.|[A-Za-z0-9-]+\.[A-Za-z]{2,})/i', $source)) {
      return FALSE;
    }

    return TRUE;
  }
}
