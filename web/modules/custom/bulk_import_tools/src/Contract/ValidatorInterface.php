<?php

declare(strict_types=1);

namespace Drupal\bulk_import_tools\Contract;

use Drupal\bulk_import_tools\Enum\ImportType;
use Drupal\bulk_import_tools\ValueObject\ImportFile;
use Drupal\bulk_import_tools\ValueObject\ImportResult;

/**
 * Provides an interface for import file validators.
 *
 * Implementations validate uploaded import files and report results,
 * and indicate which ImportType they support.
 */
interface ValidatorInterface {

  /**
   * Returns the supported import type.
   */
  public function type(): ImportType;

  /**
   * Validates the uploaded file.
   */
  public function validate(ImportFile $file): ImportResult;

}
