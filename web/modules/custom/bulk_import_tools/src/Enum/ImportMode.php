<?php

declare(strict_types=1);

namespace Drupal\bulk_import_tools\Enum;

/**
 *
 */
enum ImportMode: string {

  case CREATE = 'create';

  case UPDATE = 'update';

  case UPSERT = 'upsert';

  /**
   *
   */
  public function label(): string {

    return match ($this) {

      self::CREATE => 'Create Only',

      self::UPDATE => 'Update Existing',

      self::UPSERT => 'Create or Update',

    };

  }

}
