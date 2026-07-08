<?php

declare(strict_types=1);

namespace Drupal\bulk_import_tools\Service\Processor;

use Drupal\bulk_import_tools\Contract\ImportProcessorInterface;
use Drupal\bulk_import_tools\Enum\ImportMode;
use Drupal\bulk_import_tools\Enum\ImportType;
use Drupal\bulk_import_tools\Enum\SaveResult;
use Drupal\bulk_import_tools\Repository\NodeRepository;
use Drupal\bulk_import_tools\Validator\HreflangRowValidator;
use Drupal\bulk_import_tools\ValueObject\ImportError;
use Drupal\bulk_import_tools\ValueObject\ImportFile;
use Drupal\bulk_import_tools\ValueObject\ImportResult;
use Psr\Log\LoggerInterface;

/**
 * Processor responsible for importing hreflang mappings from CSV files.
 */
final class HreflangProcessor implements ImportProcessorInterface
{

  /**
   * Required columns.
   */
  private const REQUIRED_COLUMNS = [
    'page_url',
    'hreflang',
    'target_url',
  ];

  public function __construct(
    private readonly NodeRepository $repository,
    private readonly HreflangRowValidator $validator,
    private readonly LoggerInterface $logger,
  ) {}

  /**
   * {@inheritdoc}
   */
  public function type(): ImportType
  {

    return ImportType::HREFLANG;
  }

  /**
   * {@inheritdoc}
   */
  public function validate(
    ImportFile $file,
  ): ImportResult {

    $result = new ImportResult();

    $this->validateHeaders(
      $file,
      $result,
    );

    if ($result->hasErrors()) {
      return $result;
    }

    $knownPairs = [];
    $this->logger->notice(
      'Headers: <pre>@headers</pre>',
      [
        '@headers' => print_r($file->headers(), TRUE),
      ]
    );

    $this->logger->notice(
      'Rows: <pre>@rows</pre>',
      [
        '@rows' => print_r($file->rows(), TRUE),
      ]
    );
    foreach ($file->rows() as $index => $row) {

      foreach (
        $this->validator->validate(
          $row,
          $index + 2,
          $knownPairs,
        ) as $error
      ) {

        $result->addError($error);
      }
    }

    return $result;
  }

  /**
   * {@inheritdoc}
   */
  public function import(
    ImportFile $file,
    ImportMode $mode,
  ): ImportResult {
    $this->logger->notice('=== IMPORT() ENTERED ===');
    $this->logger->notice(
      'Mode: @mode',
      ['@mode' => $mode->value]
    );

    $result = new ImportResult();

    /*
   * Count processed CSV rows.
   */
    foreach ($file->rows() as $row) {
      $result->incrementProcessed();
    }

    /*
   * Group all rows by page.
   */
    $pages = $this->groupRowsByPage(
      $file->rows(),
    );

    /*
   * CREATE mode is not applicable for hreflang.
   */
    if ($mode === ImportMode::CREATE) {

      foreach ($pages as $pageUrl => $hreflangs) {
        $result->incrementSkipped();
      }

      return $result;
    }

    /*
   * Import page by page.
   */
    foreach ($pages as $pageUrl => $hreflangs) {

      try {

        $status = $this->repository->saveHreflangs(
          pageUrl: $pageUrl,
          hreflangs: $hreflangs,
        );

        switch ($status) {

          case SaveResult::UPDATED:
            $result->incrementUpdated();
            break;

          case SaveResult::SKIPPED:
            $result->incrementSkipped();
            break;

          case SaveResult::FAILED:
            $result->incrementFailed();
            break;
        }
      } catch (\Throwable $exception) {

        $result->incrementFailed();

        $result->addError(
          new ImportError(
            0,
            'page_url',
            sprintf(
              '%s : %s',
              $pageUrl,
              $exception->getMessage(),
            ),
          ),
        );

        $this->logger->error(
          'Hreflang import failed for "@url": @message',
          [
            '@url' => $pageUrl,
            '@message' => $exception->getMessage(),
          ],
        );
      }
    }

    return $result;
  }

  /**
   * Validate required headers.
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
            sprintf(
              'Missing required column "%s".',
              $column,
            ),
          )
        );
      }
    }
  }

  /**
   * Group rows by page URL.
   *
   * @return array<string,array<string,string>>
   */
  private function groupRowsByPage(
    array $rows,
  ): array {

    $pages = [];

    foreach ($rows as $row) {

      $pageUrl = trim(
        (string) $row['page_url']
      );

      $hreflang = trim(
        (string) $row['hreflang']
      );

      $targetUrl = trim(
        (string) $row['target_url']
      );

      $pages[$pageUrl][$hreflang] = $targetUrl;
    }

    return $pages;
  }
}
