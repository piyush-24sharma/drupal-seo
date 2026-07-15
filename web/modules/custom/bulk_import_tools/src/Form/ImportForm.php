<?php

declare(strict_types=1);

namespace Drupal\bulk_import_tools\Form;

use Drupal\bulk_import_tools\Enum\ImportMode;
use Drupal\bulk_import_tools\Enum\ImportType;
use Drupal\bulk_import_tools\Service\ImportFormHandler;
use Drupal\bulk_import_tools\Service\ImportReportBuilder;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Link;
use Drupal\Core\Url;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Form class to import redirects and hreflangs.
 */
final class ImportForm extends FormBase {

  /**
   * Handles the import process.
   */
  protected ImportFormHandler $formHandler;

  /**
   * Displays import messages.
   */
  protected ImportReportBuilder $reportBuilder;

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {

    $instance = new static();

    $instance->formHandler = $container->get('bulk_import_tools.import_form_handler');
    $instance->reportBuilder = $container->get('bulk_import_tools.import_report_builder');

    return $instance;
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'bulk_import_tools_import_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state): array {

    if ($report = $form_state->get('import_report')) {

      $form['report'] = [
        '#type' => 'details',
        '#title' => $this->t('Import Report'),
        '#open' => TRUE,
      ];

      $form['report']['summary'] = $this->reportBuilder->build($report);
    }

    $form['description'] = [
      '#markup' => '<p>Upload a CSV/XLS/XLSX file.</p>',
    ];
    $form['samples'] = [
      '#type' => 'details',
      '#title' => $this->t('Sample import files'),
      '#open' => TRUE,
    ];

    $form['samples']['redirect'] = [
      '#markup' => Link::fromTextAndUrl(
        $this->t('Download Redirect sample CSV'),
        Url::fromRoute(
          'bulk_import_tools.sample_download',
          [
            'type' => 'redirect',
          ],
        ),
      )->toString(),
    ];

    $form['samples']['hreflang'] = [
      '#markup' => '<br>' . Link::fromTextAndUrl(
        $this->t('Download hreflang sample CSV'),
        Url::fromRoute(
          'bulk_import_tools.sample_download',
          [
            'type' => 'hreflang',
          ],
        ),
      )->toString(),
    ];
    $form['import_type'] = [
      '#type' => 'select',
      '#title' => $this->t('Import Type'),
      '#required' => TRUE,
      '#default_value' => ImportType::Redirect->value,
      '#options' => [
        ImportType::Redirect->value => $this->t('Redirect'),
        ImportType::Hreflang->value => $this->t('hreflang'),
      ],
    ];

    $form['import_mode'] = [
      '#type' => 'select',
      '#title' => $this->t('Import Mode'),
      '#required' => TRUE,
      '#default_value' => ImportMode::Upsert->value,
      '#options' => [
        ImportMode::Create->value => ImportMode::Create->label(),
        ImportMode::Update->value => ImportMode::Update->label(),
        ImportMode::Upsert->value => ImportMode::Upsert->label(),
      ],
    ];

    $form['import_file'] = [
      '#type' => 'managed_file',
      '#title' => $this->t('Import File'),
      '#upload_location' => 'private://bulk_import_tools/uploads/',
      '#upload_validators' => [
        'FileExtension' => [
          'extensions' => 'csv xls xlsx',
        ],
      ],
      '#required' => TRUE,
    ];

    $form['validate_only'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Validate only'),
    ];

    $form['normalize_with_ai'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Normalize file before processing'),
      '#description' => $this->t('Convert client-provided files into the required import CSV format before validation/import. Uses built-in rules first and Gemini AI when needed.'),
    ];

    $form['actions'] = [
      '#type' => 'actions',
    ];

    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#button_type' => 'primary',
      '#value' => $this->t('Process File'),
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state): void {

    if (empty($form_state->getValue('import_file'))) {
      $form_state->setErrorByName(
        'import_file',
        $this->t('Please upload a file.')
      );
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {

    try {

      $fids = $form_state->getValue('import_file');

      $result = $this->formHandler->handle(
        fid: (int) reset($fids),
        type: ImportType::from($form_state->getValue('import_type')),
        mode: ImportMode::from($form_state->getValue('import_mode')),
        validateOnly: (bool) $form_state->getValue('validate_only'),
        normalizeWithAi: (bool) $form_state->getValue('normalize_with_ai'),
      );

      $form_state->set('import_report', $result);
      $form_state->setRebuild(TRUE);
    }
    catch (\Throwable $exception) {

      $this->messenger()->addError(
        $this->t('Import failed: @message', [
          '@message' => $exception->getMessage(),
        ])
          );
    }
  }

}
