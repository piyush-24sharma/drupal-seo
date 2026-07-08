<?php

declare(strict_types=1);

namespace Drupal\bulk_import_tools\Service;

use Drupal\bulk_import_tools\ValueObject\ImportResult;
use Drupal\Core\Messenger\MessengerInterface;

final readonly class ImportReportBuilder
{

  public function __construct(
    private MessengerInterface $messenger,
  ) {}

  public function display(ImportResult $result): void
  {

    if ($result->hasErrors()) {

      foreach ($result->errors() as $error) {

        $this->messenger->addError(sprintf(
          'Row %d (%s): %s',
          $error->row(),
          $error->column(),
          $error->message(),
        ));
      }

      return;
    }

    foreach ($result->warnings() as $warning) {
      $this->messenger->addWarning($warning);
    }

    $this->messenger->addStatus(sprintf(
      'Processed: %d | Imported: %d | Updated: %d | Skipped: %d | Failed: %d',
      $result->processed(),
      $result->imported(),
      $result->updated(),
      $result->skipped(),
      $result->failed(),
    ));
  }
}
