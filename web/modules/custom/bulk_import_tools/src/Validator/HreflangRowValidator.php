<?php

declare(strict_types=1);

namespace Drupal\bulk_import_tools\Validator;

use Drupal\bulk_import_tools\Repository\NodeRepository;
use Drupal\bulk_import_tools\ValueObject\ImportError;
use Drupal\Core\Language\LanguageManagerInterface;
use Symfony\Component\HttpFoundation\RequestStack;

final readonly class HreflangRowValidator
{

  public function __construct(
    private LanguageManagerInterface $languageManager,
    private NodeRepository $nodeRepository,
  ) {}

  /**
   * Validate one CSV row.
   *
   * @param array $row
   * @param int $line
   * @param array<string,bool> $knownPairs
   *
   * @return \Drupal\bulk_import_tools\ValueObject\ImportError[]
   */
  public function validate(
    array $row,
    int $line,
    array &$knownPairs = [],
  ): array {

    $errors = [];

    $pageUrl = trim((string) ($row['page_url'] ?? ''));

    $langcode = $this->normalizeLanguageCode(
      (string) ($row['hreflang'] ?? '')
    );

    $targetUrl = trim(
      (string) ($row['target_url'] ?? '')
    );

    /*
     * Page URL.
     */
    if ($pageUrl === '') {

      $errors[] = new ImportError(
        $line,
        'page_url',
        'Page URL is required.',
      );

      return $errors;
    }
    \Drupal::logger('bulk_import_tools')->notice(
      'VALIDATOR DEBUG: exists(@url) = @exists',
      [
        '@url' => $pageUrl,
        '@exists' => $this->nodeRepository->exists($pageUrl) ? 'TRUE' : 'FALSE',
      ]
    );
    if (!$this->nodeRepository->exists($pageUrl)) {

      $errors[] = new ImportError(
        $line,
        'page_url',
        sprintf(
          'No node found for "%s".',
          $pageUrl,
        ),
      );
    }

    /*
     * Hreflang.
     */
    if ($langcode === '') {

      $errors[] = new ImportError(
        $line,
        'hreflang',
        'Hreflang is required.',
      );
    } elseif (
      $langcode !== 'x-default'
      && !preg_match(
        '/^[a-z]{2,3}(?:-[A-Za-z]{2})?$/',
        $langcode,
      )
    ) {

      $errors[] = new ImportError(
        $line,
        'hreflang',
        sprintf(
          'Invalid hreflang "%s".',
          $langcode,
        ),
      );
    }
    // elseif (
    //   $langcode !== 'x-default'
    //   && !$this->languageManager->getLanguage(strtolower($langcode))
    // ) {

    //   $errors[] = new ImportError(
    //     $line,
    //     'hreflang',
    //     sprintf(
    //       'Language "%s" is not configured.',
    //       $langcode,
    //     ),
    //   );
    // }

    /*
     * Target URL.
     */
    if ($targetUrl === '') {

      $errors[] = new ImportError(
        $line,
        'target_url',
        'Target URL is required.',
      );
    } elseif (!filter_var($targetUrl, FILTER_VALIDATE_URL)) {

      $errors[] = new ImportError(
        $line,
        'target_url',
        'Target URL must be a valid absolute URL.',
      );
    }

    /*
     * Duplicate page/language pair.
     */
    if (
      $pageUrl !== ''
      && $langcode !== ''
    ) {

      $pair = strtolower(
        $pageUrl . '|' . $langcode
      );

      if (isset($knownPairs[$pair])) {

        $errors[] = new ImportError(
          $line,
          'page_url',
          'Duplicate PAGE_URL + HREFLANG combination.',
        );
      } else {

        $knownPairs[$pair] = TRUE;
      }
    }

    return $errors;
  }

  /**
   * Normalize language code.
   */
  private function normalizeLanguageCode(
    string $langcode,
  ): string {

    $langcode = trim($langcode);

    if ($langcode === '') {
      return '';
    }

    if (strcasecmp($langcode, 'x-default') === 0) {
      return 'x-default';
    }

    $parts = explode('-', $langcode);

    if (count($parts) === 1) {
      return strtolower($parts[0]);
    }

    return strtolower($parts[0]) . '-' . strtolower($parts[1]);
  }

  /**
   * Check whether the URL belongs to the current site.
   */
  private function isCurrentSiteUrl(
    string $url,
  ): bool {

    if (!filter_var($url, FILTER_VALIDATE_URL)) {
      return FALSE;
    }

    $host = strtolower(
      (string) parse_url(
        $url,
        PHP_URL_HOST,
      )
    );

    $currentHost = strtolower(
      $this->requestStack
        ->getCurrentRequest()
        ->getHost()
    );

    return $host === $currentHost;
  }
}
