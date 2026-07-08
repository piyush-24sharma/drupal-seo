<?php

declare(strict_types=1);

namespace Drupal\bulk_import_tools\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;

final class SettingsForm extends ConfigFormBase
{

  /**
   * Configuration name.
   */
  private const CONFIG_NAME = 'bulk_import_tools.settings';

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string
  {
    return 'bulk_import_tools_settings_form';
  }

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames(): array
  {
    return [
      self::CONFIG_NAME,
    ];
  }

  /**
   * {@inheritdoc}
   */
  /**
   * {@inheritdoc}
   */
  public function buildForm(
    array $form,
    FormStateInterface $form_state,
  ): array {

    $config = $this->config(self::CONFIG_NAME);

    $form['hreflang'] = [
      '#type' => 'details',
      '#title' => $this->t('Hreflang Import'),
      '#description' => $this->t('Settings used by the hreflang importer.'),
      '#open' => TRUE,
    ];

    $form['hreflang']['metatag_field'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Metatag field machine name'),
      '#description' => $this->t('Machine name of the Metatag field used to store Metatag data. Example: <code>field_meta_tags</code>.'),
      '#default_value' => $config->get('hreflang.metatag_field') ?? 'field_meta_tags',
      '#required' => TRUE,
      '#maxlength' => 64,
    ];

    return parent::buildForm(
      $form,
      $form_state,
    );
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(
    array &$form,
    FormStateInterface $form_state,
  ): void {

    parent::validateForm(
      $form,
      $form_state,
    );

    $field = strtolower(
      trim(
        (string) $form_state->getValue('metatag_field')
      )
    );

    $form_state->setValue(
      'metatag_field',
      $field,
    );

    if (!preg_match('/^[a-z][a-z0-9_]*$/', $field)) {

      $form_state->setErrorByName(
        'metatag_field',
        $this->t(
          'Please enter a valid Drupal field machine name.'
        ),
      );
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(
    array &$form,
    FormStateInterface $form_state,
  ): void {

    $this->configFactory()
      ->getEditable(self::CONFIG_NAME)
      ->set(
        'hreflang.metatag_field',
        trim(
          (string) $form_state->getValue('metatag_field')
        ),
      )
      ->save();

    parent::submitForm(
      $form,
      $form_state,
    );
  }
}
