<?php

declare(strict_types=1);

namespace Drupal\bulk_import_tools\Schema;

/**
 * Provides schema information for hreflang import data.
 */
final class HreflangSchema implements ImportSchemaInterface {

  /**
   * {@inheritdoc}
   */
  public function label(): string {

    return 'hreflang Import';

  }

  /**
   * {@inheritdoc}
   */
  public function requiredColumns(): array {

    return [
      'node_id',
      'langcode',
      'url',
    ];

  }

  /**
   * {@inheritdoc}
   */
  public function optionalColumns(): array {

    return [];

  }

}
