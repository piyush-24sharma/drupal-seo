<?php

declare(strict_types=1);

namespace Drupal\bulk_import_tools\ValueObject;

/**
 *
 */
final readonly class ImportFile {

  public function __construct(
    private string $filename,
    private string $extension,
    private array $headers,
    private array $rows,
  ) {}

  /**
   *
   */
  public function filename(): string {
    return $this->filename;
  }

  /**
   *
   */
  public function extension(): string {
    return $this->extension;
  }

  /**
   *
   */
  public function headers(): array {
    return $this->headers;
  }

  /**
   *
   */
  public function rows(): array {
    return $this->rows;
  }

  /**
   *
   */
  public function count(): int {
    return count($this->rows);
  }

  /**
   *
   */
  public function isEmpty(): bool {
    return empty($this->rows);
  }

}
