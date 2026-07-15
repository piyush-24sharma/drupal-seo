<?php

declare(strict_types=1);

namespace Drupal\bulk_import_tools\Enum;

/**
 *
 */
enum ImportType: string {

  case REDIRECT = 'redirect';

  case HREFLANG = 'hreflang';

  /**
   *
   */
  public function label(): string {
    return match ($this) {
      self::REDIRECT => 'Redirect Import',
      self::HREFLANG => 'hreflang Import',
    };
  }

}
