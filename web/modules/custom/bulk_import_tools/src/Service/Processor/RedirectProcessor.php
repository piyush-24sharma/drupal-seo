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
use Psr\Log\LoggerInterface;

final class RedirectProcessor implements ImportProcessorInterface
{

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
  public function type(): ImportType
  {
    return ImportType::REDIRECT;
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

        $this->logger->notice(
          'Status class=@class value=@value',
          [
            '@class' => get_debug_type($status),
            '@value' => $status instanceof \BackedEnum ? $status->value : (string) $status,
          ]
        );

        if ($status === SaveResult::CREATED) {
          $result->incrementImported();
        } elseif ($status === SaveResult::UPDATED) {
          $result->incrementUpdated();
        } elseif ($status === SaveResult::SKIPPED) {
          $result->incrementSkipped();
        } elseif ($status === SaveResult::FAILED) {
          $result->incrementFailed();
        } else {
          throw new \RuntimeException(
            sprintf('Unexpected SaveResult: %s', $status->value)
          );
        }

        $this->logger->notice(
          'Counters => P:@p I:@i U:@u S:@s F:@f',
          [
            '@p' => $result->processed(),
            '@i' => $result->imported(),
            '@u' => $result->updated(),
            '@s' => $result->skipped(),
            '@f' => $result->failed(),
          ]
        );
      } catch (\Throwable $exception) {

        $result->incrementFailed();

        $result->addError(
          new ImportError(
            $index + 2,
            '',
            $exception->getMessage(),
          )
        );

        $this->logger->error(
          'Redirect import failed on row @row: @message',
          [
            '@row' => $index + 2,
            '@message' => $exception->getMessage(),
          ]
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
