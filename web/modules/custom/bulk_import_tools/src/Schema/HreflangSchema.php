<?php

declare(strict_types=1);

namespace Drupal\bulk_import_tools\Schema;

/**
 *
 */
final class HreflangSchema implements ImportSchemaInterface {

  /**
   *
   */
  public function label(): string {

    return 'hreflang Import';

  }

  /**
   *
   */
  public function requiredColumns(): array {

    return [
      'node_id',
      'langcode',
      'url',
    ];

  }

  /**
   *
   */
  public function optionalColumns(): array {

    return [];

  }

}
