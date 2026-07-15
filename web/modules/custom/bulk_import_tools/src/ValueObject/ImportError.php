<?php

declare(strict_types=1);

namespace Drupal\bulk_import_tools\ValueObject;

/**
 *
 */
final readonly class ImportError {

  public function __construct(
    private int $row,
    private string $column,
    private string $message,
  ) {}

  /**
   *
   */
  public function row(): int {
    return $this->row;
  }

  /**
   *
   */
  public function column(): string {
    return $this->column;
  }

  /**
   *
   */
  public function message(): string {
    return $this->message;
  }

}
