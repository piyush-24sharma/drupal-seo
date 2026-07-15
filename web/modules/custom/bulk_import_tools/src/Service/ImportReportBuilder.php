<?php

declare(strict_types=1);

namespace Drupal\bulk_import_tools\Service;

use Drupal\bulk_import_tools\ValueObject\ImportResult;
use Drupal\Core\StringTranslation\StringTranslationTrait;

/**
 * Builds the post-import report.
 */
final class ImportReportBuilder {

  use StringTranslationTrait;

  /**
   * Builds the import report render array.
   *
   * @param \Drupal\bulk_import_tools\ValueObject\ImportResult $result
   *   Import result.
   *
   * @return array
   *   Render array.
   */
  public function build(ImportResult $result): array {

    $build = [];

    /*
     * Validation errors.
     */
    if ($result->hasErrors()) {

      $items = [];

      foreach ($result->errors() as $error) {

        $column = $error->column();

        $items[] = sprintf(
          'Row %d%s: %s',
          $error->row(),
          $column !== '' ? sprintf(' (%s)', $column) : '',
          $error->message(),
        );
      }

      $build['errors'] = [
        '#theme' => 'item_list',
        '#title' => $this->t('Validation Errors'),
        '#items' => $items,
      ];

      $build['summary'] = [
        '#type' => 'container',
        '#attributes' => [
          'class' => ['messages', 'messages--error'],
        ],
        'message' => [
          '#markup' => sprintf(
            '<strong>%s</strong><br>%s',
            $this->t('Import aborted due to validation errors.'),
            sprintf(
              'Processed: %d | Failed: %d',
              $result->processed(),
              $result->failed(),
            ),
          ),
        ],
      ];

      return $build;
    }

    /*
     * Summary.
     */
    $build['summary'] = [
      '#theme' => 'item_list',
      '#title' => $this->t('Import Summary'),
      '#items' => [
        'Processed: ' . $result->processed(),
        'Imported: ' . $result->imported(),
        'Updated: ' . $result->updated(),
        'Skipped: ' . $result->skipped(),
        'Failed: ' . $result->failed(),
      ],
    ];

    /*
     * Imported items.
     */
    $rows = [];

    foreach ($result->processedRows() as $row) {

      $rows[] = [
        $row->row(),
        $row->source(),
        $row->destination(),
        $row->status(),
        ucfirst(strtolower($row->result()->value)),
      ];
    }

    $build['items'] = [
      '#type' => 'table',
      '#caption' => $this->t('Imported Items'),
      '#header' => [
        $this->t('Row'),
        $this->t('Source'),
        $this->t('Destination'),
        $this->t('Status'),
        $this->t('Result'),
      ],
      '#rows' => $rows,
      '#empty' => $this->t('No records were imported.'),
    ];

    return $build;
  }

}
