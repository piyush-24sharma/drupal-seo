<?php

declare(strict_types=1);

namespace Drupal\bulk_import_tools\Service\Processor;

use Drupal\bulk_import_tools\ValueObject\ImportError;
use Drupal\bulk_import_tools\ValueObject\ImportResult;
use Psr\Log\LoggerInterface;

/**
 * Base class for all import processors.
 */
abstract class AbstractProcessor {

  public function __construct(
    protected readonly LoggerInterface $logger,
  ) {}

  /**
   * Add an import error.
   */
  protected function addError(
    ImportResult $result,
    int $row,
    string $column,
    string $message,
  ): void {

    $result->incrementFailed();

    $result->addError(
      new ImportError(
        row: $row,
        column: $column,
        message: $message,
      )
    );

  }

  /**
   * Log an exception.
   */
  protected function logException(
    \Throwable $exception,
    int $row,
  ): void {

    $this->logger->error(
      'Row @row: @message',
      [
        '@row' => $row,
        '@message' => $exception->getMessage(),
      ]
    );

  }

}
