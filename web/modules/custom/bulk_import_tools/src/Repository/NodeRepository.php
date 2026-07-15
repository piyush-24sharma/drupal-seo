<?php

declare(strict_types=1);

namespace Drupal\bulk_import_tools\Repository;

use Drupal\bulk_import_tools\Enum\SaveResult;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Entity\EntityStorageInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Language\LanguageManagerInterface;
use Drupal\node\NodeInterface;
use Drupal\path_alias\AliasManagerInterface;

/**
 * Repository for node-related data access and operations.
 */
final readonly class NodeRepository {

  /**
   * Module settings.
   */
  private const SETTINGS = 'bulk_import_tools.settings';

  /**
   * Metatag field machine name.
   */
  private string $metatagField;

  public function __construct(
    private EntityTypeManagerInterface $entityTypeManager,
    private AliasManagerInterface $aliasManager,
    private LanguageManagerInterface $languageManager,
    ConfigFactoryInterface $configFactory,
  ) {

    $this->metatagField = (string) (
      $configFactory
        ->get(self::SETTINGS)
        ->get('hreflang.metatag_field')
      ?? 'field_meta_tags'
    );
  }

  /**
   * Returns node storage.
   */
  private function storage(): EntityStorageInterface {

    return $this->entityTypeManager
      ->getStorage('node');
  }

  /**
   * Checks whether a page exists.
   */
  public function exists(
    string $pageUrl,
  ): bool {

    return $this->loadByUrl($pageUrl)
      instanceof NodeInterface;
  }

  /**
   * Loads the correct node translation from page URL.
   */
  public function loadByUrl(
    string $pageUrl,
  ): ?NodeInterface {

    $nid = $this->resolveNodeId($pageUrl);

    if ($nid === NULL) {
      return NULL;
    }

    $node = $this->storage()->load($nid);

    if (!$node instanceof NodeInterface) {
      return NULL;
    }

    $path = $this->normalizePageUrl($pageUrl);

    $resolved = $this->resolveLanguagePath($path);

    if (
      $resolved['langcode'] !== NULL
      && $node->hasTranslation($resolved['langcode'])
    ) {

      return $node->getTranslation(
        $resolved['langcode']
      );
    }

    return $node;
  }

  /**
   * Resolves a page URL to a node id.
   */

  /**
   * Resolves page URL to node id.
   */
  private function resolveNodeId(
    string $pageUrl,
  ): ?int {

    $path = $this->normalizePageUrl($pageUrl);

    /*
     * Support direct node paths.
     */
    if (
      preg_match(
        '#^/node/(\d+)$#',
        $path,
        $matches,
      )
    ) {

      return (int) $matches[1];
    }

    $resolved = $this->resolveLanguagePath($path);

    $internalPath = $this->aliasManager
      ->getPathByAlias($resolved['path']);

    if (
      !preg_match(
        '#^/node/(\d+)$#',
        $internalPath,
        $matches,
      )
    ) {

      return NULL;
    }

    return (int) $matches[1];
  }

  /**
   * Saves all hreflang values for a page.
   */
  public function saveHreflangs(
    string $pageUrl,
    array $hreflangs,
  ): SaveResult {

    $node = $this->loadByUrl($pageUrl);

    if (!$node) {

      throw new \RuntimeException(
        sprintf(
          'Unable to locate node for "%s".',
          $pageUrl,
        ),
      );
    }

    $meta = $this->readMetaTags($node);

    $originalMeta = $meta;

    $this->removeExistingHreflangs($meta);

    foreach ($hreflangs as $langcode => $url) {

      $langcode = $this->normalizeHreflangCode($langcode);

      $key = $langcode === 'x-default'
        ? 'hreflang_xdefault'
        : sprintf(
          'hreflang_per_language:hreflang_%s',
          $langcode,
        );

      $meta[$key] = trim($url);
    }

    if ($meta == $originalMeta) {
      return SaveResult::Skipped;
    }

    $this->writeMetaTags(
      $node,
      $meta,
    );

    return SaveResult::Updated;
  }

  /**
   * Reads the metatag field.
   */
  private function readMetaTags(
    NodeInterface $node,
  ): array {

    if (!$node->hasField($this->metatagField)) {

      throw new \RuntimeException(
        sprintf(
          'Field "%s" not found on node %d.',
          $this->metatagField,
          $node->id(),
        ),
      );
    }

    $value = $node
      ->get($this->metatagField)
      ->value;

    if ($value === NULL || $value === '') {
      return [];
    }

    $decoded = json_decode(
      $value,
      TRUE,
    );

    return is_array($decoded)
      ? $decoded
      : [];
  }

  /**
   * Saves metatag values.
   */
  private function writeMetaTags(
    NodeInterface $node,
    array $meta,
  ): void {

    $node->set(
      $this->metatagField,
      json_encode(
        $meta,
        JSON_UNESCAPED_SLASHES
          | JSON_UNESCAPED_UNICODE,
      ),
    );

    $node->save();
  }

  /**
   * Removes all existing hreflang metatags.
   */
  private function removeExistingHreflangs(
    array &$meta,
  ): void {

    foreach (array_keys($meta) as $key) {

      if (
        str_starts_with($key, 'hreflang_per_language:')
        || $key === 'hreflang_xdefault'
      ) {

        unset($meta[$key]);
      }
    }
  }

  /**
   * Normalizes a page URL into a Drupal path.
   */
  private function normalizePageUrl(
    string $url,
  ): string {

    $url = trim($url);

    if ($url === '') {
      return '/';
    }

    /*
     * Convert absolute URL to path.
     */
    if (filter_var($url, FILTER_VALIDATE_URL)) {

      $url = parse_url(
        $url,
        PHP_URL_PATH,
      ) ?: '/';
    }

    /*
     * Remove query string.
     */
    $url = strtok($url, '?') ?: $url;

    /*
     * Remove fragment.
     */
    $url = strtok($url, '#') ?: $url;

    if (!str_starts_with($url, '/')) {
      $url = '/' . $url;
    }

    return rtrim($url, '/') ?: '/';
  }

  /**
   * Normalizes hreflang code.
   *
   * Examples:
   *   en      => en
   *   EN      => en
   *   en-gb   => en-GB
   *   EN-gb   => en-GB
   *   x-default => x-default.
   */
  private function normalizeHreflangCode(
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

    return sprintf(
      '%s-%s',
      strtolower($parts[0]),
      strtoupper($parts[1]),
    );
  }

  /**
   * Resolves language prefix from a Drupal URL.
   *
   * @return array{
   *   langcode:?string,
   *   path:string,
   *   }
   */
  private function resolveLanguagePath(
    string $path,
  ): array {

    $path = rtrim($path, '/') ?: '/';

    foreach ($this->languageManager->getLanguages() as $language) {

      $prefix = '/' . $language->getId();

      if (
        strcasecmp($path, $prefix) === 0
        || str_starts_with(
          strtolower($path),
          strtolower($prefix . '/'),
        )
      ) {

        $cleanPath = substr(
          $path,
          strlen($prefix),
        );

        return [
          'langcode' => $language->getId(),
          'path' => $cleanPath !== ''
            ? $cleanPath
            : '/',
        ];
      }
    }

    return [
      'langcode' => NULL,
      'path' => $path,
    ];
  }

}
