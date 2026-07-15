<?php

declare(strict_types=1);

namespace Drupal\bulk_import_tools\Enum;

/**
 * Supported import types for the bulk import tools module.
 */
enum ImportType: string {

  case Redirect = 'redirect';

  case Hreflang = 'hreflang';

  /**
   * Get a human-readable label for the import type.
   */
  public function label(): string {
    return match ($this) {
      self::Redirect => 'Redirect Import',
      self::Hreflang => 'HREFLANG Import',
    };
  }

}
