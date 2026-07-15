<?php

declare(strict_types=1);

namespace Drupal\bulk_import_tools\Schema;

/**
 *
 */
final class RedirectSchema implements ImportSchemaInterface {

  /**
   *
   */
  public function label(): string {

    return 'Redirect Import';

  }

  /**
   *
   */
  public function requiredColumns(): array {

    return [
      'source',
      'destination',
      'status',
    ];

  }

  /**
   *
   */
  public function optionalColumns(): array {

    return [];

  }

}
