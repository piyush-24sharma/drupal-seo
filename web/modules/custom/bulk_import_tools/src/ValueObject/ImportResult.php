<?php

declare(strict_types=1);

namespace Drupal\bulk_import_tools\ValueObject;

/**
 *
 */
final class ImportResult {

  private int $processed = 0;

  private int $imported = 0;

  private int $updated = 0;

  private int $skipped = 0;

  private int $failed = 0;

  /**
   * @var \Drupal\bulk_import_tools\ValueObject\ImportError[]
   */
  private array $errors = [];

  /**
   * @var string[]
   */
  private array $warnings = [];

  /**
   *
   */
  public function incrementProcessed(): void {
    ++$this->processed;
  }

  /**
   *
   */
  public function incrementImported(): void {
    ++$this->imported;
  }

  /**
   *
   */
  public function incrementUpdated(): void {
    ++$this->updated;
  }

  /**
   *
   */
  public function incrementSkipped(): void {
    ++$this->skipped;
  }

  /**
   *
   */
  public function incrementFailed(): void {
    ++$this->failed;
  }

  /**
   *
   */
  public function addError(ImportError $error): void {
    $this->errors[] = $error;
  }

  /**
   *
   */
  public function addWarning(string $warning): void {
    $this->warnings[] = $warning;
  }

  /**
   *
   */
  public function processed(): int {
    return $this->processed;
  }

  /**
   *
   */
  public function imported(): int {
    return $this->imported;
  }

  /**
   *
   */
  public function updated(): int {
    return $this->updated;
  }

  /**
   *
   */
  public function skipped(): int {
    return $this->skipped;
  }

  /**
   *
   */
  public function failed(): int {
    return $this->failed;
  }

  /**
   * @return \Drupal\bulk_import_tools\ValueObject\ImportError[]
   */
  public function errors(): array {
    return $this->errors;
  }

  /**
   * @return string[]
   */
  public function warnings(): array {
    return $this->warnings;
  }

  /**
   *
   */
  public function hasErrors(): bool {
    return !empty($this->errors);
  }

}
