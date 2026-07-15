<?php

declare(strict_types=1);

namespace Drupal\bulk_import_tools\Service;

use Drupal\bulk_import_tools\Enum\ImportType;
use Drupal\bulk_import_tools\Exception\ImportException;
use Drupal\bulk_import_tools\ValueObject\ImportRequest;
use Drupal\bulk_import_tools\ValueObject\ImportResult;
use Drupal\bulk_import_tools\Contract\ImportProcessorInterface;

/**
 * Manages import processing by delegating to the appropriate import processor.
 */
final class ImportManager {

  /**
   * Constructs a new ImportManager.
   *
   * @param \Drupal\bulk_import_tools\Service\FileReader $fileReader
   *   The file reader.
   * @param iterable<ImportProcessorInterface> $processors
   *   The available import processors.
   */
  public function __construct(
    private readonly FileReader $fileReader,
    private readonly iterable $processors,
  ) {}

  /**
   * Process an import request.
   *
   * @param \Drupal\bulk_import_tools\ValueObject\ImportRequest $request
   *   The import request.
   *
   * @return \Drupal\bulk_import_tools\ValueObject\ImportResult
   *   The import result.
   */
  public function process(
    ImportRequest $request,
  ): ImportResult {

    $file = $this->fileReader->read(
      $request->filepath()
    );

    $processor = $this->getProcessor(
      $request->type()
    );

    $result = $processor->validate($file);

    if ($result->hasErrors()) {
      return $result;
    }

    if ($request->validateOnly()) {
      return $result;
    }

    return $processor->import(
      $file,
      $request->mode(),
    );
  }

  /**
   * Get processor for the given import type.
   */
  private function getProcessor(
    ImportType $type,
  ): ImportProcessorInterface {

    foreach ($this->processors as $processor) {

      if ($processor->type() === $type) {
        return $processor;
      }
    }

    throw new ImportException(
      sprintf(
        'No processor registered for "%s".',
        $type->value
      )
    );
  }

}
