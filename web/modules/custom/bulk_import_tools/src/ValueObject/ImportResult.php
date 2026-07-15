<?php

declare(strict_types=1);

namespace Drupal\bulk_import_tools\ValueObject;

/**
 * Represents the result of a bulk import operation.
 */
final class ImportResult {

  /**
   * Number of processed rows.
   *
   * @var int
   */
  private int $processed = 0;

  /**
   * Number of newly imported rows.
   *
   * @var int
   */
  private int $imported = 0;

  /**
   * Number of updated rows.
   *
   * @var int
   */
  private int $updated = 0;

  /**
   * Number of skipped rows.
   *
   * @var int
   */
  private int $skipped = 0;

  /**
   * Number of failed rows.
   *
   * @var int
   */
  private int $failed = 0;

  /**
   * Import errors.
   *
   * @var \Drupal\bulk_import_tools\ValueObject\ImportError[]
   */
  private array $errors = [];

  /**
   * Warning messages.
   *
   * @var string[]
   */
  private array $warnings = [];

  /**
   * Successfully processed rows.
   *
   * @var \Drupal\bulk_import_tools\ValueObject\ProcessedRow[]
   */
  private array $processedRows = [];

  /**
   * Increments the processed count.
   */
  public function incrementProcessed(): void {
    ++$this->processed;
  }

  /**
   * Increments the imported count.
   */
  public function incrementImported(): void {
    ++$this->imported;
  }

  /**
   * Increments the updated count.
   */
  public function incrementUpdated(): void {
    ++$this->updated;
  }

  /**
   * Increments the skipped count.
   */
  public function incrementSkipped(): void {
    ++$this->skipped;
  }

  /**
   * Increments the failed count.
   */
  public function incrementFailed(): void {
    ++$this->failed;
  }

  /**
   * Adds an import error.
   */
  public function addError(ImportError $error): void {
    $this->errors[] = $error;
  }

  /**
   * Adds a warning message.
   */
  public function addWarning(string $warning): void {
    $this->warnings[] = $warning;
  }

  /**
   * Gets the processed row count.
   */
  public function processed(): int {
    return $this->processed;
  }

  /**
   * Gets the imported row count.
   */
  public function imported(): int {
    return $this->imported;
  }

  /**
   * Gets the updated row count.
   */
  public function updated(): int {
    return $this->updated;
  }

  /**
   * Gets the skipped row count.
   */
  public function skipped(): int {
    return $this->skipped;
  }

  /**
   * Gets the failed row count.
   */
  public function failed(): int {
    return $this->failed;
  }

  /**
   * Gets import errors.
   *
   * @return \Drupal\bulk_import_tools\ValueObject\ImportError[]
   *   Import errors recorded during import.
   */
  public function errors(): array {
    return $this->errors;
  }

  /**
   * Gets warning messages.
   *
   * @return string[]
   *   Warning messages recorded during import.
   */
  public function warnings(): array {
    return $this->warnings;
  }

  /**
   * Determines whether any errors were recorded.
   */
  public function hasErrors(): bool {
    return !empty($this->errors);
  }

  /**
   * Adds a processed row.
   *
   * @param \Drupal\bulk_import_tools\ValueObject\ProcessedRow $row
   *   The processed row.
   */
  public function addProcessedRow(
    ProcessedRow $row,
  ): void {
    $this->processedRows[] = $row;
  }

  /**
   * Gets all processed rows.
   *
   * @return \Drupal\bulk_import_tools\ValueObject\ProcessedRow[]
   *   Successfully processed rows.
   */
  public function processedRows(): array {
    return $this->processedRows;
  }

}
