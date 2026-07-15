<?php

declare(strict_types=1);

namespace Drupal\bulk_import_tools\Service\Processor;

use Drupal\bulk_import_tools\Contract\ImportProcessorInterface;
use Drupal\bulk_import_tools\Enum\ImportMode;
use Drupal\bulk_import_tools\Enum\ImportType;
use Drupal\bulk_import_tools\Enum\SaveResult;
use Drupal\bulk_import_tools\Repository\RedirectRepository;
use Drupal\bulk_import_tools\Validator\RedirectRowValidator;
use Drupal\bulk_import_tools\ValueObject\ImportError;
use Drupal\bulk_import_tools\ValueObject\ImportFile;
use Drupal\bulk_import_tools\ValueObject\ImportResult;
use Drupal\bulk_import_tools\ValueObject\ProcessedRow;
use Psr\Log\LoggerInterface;

/**
 * Processor class for imported redirection records.
 */
final class RedirectProcessor implements ImportProcessorInterface {

  /**
   * Required columns.
   */
  private const REQUIRED_COLUMNS = [
    'source',
    'destination',
    'status',
  ];

  /**
   * Allowed HTTP status codes.
   */
  private const VALID_STATUS_CODES = [
    301,
    302,
  ];

  public function __construct(
    private readonly RedirectRepository $repository,
    private readonly RedirectRowValidator $validator,
    private readonly LoggerInterface $logger,
  ) {}

  /**
   * {@inheritdoc}
   */
  public function type(): ImportType {
    return ImportType::Redirect;
  }

  /**
   * {@inheritdoc}
   */
  public function validate(
    ImportFile $file,
  ): ImportResult {

    $result = new ImportResult();

    $this->validateHeaders($file, $result);

    if ($result->hasErrors()) {
      return $result;
    }

    $this->validateRows($file, $result);

    return $result;
  }

  /**
   * {@inheritdoc}
   */
  public function import(
    ImportFile $file,
    ImportMode $mode,
  ): ImportResult {

    $result = new ImportResult();

    foreach ($file->rows() as $index => $row) {
      $result->incrementProcessed();

      $errors = $this->validator->validate(
        $row,
        $index + 2,
      );

      if (!empty($errors)) {

        foreach ($errors as $error) {
          $result->addError($error);
        }

        $result->incrementFailed();

        continue;
      }

      try {

        $status = $this->repository->save(
          source: (string) $row['source'],
          destination: (string) $row['destination'],
          status: (int) $row['status'],
          mode: $mode,
        );

        switch ($status) {

          case SaveResult::Created:
            $result->incrementImported();
            break;

          case SaveResult::Updated:
            $result->incrementUpdated();
            break;

          case SaveResult::Skipped:
            $result->incrementSkipped();
            break;

          case SaveResult::Failed:
            $result->incrementFailed();
            break;

          default:
            throw new \RuntimeException(
              sprintf('Unexpected SaveResult: %s', $status->value)
            );
        }

        /*
         * Store the processed row for reporting.
         */
        if ($status !== SaveResult::Failed) {
          $result->addProcessedRow(
            new ProcessedRow(
              row: $index + 2,
              source: (string) $row['source'],
              destination: (string) $row['destination'],
              status: (int) $row['status'],
              result: $status,
            ),
          );
        }
      }
      catch (\Throwable $exception) {

        $result->incrementFailed();

        $result->addError(
          new ImportError(
            $index + 2,
            '',
            $exception->getMessage(),
          )
              );
      }
    }

    return $result;
  }

  /**
   * Validate required columns.
   */
  private function validateHeaders(
    ImportFile $file,
    ImportResult $result,
  ): void {

    foreach (self::REQUIRED_COLUMNS as $column) {

      if (!in_array($column, $file->headers(), TRUE)) {

        $result->addError(
          new ImportError(
            1,
            $column,
            sprintf('Missing required column "%s".', $column),
          )
        );
      }
    }
  }

  /**
   * Validate rows.
   */
  private function validateRows(
    ImportFile $file,
    ImportResult $result,
  ): void {

    $knownSources = [];

    foreach ($file->rows() as $index => $row) {

      foreach (
        $this->validator->validate(
          $row,
          $index + 2,
          $knownSources,
        ) as $error
      ) {

        $result->addError($error);
      }
    }
  }

}
