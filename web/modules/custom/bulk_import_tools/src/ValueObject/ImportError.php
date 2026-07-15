<?php

declare(strict_types=1);

namespace Drupal\bulk_import_tools\ValueObject;

/**
 * Represents an error encountered during import processing.
 */
final readonly class ImportError {

  public function __construct(
    private int $row,
    private string $column,
    private string $message,
  ) {}

  /**
   * Gets the row number where the error occurred.
   */
  public function row(): int {
    return $this->row;
  }

  /**
   * Gets the column name where the error occurred.
   */
  public function column(): string {
    return $this->column;
  }

  /**
   * Gets the error message.
   */
  public function message(): string {
    return $this->message;
  }

}
