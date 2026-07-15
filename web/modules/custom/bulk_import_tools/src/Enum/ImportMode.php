<?php

declare(strict_types=1);

namespace Drupal\bulk_import_tools\Enum;

/**
 * Defines import operation modes used by the bulk import tools.
 *
 * - CREATE: create new entities only
 * - UPDATE: update existing entities only
 * - UPSERT: create new or update existing entities.
 */
enum ImportMode: string {

  case Create = 'create';

  case Update = 'update';

  case Upsert = 'upsert';

  /**
   * Gets the human-readable label for the import mode.
   */
  public function label(): string {

    return match ($this) {

      self::Create => 'Create Only',

      self::Update => 'Update Existing',

      self::Upsert => 'Create or Update',

    };

  }

}
