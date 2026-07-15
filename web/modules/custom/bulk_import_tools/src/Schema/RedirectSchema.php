<?php

declare(strict_types=1);

namespace Drupal\bulk_import_tools\Schema;

/**
 * Provides the schema definition for redirect imports.
 */
final class RedirectSchema implements ImportSchemaInterface {

  /**
   * {@inheritdoc}
   */
  public function label(): string {
    return 'Redirect Import';
  }

  /**
   * {@inheritdoc}
   */
  public function requiredColumns(): array {
    return [
      'source',
      'destination',
      'status',
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function optionalColumns(): array {
    return [];
  }

}
