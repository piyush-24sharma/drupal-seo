<?php

declare(strict_types=1);

namespace Drupal\bulk_import_tools\ValueObject;

/**
 * Value object representing an imported file.
 */
final readonly class ImportFile {

  public function __construct(
    private string $filename,
    private string $extension,
    private array $headers,
    private array $rows,
  ) {}

  /**
   * Get the name of the imported file.
   */
  public function filename(): string {
    return $this->filename;
  }

  /**
   * Get the file extension used for the imported file.
   */
  public function extension(): string {
    return $this->extension;
  }

  /**
   * Get the header row values from the imported file.
   *
   * @return array<int, string>
   *   The header row values.
   */
  public function headers(): array {
    return $this->headers;
  }

  /**
   * Get the rows of data from the imported file.
   *
   * @return array<int, array<int, string>>
   *   The rows of data.
   */
  public function rows(): array {
    return $this->rows;
  }

  /**
   * Get the number of rows in the imported file.
   */
  public function count(): int {
    return count($this->rows);
  }

  /**
   * Determine whether the imported file contains no rows.
   */
  public function isEmpty(): bool {
    return empty($this->rows);
  }

}
