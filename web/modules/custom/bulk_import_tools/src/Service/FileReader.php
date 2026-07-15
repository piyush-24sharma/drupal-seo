<?php

declare(strict_types=1);

namespace Drupal\bulk_import_tools\Service;

use Drupal\bulk_import_tools\Exception\ImportException;
use Drupal\bulk_import_tools\ValueObject\ImportFile;
use Drupal\Core\File\FileSystemInterface;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Reads import files and converts them into ImportFile objects.
 */
final class FileReader {

  /**
   * Header aliases.
   */
  private const HEADER_ALIASES = [

    // -----------------------------------------------------------------
    // Redirect
    // -----------------------------------------------------------------
    'source' => 'source',
    'old_url' => 'source',
    'from' => 'source',
    'old_path' => 'source',

    'destination' => 'destination',
    'new_url' => 'destination',
    'to' => 'destination',
    'new_path' => 'destination',

    'status' => 'status',
    'http_status' => 'status',
    'redirect_status' => 'status',
    'redirect_type' => 'status',

    // -----------------------------------------------------------------
    // Hreflang
    // -----------------------------------------------------------------
    'page_url' => 'page_url',
    'source_url' => 'page_url',
    'url' => 'page_url',
    'page' => 'page_url',
    'address' => 'page_url',

    'hreflang' => 'hreflang',
    'tag' => 'hreflang',
    'language' => 'hreflang',
    'language_code' => 'hreflang',
    'langcode' => 'hreflang',
    'locale' => 'hreflang',

    'target_url' => 'target_url',
    'destination_url' => 'target_url',
    'href' => 'target_url',
    'target' => 'target_url',
    'canonical' => 'target_url',

  ];

  public function __construct(
    private readonly FileSystemInterface $fileSystem,
  ) {}

  /**
   * Read uploaded file.
   */
  public function read(string $filepath): ImportFile {

    // Convert Drupal stream wrapper to real filesystem path.
    $filepath = $this->fileSystem->realpath($filepath);

    if ($filepath === FALSE) {
      throw new ImportException('Unable to resolve uploaded file path.');
    }

    if (!is_file($filepath)) {
      throw new ImportException('Uploaded file not found.');
    }

    if (!is_readable($filepath)) {
      throw new ImportException('Uploaded file is not readable.');
    }

    if (filesize($filepath) === 0) {
      throw new ImportException('Uploaded file is empty.');
    }

    $extension = strtolower(pathinfo($filepath, PATHINFO_EXTENSION));

    return match ($extension) {

      'csv' => $this->readCsv($filepath),

      'xls', 'xlsx' => $this->readSpreadsheet($filepath),

      default => throw new ImportException(
        sprintf('Unsupported file type "%s".', $extension)
      ),
    };
  }

  /**
   * Read CSV file.
   */
  private function readCsv(string $filepath): ImportFile {

    $rows = [];

    $handle = fopen($filepath, 'rb');

    if ($handle === FALSE) {
      throw new ImportException('Unable to read CSV file.');
    }

    while (($data = fgetcsv($handle)) !== FALSE) {

      if ($this->isEmptyRow($data)) {
        continue;
      }

      $rows[] = $data;
    }

    fclose($handle);

    return $this->buildImportFile(
      basename($filepath),
      'csv',
      $rows,
    );
  }

  /**
   * Read XLS/XLSX.
   */
  private function readSpreadsheet(string $filepath): ImportFile {

    try {

      $reader = IOFactory::createReaderForFile($filepath);
      $spreadsheet = $reader->load($filepath);
    }
    catch (\Throwable $e) {
      throw new ImportException(
        'Unable to identify a valid Excel file. ' . $e->getMessage()
          );
    }

    $rows = $spreadsheet
      ->getActiveSheet()
      ->toArray();

    $rows = array_values(array_filter(
      $rows,
      fn(array $row) => !$this->isEmptyRow($row)
    ));

    return $this->buildImportFile(
      basename($filepath),
      strtolower(pathinfo($filepath, PATHINFO_EXTENSION)),
      $rows,
    );
  }

  /**
   * Build ImportFile object.
   */
  private function buildImportFile(
    string $filename,
    string $extension,
    array $rows,
  ): ImportFile {

    if (empty($rows)) {
      throw new ImportException('The uploaded file is empty.');
    }

    $headers = array_shift($rows);

    $headers = $this->normalizeHeaders($headers);

    $this->validateHeaders($headers);

    $normalized = [];

    foreach ($rows as $row) {

      $row = array_pad($row, count($headers), NULL);

      $normalized[] = array_combine($headers, $row);
    }

    return new ImportFile(
      filename: $filename,
      extension: $extension,
      headers: $headers,
      rows: $normalized,
    );
  }

  /**
   * Normalize headers.
   */
  private function normalizeHeaders(array $headers): array {

    $normalized = [];

    foreach ($headers as $header) {

      $header = trim((string) $header);

      // Remove UTF-8 BOM.
      $header = preg_replace('/^\xEF\xBB\xBF/', '', $header);

      $header = strtolower($header);

      $header = preg_replace('/[^a-z0-9]+/', '_', $header);

      $header = trim($header, '_');

      if (isset(self::HEADER_ALIASES[$header])) {
        $header = self::HEADER_ALIASES[$header];
      }

      $normalized[] = $header;
    }

    return $normalized;
  }

  /**
   * Validate headers.
   */
  private function validateHeaders(array $headers): void {

    if (empty($headers)) {
      throw new ImportException('No headers found.');
    }

    $duplicates = array_diff_assoc(
      $headers,
      array_unique($headers)
    );

    if (!empty($duplicates)) {

      throw new ImportException(
        sprintf(
          'Duplicate column(s) detected: %s',
          implode(', ', array_unique($duplicates))
        )
      );
    }
  }

  /**
   * Check if row is empty.
   */
  private function isEmptyRow(array $row): bool {

    foreach ($row as $value) {

      if (trim((string) $value) !== '') {
        return FALSE;
      }
    }

    return TRUE;
  }

}
