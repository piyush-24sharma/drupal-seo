<?php

declare(strict_types=1);

namespace Drupal\bulk_import_tools\Enum;

/**
 *
 */
enum SaveResult: string {
  case CREATED = 'created';
  case UPDATED = 'updated';
  case SKIPPED = 'skipped';
  case FAILED = 'failed';
}
