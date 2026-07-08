<?php

declare(strict_types=1);

namespace Drupal\bulk_import_tools\Repository;

use Drupal\bulk_import_tools\Enum\ImportMode;
use Drupal\bulk_import_tools\Enum\SaveResult;
use Drupal\Core\Entity\EntityStorageInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\redirect\Entity\Redirect;

final readonly class RedirectRepository
{

    public function __construct(
        private EntityTypeManagerInterface $entityTypeManager,
    ) {}

    /**
     * Redirect storage.
     */
    private function storage(): EntityStorageInterface
    {
        /** @var \Drupal\Core\Entity\EntityStorageInterface $storage */
        $storage = $this->entityTypeManager->getStorage('redirect');

        return $storage;
    }

    /**
     * Find redirect by source path.
     */
    public function find(string $source): ?Redirect
    {

        $source = $this->normalizeSource($source);

        $ids = $this->storage()
            ->getQuery()
            ->accessCheck(FALSE)
            ->condition('redirect_source.path', $source)
            ->range(0, 1)
            ->execute();

        if (!$ids) {
            return NULL;
        }

        /** @var \Drupal\redirect\Entity\Redirect|null $redirect */
        $redirect = $this->storage()->load(reset($ids));

        return $redirect;
    }

    /**
     * Redirect exists?
     */
    public function exists(string $source): bool
    {
        return $this->find($source) instanceof Redirect;
    }

    /**
     * Save redirect.
     */
    public function save(
        string $source,
        string $destination,
        int $status,
        ImportMode $mode,
    ): SaveResult {

        $redirect = $this->find($source);

        switch ($mode) {

            case ImportMode::CREATE:

                if ($redirect) {
                    return SaveResult::SKIPPED;
                }

                $this->create($source, $destination, $status);

                return SaveResult::CREATED;

            case ImportMode::UPDATE:

                if (!$redirect) {
                    return SaveResult::SKIPPED;
                }

                if ($this->isUnchanged($redirect, $destination, $status)) {
                    return SaveResult::SKIPPED;
                }

                $this->update($redirect, $destination, $status);

                return SaveResult::UPDATED;

            case ImportMode::UPSERT:

                if (!$redirect) {

                    $this->create($source, $destination, $status);

                    return SaveResult::CREATED;
                }

                if ($this->isUnchanged($redirect, $destination, $status)) {
                    return SaveResult::SKIPPED;
                }

                $this->update($redirect, $destination, $status);

                return SaveResult::UPDATED;
        }
    }

    /**
     * Create redirect.
     */
    public function create(
        string $source,
        string $destination,
        int $status,
    ): Redirect {

        /** @var \Drupal\redirect\Entity\Redirect $redirect */
        $redirect = $this->storage()->create([

            'redirect_source' => [
                'path' => $this->normalizeSource($source),
            ],

            'redirect_redirect' => [
                'uri' => $this->buildDestinationUri($destination),
            ],

            'status_code' => $status,

        ]);

        $redirect->save();

        return $redirect;
    }

    /**
     * Update redirect.
     */
    public function update(
        Redirect $redirect,
        string $destination,
        int $status,
    ): void {

        $redirect->set('redirect_redirect', [
            'uri' => $this->buildDestinationUri($destination),
        ]);

        $redirect->set('status_code', $status);

        $redirect->save();
    }

    /**
     * Delete redirect.
     */
    public function delete(
        Redirect $redirect,
    ): void {

        $redirect->delete();
    }

    /**
     * Normalize source path.
     */
    public function normalizeSource(
        string $path,
    ): string {

        $path = trim($path);

        if ($path === '') {
            return '/';
        }

        if (filter_var($path, FILTER_VALIDATE_URL)) {

            $parts = parse_url($path);

            $path = $parts['path'] ?? '/';
        }

        if (!str_starts_with($path, '/')) {
            $path = '/' . $path;
        }

        return rtrim($path, '/') ?: '/';
    }

    /**
     * Build destination URI.
     */
    public function buildDestinationUri(
        string $destination,
    ): string {

        $destination = trim($destination);

        if ($destination === '') {
            return 'internal:/';
        }

        if (filter_var($destination, FILTER_VALIDATE_URL)) {

            $host = parse_url($destination, PHP_URL_HOST);

            $currentHost = parse_url(\Drupal::request()->getSchemeAndHttpHost(), PHP_URL_HOST);

            if (
                strtolower((string) $host) === strtolower((string) $currentHost)
            ) {

                $destination = parse_url($destination, PHP_URL_PATH) ?: '/';
            } else {

                return $destination;
            }
        }

        if (str_starts_with($destination, 'internal:')) {
            return $destination;
        }

        if (!str_starts_with($destination, '/')) {
            $destination = '/' . $destination;
        }

        return 'internal:' . $destination;
    }

    /**
     * External URL?
     */
    private function isExternal(
        string $url,
    ): bool {

        return filter_var(
            $url,
            FILTER_VALIDATE_URL
        ) !== FALSE;
    }

    /**
     * Find existing redirect or NULL.
     */
    public function load(
        string $source,
    ): ?Redirect {

        return $this->find($source);
    }

    /**
     * Determine whether the redirect already matches the incoming data.
     */
    private function isUnchanged(
        Redirect $redirect,
        string $destination,
        int $status,
    ): bool {

        $currentDestination = $redirect
            ->get('redirect_redirect')
            ->first()
            ->getValue()['uri'];

        $newDestination = $this->buildDestinationUri($destination);

        $currentStatus = (int) $redirect
            ->get('status_code')
            ->value;

        return $currentDestination === $newDestination
            && $currentStatus === $status;
    }
}
