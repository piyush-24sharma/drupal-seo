<?php

declare(strict_types=1);

namespace Drupal\bulk_import_tools\Validator;

use Drupal\bulk_import_tools\ValueObject\ImportError;
use Drupal\Core\Path\PathValidatorInterface;
use Symfony\Component\HttpFoundation\RequestStack;

final readonly class RedirectRowValidator
{

    /**
     * Allowed redirect status codes.
     */
    private const VALID_STATUS_CODES = [
        301,
        302,
    ];

    public function __construct(
        private PathValidatorInterface $pathValidator,
        private RequestStack $requestStack,
    ) {}

    /**
     * Validate a redirect row.
     *
     * @param array $row
     *   CSV row.
     * @param int $line
     *   CSV line number.
     * @param array<string,bool> $knownSources
     *   Previously processed sources for duplicate detection.
     *
     * @return \Drupal\bulk_import_tools\ValueObject\ImportError[]
     */
    public function validate(
        array $row,
        int $line,
        array &$knownSources = [],
    ): array {

        $errors = [];

        $source = $this->normalizePath(
            (string) ($row['source'] ?? '')
        );

        $destination = trim(
            (string) ($row['destination'] ?? '')
        );

        $status = (int) ($row['status'] ?? 0);

        /*
     * Required fields.
     */
        if (!$this->isValidSource($source)) {

            $errors[] = new ImportError(
                $line,
                'source',
                'Source URL must be a relative path or a URL belonging to this site.'
            );
        }

        if ($destination === '') {

            $errors[] = new ImportError(
                $line,
                'destination',
                'Destination path is required.'
            );
        }

        /*
     * Same URL.
     */
        if (
            $source !== '/' &&
            $source === $this->normalizePath($destination)
        ) {

            $errors[] = new ImportError(
                $line,
                'destination',
                'Source and destination cannot be identical.'
            );
        }

        /*
     * Status validation.
     */
        if (!in_array($status, self::VALID_STATUS_CODES, TRUE)) {

            $errors[] = new ImportError(
                $line,
                'status',
                'Status code must be either 301 or 302.'
            );
        }

        /*
     * Duplicate source inside uploaded file.
     */
        if (isset($knownSources[$source])) {

            $errors[] = new ImportError(
                $line,
                'source',
                'Duplicate source URL found in uploaded file.'
            );
        } else {

            $knownSources[$source] = TRUE;
        }

        /*
     * Validate internal destination.
     */
        if (
            $destination !== '' &&
            str_starts_with($destination, '/') &&
            !$this->pathValidator->getUrlIfValid($destination)
        ) {

            $errors[] = new ImportError(
                $line,
                'destination',
                'Destination path does not exist.'
            );
        }

        return $errors;
    }

    /**
     * Normalize path.
     */
    private function normalizePath(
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
     * Returns TRUE if the URL belongs to the current site.
     */
    private function isCurrentSiteUrl(string $url): bool
    {

        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            return FALSE;
        }

        $request = $this->requestStack->getCurrentRequest();

        if (!$request) {
            return FALSE;
        }

        $currentHost = strtolower($request->getHost());

        $host = strtolower((string) parse_url($url, PHP_URL_HOST));

        return $host === $currentHost;
    }

    /**
     * Determines whether the source value is acceptable.
     */
    private function isValidSource(string $source): bool
    {

        if ($source === '') {
            return FALSE;
        }

        if (!filter_var($source, FILTER_VALIDATE_URL)) {
            return TRUE;
        }

        return $this->isCurrentSiteUrl($source);
    }
}