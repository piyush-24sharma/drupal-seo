<?php

declare(strict_types=1);

namespace Drupal\bulk_import_tools\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;

/**
 * Provides the bulk import settings form.
 */
final class SettingsForm extends ConfigFormBase {

  /**
   * Configuration name.
   */
  private const CONFIG_NAME = 'bulk_import_tools.settings';

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'bulk_import_tools_settings_form';
  }

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames(): array {
    return [
      self::CONFIG_NAME,
    ];
  }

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
    $form['hreflang']['redirect_source_base_url'] = [
      '#type' => 'url',
      '#title' => $this->t('Redirect source base URL'),
      '#description' => $this->t('Base URL of current envionment.'),
      '#default_value' => $config->get('hreflang.redirect_source_base_url') ?? '',
    ];

    $form['hreflang']['metatag_field'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Metatag field machine name'),
      '#description' => $this->t('Machine name of the Metatag field used to store Metatag data. Example: <code>field_meta_tags</code>.'),
      '#default_value' => $config->get('hreflang.metatag_field') ?? 'field_meta_tags',
      '#required' => TRUE,
      '#maxlength' => 64,
    ];

    $form['ai'] = [
      '#type' => 'details',
      '#title' => $this->t('AI Normalization'),
      '#description' => $this->t('Settings used to convert client-provided files into the required import CSV format.'),
      '#open' => TRUE,
    ];

    $form['ai']['enabled'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Enable Gemini normalization'),
      '#default_value' => (bool) $config->get('ai.enabled'),
    ];

    $form['ai']['api_key'] = [
      '#type' => 'password',
      '#title' => $this->t('Gemini API key'),
      '#description' => $this->t('Leave blank to keep the existing key.'),
      '#default_value' => '',
    ];

    $form['ai']['model'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Gemini model'),
      '#default_value' => $config->get('ai.model') ?? 'gemini-flash-latest',
      '#required' => TRUE,
      '#maxlength' => 128,
    ];

    $form['ai']['max_rows'] = [
      '#type' => 'number',
      '#title' => $this->t('Maximum rows sent to Gemini'),
      '#default_value' => $config->get('ai.max_rows') ?? 250,
      '#min' => 1,
      '#max' => 2000,
      '#required' => TRUE,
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

    $model = trim((string) $form_state->getValue('model'));
    if ($model === '') {
      $form_state->setErrorByName(
        'model',
        $this->t('Please enter a Gemini model name.'),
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

    $config = $this->configFactory()
      ->getEditable(self::CONFIG_NAME);

    $config
      ->set(
        'hreflang.metatag_field',
        trim(
          (string) $form_state->getValue('metatag_field')
        ),
      )
      ->set(
        'hreflang.redirect_source_base_url',
        trim(
          (string) $form_state->getValue('redirect_source_base_url')
        ),
      )
      ->set(
        'ai.enabled',
        (bool) $form_state->getValue('enabled'),
      )
      ->set(
        'ai.model',
        trim((string) $form_state->getValue('model')),
      )
      ->set(
        'ai.max_rows',
        (int) $form_state->getValue('max_rows'),
      );

    $apiKey = trim((string) $form_state->getValue('api_key'));

    if ($apiKey !== '') {
      $config
        ->set('ai.api_key', $apiKey);
    }

    $config->save();

    parent::submitForm(
      $form,
      $form_state,
    );
  }

}
