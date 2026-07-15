<?php

declare(strict_types=1);

namespace Drupal\bulk_import_tools\ValueObject;

use Drupal\bulk_import_tools\Enum\ImportMode;
use Drupal\bulk_import_tools\Enum\ImportType;

/**
 * Represents an import request.
 */
final readonly class ImportRequest {

  /**
   * Constructor.
   */
  public function __construct(
    private string $filepath,
    private string $filename,
    private ImportType $type,
    private ImportMode $mode,
    private bool $validateOnly,
  ) {}

  /**
   * Returns uploaded file path.
   */
  public function filepath(): string {
    return $this->filepath;
  }

  /**
   * Returns uploaded filename.
   */
  public function filename(): string {
    return $this->filename;
  }

  /**
   * Returns import type.
   */
  public function type(): ImportType {
    return $this->type;
  }

  /**
   * Returns import mode.
   */
  public function mode(): ImportMode {
    return $this->mode;
  }

  /**
   * Returns TRUE if validation only.
   */
  public function validateOnly(): bool {
    return $this->validateOnly;
  }

}
