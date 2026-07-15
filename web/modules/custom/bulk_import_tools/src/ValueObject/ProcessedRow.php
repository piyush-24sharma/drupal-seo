<?php

declare(strict_types=1);

namespace Drupal\bulk_import_tools\ValueObject;

use Drupal\bulk_import_tools\Enum\SaveResult;

/**
 * Represents a successfully processed import row.
 */
final readonly class ProcessedRow {

  /**
   * Creates a processed row.
   *
   * @param int $row
   *   Original spreadsheet row number.
   * @param string $source
   *   Redirect source.
   * @param string $destination
   *   Redirect destination.
   * @param int $status
   *   HTTP status code.
   * @param \Drupal\bulk_import_tools\Enum\SaveResult $result
   *   Import result.
   */
  public function __construct(
    private int $row,
    private string $source,
    private string $destination,
    private int $status,
    private SaveResult $result,
  ) {}

  /**
   * Gets the row number.
   */
  public function row(): int {
    return $this->row;
  }

  /**
   * Gets the source.
   */
  public function source(): string {
    return $this->source;
  }

  /**
   * Gets the destination.
   */
  public function destination(): string {
    return $this->destination;
  }

  /**
   * Gets the status code.
   */
  public function status(): int {
    return $this->status;
  }

  /**
   * Gets the save result.
   */
  public function result(): SaveResult {
    return $this->result;
  }

}
