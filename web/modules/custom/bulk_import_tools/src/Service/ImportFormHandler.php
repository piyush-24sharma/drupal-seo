<?php

declare(strict_types=1);

namespace Drupal\bulk_import_tools\Service;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\bulk_import_tools\Enum\ImportMode;
use Drupal\bulk_import_tools\Enum\ImportType;
use Drupal\bulk_import_tools\Service\Ai\AiImportNormalizer;
use Drupal\bulk_import_tools\ValueObject\ImportRequest;
use Drupal\bulk_import_tools\ValueObject\ImportResult;

final readonly class ImportFormHandler {

  public function __construct(
    private EntityTypeManagerInterface $entityTypeManager,
    private ImportManager $importManager,
    private AiImportNormalizer $normalizer,
  ) {}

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

    $file->setPermanent();
    $file->save();

    $filepath = $file->getFileUri();
    $filename = $file->getFilename();

    if ($normalizeWithAi) {
      $normalized = $this->normalizer->normalize(
        filepath: $filepath,
        filename: $filename,
        type: $type,
      );

      $filepath = $normalized['filepath'];
      $filename = $normalized['filename'];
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

}
