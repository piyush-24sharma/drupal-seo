<?php

declare(strict_types=1);

namespace Drupal\bulk_import_tools\Schema;

/**
 *
 */
interface ImportSchemaInterface {

  /**
   * Required columns.
   */
  public function requiredColumns(): array;

  /**
   * Optional columns.
   */
  public function optionalColumns(): array;

  /**
   * Human readable import name.
   */
  public function label(): string;

}
