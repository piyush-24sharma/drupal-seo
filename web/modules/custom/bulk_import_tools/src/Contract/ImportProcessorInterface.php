<?php

declare(strict_types=1);

namespace Drupal\bulk_import_tools\Contract;

use Drupal\bulk_import_tools\Enum\ImportMode;
use Drupal\bulk_import_tools\Enum\ImportType;
use Drupal\bulk_import_tools\ValueObject\ImportFile;
use Drupal\bulk_import_tools\ValueObject\ImportResult;

/**
 * Defines the contract for import processors.
 */
interface ImportProcessorInterface {

  /**
   * Supported import type.
   */
  public function type(): ImportType;

  /**
   * Validate uploaded file.
   */
  public function validate(
    ImportFile $file,
  ): ImportResult;

  /**
   * Import rows.
   */
  public function import(
    ImportFile $file,
    ImportMode $mode,
  ): ImportResult;

}
