<?php

declare(strict_types=1);

namespace Drupal\bulk_import_tools\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Extension\ModuleExtensionList;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Controller for downloading sample CSV files used by the bulk import tool.
 *
 * Provides endpoints to download example files (such as redirect and hreflang
 * samples) packaged with the bulk_import_tools module.
 */
final class SampleDownloadController extends ControllerBase {

  /**
   * Supported sample files.
   */
  private const SAMPLE_FILES = [
    'redirect' => 'redirect_sample.csv',
    'hreflang' => 'hreflang_sample.csv',
  ];

  public function __construct(
    private readonly ModuleExtensionList $moduleExtensionList,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(
    ContainerInterface $container,
  ): static {

    return new static(
      $container->get('extension.list.module'),
    );
  }

  /**
   * Download sample file.
   */
  public function download(
    string $type,
  ): BinaryFileResponse {

    if (!isset(self::SAMPLE_FILES[$type])) {
      throw new NotFoundHttpException();
    }

    $modulePath = $this->moduleExtensionList
      ->getPath('bulk_import_tools');

    $filepath = sprintf(
      '%s/%s/samples/%s',
      DRUPAL_ROOT,
      $modulePath,
      self::SAMPLE_FILES[$type],
    );

    $response = new BinaryFileResponse(
      $filepath,
    );

    $response->setContentDisposition(
      ResponseHeaderBag::DISPOSITION_ATTACHMENT,
      self::SAMPLE_FILES[$type],
    );

    return $response;
  }

}
