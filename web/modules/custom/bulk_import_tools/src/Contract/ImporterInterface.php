<?php

declare(strict_types=1);

namespace Drupal\bulk_import_tools\Contract;

use Drupal\bulk_import_tools\Enum\ImportMode;
use Drupal\bulk_import_tools\Enum\ImportType;
use Drupal\bulk_import_tools\ValueObject\ImportFile;
use Drupal\bulk_import_tools\ValueObject\ImportResult;

interface ImportProcessorInterface
{

  public function type(): ImportType;

  public function validate(
    ImportFile $file,
  ): ImportResult;

  public function import(
    ImportFile $file,
    ImportMode $mode,
  ): ImportResult;
}
