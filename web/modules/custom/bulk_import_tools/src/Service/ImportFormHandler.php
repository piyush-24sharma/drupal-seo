<?php

declare(strict_types=1);

namespace Drupal\bulk_import_tools\Service;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\bulk_import_tools\Enum\ImportMode;
use Drupal\bulk_import_tools\Enum\ImportType;
use Drupal\bulk_import_tools\Service\Ai\AiImportNormalizer;
use Drupal\bulk_import_tools\ValueObject\ImportRequest;
use Drupal\bulk_import_tools\ValueObject\ImportResult;

/**
 * Handles import form submission and file processing.
 */
final readonly class ImportFormHandler {

  public function __construct(
    private EntityTypeManagerInterface $entityTypeManager,
    private ImportManager $importManager,
    private AiImportNormalizer $normalizer,
    private ImportFileManager $fileManager,
  ) {}

  /**
   * Process an uploaded import file.
   *
   * The uploaded file is marked permanent and saved before
   * the import request iscreated. If AI normalization is enabled, the
   * file path and filename are updated from the normalizer result.
   * The request is then handed off to the
   * import manager, and cleanup is executed regardless of success or failure.
   *
   * @param int $fid
   *   The file entity ID for the uploaded import file.
   * @param \Drupal\bulk_import_tools\Enum\ImportType $type
   *   The type of import to perform.
   * @param \Drupal\bulk_import_tools\Enum\ImportMode $mode
   *   The import mode.
   * @param bool $validateOnly
   *   Whether to perform validation only without importing.
   * @param bool $normalizeWithAi
   *   Whether to normalize the file with AI before importing.
   *
   * @return \Drupal\bulk_import_tools\ValueObject\ImportResult
   *   The result of the import process.
   */
  public function handle(
    int $fid,
    ImportType $type,
    ImportMode $mode,
    bool $validateOnly,
    bool $normalizeWithAi = FALSE,
  ): ImportResult {

    /** @var \Drupal\file\FileInterface|null $file */
    $file = $this->entityTypeManager
      ->getStorage('file')
      ->load($fid);

    if (!$file) {
      throw new \RuntimeException('Uploaded file not found.');
    }

    $filepath = $file->getFileUri();
    $filename = $file->getFilename();

    $normalizedUri = NULL;

    try {

      if ($normalizeWithAi) {

        $normalized = $this->normalizer->normalize(
          filepath: $filepath,
          filename: $filename,
          type: $type,
        );

        $filepath = $normalized['filepath'];
        $filename = $normalized['filename'];
        $normalizedUri = $filepath;
      }

      $request = new ImportRequest(
        filepath: $filepath,
        filename: $filename,
        type: $type,
        mode: $mode,
        validateOnly: $validateOnly,
      );

      return $this->importManager->process($request);
    }
    finally {

      $this->fileManager->cleanup(
        $fid,
        $normalizedUri,
          );
    }
  }

}
