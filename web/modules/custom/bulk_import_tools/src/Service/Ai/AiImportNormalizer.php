<?php

declare(strict_types=1);

namespace Drupal\bulk_import_tools\Service\Ai;

use Drupal\bulk_import_tools\Enum\ImportType;
use Drupal\bulk_import_tools\Exception\ImportException;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\File\FileExists;
use Drupal\Core\File\FileSystemInterface;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Normalizes AI-import files into Drupal-compatible CSV data.
 */
final readonly class AiImportNormalizer {

  private const CONFIG_NAME = 'bulk_import_tools.settings';

  private const REDIRECT_HEADERS = [
    'SOURCE',
    'DESTINATION',
    'STATUS',
  ];

  private const HREFLANG_HEADERS = [
    'PAGE_URL',
    'HREFLANG',
    'TARGET_URL',
  ];

  public function __construct(
    private FileSystemInterface $fileSystem,
    private ConfigFactoryInterface $configFactory,
    private GeminiClient $geminiClient,
  ) {}

  /**
   * Normalizes an uploaded file and returns a new Drupal stream wrapper URI.
   *
   * @return array{filepath:string,filename:string}
   *   Drupal stream wrapper URI.
   */
  public function normalize(
    string $filepath,
    string $filename,
    ImportType $type,
  ): array {

    $realpath = $this->fileSystem->realpath($filepath);
    if ($realpath === FALSE || !is_file($realpath)) {
      throw new ImportException('Unable to read uploaded file for normalization.');
    }

    $rawRows = $this->readRawRows($realpath);

    if (empty($rawRows)) {
      throw new ImportException('Uploaded file is empty.');
    }

    $normalizedRows = $this->normalizeByRules($rawRows, $type);

    if ($normalizedRows === []) {
      $normalizedRows = $this->normalizeWithGemini($rawRows, $type);
    }

    if ($normalizedRows === []) {
      throw new ImportException('No rows were produced by normalization.');
    }

    return $this->writeNormalizedCsv(
      $filename,
      $type,
      $normalizedRows,
    );
  }

  /**
   * Reads CSV/XLS/XLSX rows without normalizing headers.
   */
  private function readRawRows(string $realpath): array {

    $extension = strtolower(pathinfo($realpath, PATHINFO_EXTENSION));

    return match ($extension) {
      'csv' => $this->readRawCsv($realpath),
      'xls', 'xlsx' => $this->readRawSpreadsheet($realpath),
      default => throw new ImportException(
        sprintf('Unsupported file type "%s".', $extension),
      ),
    };
  }

  /**
   * Reads raw CSV rows.
   */
  private function readRawCsv(string $realpath): array {

    $handle = fopen($realpath, 'rb');
    if ($handle === FALSE) {
      throw new ImportException('Unable to read CSV file.');
    }

    $rows = [];

    while (($row = fgetcsv($handle)) !== FALSE) {
      if (!$this->isEmptyRow($row)) {
        $rows[] = array_map(
          static fn($value) => trim((string) $value),
          $row,
        );
      }
    }

    fclose($handle);

    return $rows;
  }

  /**
   * Reads raw spreadsheet rows.
   */
  private function readRawSpreadsheet(string $realpath): array {

    try {
      $reader = IOFactory::createReaderForFile($realpath);
      $spreadsheet = $reader->load($realpath);
    }
    catch (\Throwable $exception) {
      throw new ImportException(
        'Unable to read spreadsheet for normalization. ' . $exception->getMessage(),
      );
    }

    $rows = $spreadsheet
      ->getActiveSheet()
      ->toArray(NULL, TRUE, TRUE, FALSE);

    $normalized = [];

    foreach ($rows as $row) {
      if (!$this->isEmptyRow($row)) {
        $normalized[] = array_map(
          static fn($value) => trim((string) $value),
          $row,
        );
      }
    }

    return $normalized;
  }

  /**
   * Converts known client formats without using AI.
   */
  private function normalizeByRules(
    array $rawRows,
    ImportType $type,
  ): array {

    return match ($type) {
      ImportType::Hreflang => $this->normalizeKnownHreflang($rawRows),
      ImportType::Redirect => $this->normalizeSimpleRedirect($rawRows),
    };
  }

  /**
   * Converts recognizable hreflang tables.
   */
  private function normalizeKnownHreflang(array $rawRows): array {

    $direct = $this->normalizeSimpleHreflang($rawRows);

    if ($direct !== []) {
      return $direct;
    }

    return $this->normalizeWideHreflang($rawRows);
  }

  /**
   * Converts files that already contain recognizable hreflang columns.
   */
  private function normalizeSimpleHreflang(array $rawRows): array {

    $aliases = [
      'page_url' => 'PAGE_URL',
      'source_url' => 'PAGE_URL',
      'page' => 'PAGE_URL',
      'address' => 'PAGE_URL',
      'url' => 'PAGE_URL',
      'hreflang' => 'HREFLANG',
      'tag' => 'HREFLANG',
      'language' => 'HREFLANG',
      'language_code' => 'HREFLANG',
      'langcode' => 'HREFLANG',
      'locale' => 'HREFLANG',
      'target_url' => 'TARGET_URL',
      'destination_url' => 'TARGET_URL',
      'href' => 'TARGET_URL',
      'target' => 'TARGET_URL',
      'canonical' => 'TARGET_URL',
    ];

    $columnMap = [];

    foreach ($rawRows[0] as $index => $header) {
      $normalized = $this->normalizeHeader((string) $header);
      if (isset($aliases[$normalized]) && !isset($columnMap[$aliases[$normalized]])) {
        $columnMap[$aliases[$normalized]] = $index;
      }
    }

    foreach (self::HREFLANG_HEADERS as $required) {
      if (!isset($columnMap[$required])) {
        return [];
      }
    }

    $rows = [];

    foreach (array_slice($rawRows, 1) as $rawRow) {
      $rows[] = [
        'PAGE_URL' => trim((string) ($rawRow[$columnMap['PAGE_URL']] ?? '')),
        'HREFLANG' => trim((string) ($rawRow[$columnMap['HREFLANG']] ?? '')),
        'TARGET_URL' => trim((string) ($rawRow[$columnMap['TARGET_URL']] ?? '')),
      ];
    }

    return array_values(array_filter(
      $rows,
      static fn(array $row) => implode('', $row) !== '',
    ));
  }

  /**
   * Converts wide hreflang tables: URL, TAG, HREFLANG, TAG, HREFLANG...
   */
  private function normalizeWideHreflang(array $rawRows): array {

    $headers = array_map(
      fn(string $header) => $this->normalizeHeader($header),
      $rawRows[0],
    );

    if (($headers[0] ?? '') !== 'url') {
      return [];
    }

    $rows = [];

    foreach (array_slice($rawRows, 1) as $rawRow) {
      $pageUrl = trim((string) ($rawRow[0] ?? ''));

      if ($pageUrl === '') {
        continue;
      }

      for ($index = 1; $index < count($rawRow); $index += 2) {
        $hreflang = trim((string) ($rawRow[$index] ?? ''));
        $targetUrl = trim((string) ($rawRow[$index + 1] ?? ''));

        if ($hreflang === '' && $targetUrl === '') {
          continue;
        }

        if ($hreflang === '' || $targetUrl === '') {
          continue;
        }

        $rows[] = [
          'PAGE_URL' => $pageUrl,
          'HREFLANG' => $hreflang,
          'TARGET_URL' => $targetUrl,
        ];
      }
    }

    return $rows;
  }

  /**
   * Converts files that already contain recognizable redirect columns.
   */
  private function normalizeSimpleRedirect(array $rawRows): array {

    $aliases = [
      'source' => 'SOURCE',
      'old_url' => 'SOURCE',
      'from' => 'SOURCE',
      'old_path' => 'SOURCE',
      'destination' => 'DESTINATION',
      'new_url' => 'DESTINATION',
      'to' => 'DESTINATION',
      'new_path' => 'DESTINATION',
      'status' => 'STATUS',
      'http_status' => 'STATUS',
      'redirect_status' => 'STATUS',
      'redirect_type' => 'STATUS',
    ];

    $columnMap = [];

    foreach ($rawRows[0] as $index => $header) {
      $normalized = $this->normalizeHeader((string) $header);
      if (isset($aliases[$normalized])) {
        $columnMap[$aliases[$normalized]] = $index;
      }
    }

    foreach (self::REDIRECT_HEADERS as $required) {
      if (!isset($columnMap[$required])) {
        return [];
      }
    }

    $rows = [];

    foreach (array_slice($rawRows, 1) as $rawRow) {
      $rows[] = [
        'SOURCE' => trim((string) ($rawRow[$columnMap['SOURCE']] ?? '')),
        'DESTINATION' => trim((string) ($rawRow[$columnMap['DESTINATION']] ?? '')),
        'STATUS' => trim((string) ($rawRow[$columnMap['STATUS']] ?? '')),
      ];
    }

    return array_values(array_filter(
      $rows,
      static fn(array $row) => implode('', $row) !== '',
    ));
  }

  /**
   * Uses Gemini to convert unknown file layouts.
   */
  private function normalizeWithGemini(
    array $rawRows,
    ImportType $type,
  ): array {

    $maxRows = (int) (
      $this->configFactory
        ->get(self::CONFIG_NAME)
        ->get('ai.max_rows')
      ?? 250
    );

    if (count($rawRows) > $maxRows + 1) {
      throw new ImportException(
        sprintf(
          'This file has %d rows. The AI normalization limit is %d rows.',
          count($rawRows) - 1,
          $maxRows,
        ),
      );
    }

    $headers = $type === ImportType::Hreflang
      ? self::HREFLANG_HEADERS
      : self::REDIRECT_HEADERS;

    $prompt = $this->buildGeminiPrompt(
      $rawRows,
      $type,
      $headers,
    );

    $payload = $this->geminiClient->generateJson($prompt);

    if (!isset($payload['rows']) || !is_array($payload['rows'])) {
      throw new ImportException('Gemini response did not contain a rows array.');
    }

    return $this->normalizeGeminiRows(
      $payload['rows'],
      $headers,
    );
  }

  /**
   * Builds the Gemini conversion prompt.
   */
  private function buildGeminiPrompt(
    array $rawRows,
    ImportType $type,
    array $headers,
  ): string {

    return json_encode(
      [
        'instruction' => 'Convert the spreadsheet rows into normalized import rows. Return JSON only.',
        'import_type' => $type->value,
        'required_output' => [
          'rows' => [
            array_fill_keys($headers, 'string'),
          ],
        ],
        'rules' => [
          'Do not invent URLs or status codes.',
          'Drop empty rows.',
          'For redirect imports, STATUS must be 301 or 302 when present in the source data.',
          'For hreflang imports, one source page with multiple language URL pairs must become multiple rows.',
          'Use exactly the required output keys.',
        ],
        'input_rows' => $rawRows,
      ],
      JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE,
    ) ?: '';
  }

  /**
   * Normalizes Gemini row key casing into module CSV headers.
   */
  private function normalizeGeminiRows(
    array $rows,
    array $headers,
  ): array {

    $normalizedRows = [];

    foreach ($rows as $row) {
      if (!is_array($row)) {
        continue;
      }

      $normalized = [];

      foreach ($headers as $header) {
        $value = $row[$header]
          ?? $row[strtolower($header)]
          ?? $row[$this->normalizeHeader($header)]
          ?? '';

        $normalized[$header] = trim((string) $value);
      }

      if (implode('', $normalized) !== '') {
        $normalizedRows[] = $normalized;
      }
    }

    return $normalizedRows;
  }

  /**
   * Writes normalized rows as a CSV in private files.
   *
   * @return array{filepath:string,filename:string}
   *   An array with filepath and file name.
   */
  private function writeNormalizedCsv(
    string $originalFilename,
    ImportType $type,
    array $rows,
  ): array {

    $headers = $type === ImportType::Hreflang
      ? self::HREFLANG_HEADERS
      : self::REDIRECT_HEADERS;

    $handle = fopen('php://temp', 'r+');
    if ($handle === FALSE) {
      throw new ImportException('Unable to create normalized CSV.');
    }

    fputcsv($handle, $headers);

    foreach ($rows as $row) {
      fputcsv(
        $handle,
        array_map(
          static fn(string $header) => $row[$header] ?? '',
          $headers,
        ),
      );
    }

    rewind($handle);
    $csv = stream_get_contents($handle);
    fclose($handle);

    if (!is_string($csv) || $csv === '') {
      throw new ImportException('Normalized CSV is empty.');
    }

    $directory = 'private://bulk_import_tools/normalized';

    $this->fileSystem->prepareDirectory(
      $directory,
      FileSystemInterface::CREATE_DIRECTORY | FileSystemInterface::MODIFY_PERMISSIONS,
    );

    $basename = pathinfo($originalFilename, PATHINFO_FILENAME);
    $basename = preg_replace('/[^a-zA-Z0-9_-]+/', '_', $basename) ?: 'import';
    $filename = sprintf(
      '%s_%s_normalized.csv',
      $basename,
      $type->value,
    );

    $destination = $directory . '/' . $filename;

    $uri = $this->fileSystem->saveData(
      $csv,
      $destination,
      FileExists::Rename,
    );

    if (!is_string($uri)) {
      throw new ImportException('Unable to save normalized CSV.');
    }

    return [
      'filepath' => $uri,
      'filename' => basename($uri),
    ];
  }

  /**
   * Normalizes a header into machine-readable text.
   */
  private function normalizeHeader(string $header): string {

    $header = trim($header);
    $header = preg_replace('/^\xEF\xBB\xBF/', '', $header) ?? $header;
    $header = strtolower($header);
    $header = preg_replace('/[^a-z0-9]+/', '_', $header) ?? $header;

    return trim($header, '_');
  }

  /**
   * Checks whether a row is empty.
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
