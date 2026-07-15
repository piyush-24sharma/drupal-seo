<?php

declare(strict_types=1);

namespace Drupal\bulk_import_tools\Service;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\File\FileSystemInterface;
use Psr\Log\LoggerInterface;

/**
 *
 */
final readonly class ImportFileManager {

  public function __construct(
    private EntityTypeManagerInterface $entityTypeManager,
    private FileSystemInterface $fileSystem,
    private LoggerInterface $logger,
  ) {}

  /**
   * Cleans up uploaded import files.
   *
   * @param int|null $originalFid
   *   Original uploaded file ID.
   * @param string|null $normalizedUri
   *   AI generated normalized file URI.
   */
  public function cleanup(
    ?int $originalFid,
    ?string $normalizedUri = NULL,
    ?int $normalizedFid = NULL,
  ): void {
    $this->deleteManagedFile($originalFid);
    $this->deleteManagedFile($normalizedFid);

    if ($normalizedUri) {
      $this->deletePhysicalFile($normalizedUri);
    }
  }

  /**
   * Delete managed uploaded file.
   */
  private function deleteManagedFile(?int $fid): void {

    if (!$fid) {
      return;
    }

    try {

      $file = $this->entityTypeManager
        ->getStorage('file')
        ->load($fid);

      if ($file) {
        $file->delete();
      }

    }
    catch (\Throwable $exception) {

    }
  }

  /**
   * Delete AI generated file.
   */

  /**
   * Delete AI generated file.
   */
  private function deletePhysicalFile(string $uri): void {
    try {

      $this->fileSystem->delete($uri);

      $this->logger->notice(
        'Normalized file deleted successfully.',
      );
    }
    catch (\Throwable $exception) {

      $this->logger->warning(
        'Unable to delete normalized file "@uri": @message',
        [
          '@uri' => $uri,
          '@message' => $exception->getMessage(),
        ]
          );
    }
  }

}
