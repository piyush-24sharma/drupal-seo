<?php

declare(strict_types=1);

namespace Drupal\bulk_import_tools\Enum;

/**
 * Result of saving an imported entity.
 */
enum SaveResult: string {
  case Created = 'created';
  case Updated = 'updated';
  case Skipped = 'skipped';
  case Failed = 'failed';
}
