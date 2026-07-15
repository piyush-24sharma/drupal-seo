<?php

declare(strict_types=1);

namespace Drupal\bulk_import_tools\Service;

use Drupal\bulk_import_tools\Enum\ImportType;
use Drupal\bulk_import_tools\Exception\ImportException;
use Drupal\bulk_import_tools\ValueObject\ImportRequest;
use Drupal\bulk_import_tools\ValueObject\ImportResult;
use Drupal\bulk_import_tools\Contract\ImportProcessorInterface;

/**
 *
 */
final class ImportManager {

  /**
   * @param iterable<ImportProcessorInterface> $processors
   */
  public function __construct(
    private readonly FileReader $fileReader,
    private readonly iterable $processors,
  ) {}

  /**
   *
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
