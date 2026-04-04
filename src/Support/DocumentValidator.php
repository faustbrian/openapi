<?php declare(strict_types=1);

namespace Cline\OpenApi\Support;

use Cline\OpenApi\Exceptions\InvalidOpenApiDocumentException;
use Cline\OpenApi\Exceptions\UnresolvedReferenceException;

use function array_is_list;
use function array_key_exists;
use function array_keys;
use function ctype_digit;
use function explode;
use function is_array;
use function is_string;
use function mb_substr;
use function preg_match;
use function preg_match_all;
use function rawurldecode;
use function sprintf;
use function str_contains;
use function str_ends_with;
use function str_replace;
use function str_starts_with;

/**
 * Validates generated OpenAPI documents for common structural errors.
 */
final class DocumentValidator
{
    /**
     * @param array<string, mixed> $document
     */
    public function validate(array $document): void
    {
        $this->assertReferencesResolved($document);

        $errors = [];
        $this->validateInfo($document, $errors);
        $this->validatePaths($document, $errors);

        if ($errors !== []) {
            throw InvalidOpenApiDocumentException::fromErrors($errors);
        }
    }

    /**
     * @param array<string, mixed> $document
     */
    private function assertReferencesResolved(array $document): void
    {
        $references = [];
        $this->collectReferences($document, $references);

        foreach ($references as $reference) {
            if (str_starts_with($reference, '#')) {
                if ($this->resolveJsonPointer($document, $reference) === null) {
                    throw UnresolvedReferenceException::forReference($reference);
                }

                continue;
            }

            if ($this->isExternalReference($reference)) {
                continue;
            }

            throw UnresolvedReferenceException::forReference($reference);
        }
    }

    /**
     * @param array<string, mixed> $document
     * @param list<string>         $errors
     */
    private function validateInfo(array $document, array &$errors): void
    {
        $info = $document['info'] ?? null;

        if (!is_array($info)) {
            $errors[] = 'The document must declare an info object.';

            return;
        }

        if (!is_string($info['title'] ?? null) || $info['title'] === '') {
            $errors[] = 'The document must declare a non-empty info.title.';
        }

        if (is_string($info['version'] ?? null) && $info['version'] !== '') {
            return;
        }

        $errors[] = 'The document must declare a non-empty info.version.';
    }

    /**
     * @param array<string, mixed> $document
     * @param list<string>         $errors
     */
    private function validatePaths(array $document, array &$errors): void
    {
        $paths = $document['paths'] ?? null;

        if (!is_array($paths)) {
            $errors[] = 'The document must declare a paths object.';

            return;
        }

        foreach ($paths as $path => $pathItem) {
            if (!is_string($path) || !str_starts_with($path, '/')) {
                $errors[] = sprintf('The path [%s] must start with "/".', (string) $path);

                continue;
            }

            if (!is_array($pathItem)) {
                $errors[] = sprintf('The path item [%s] must be an object.', $path);

                continue;
            }

            $pathParameters = $this->normalizeParameters(
                $document,
                is_array($pathItem['parameters'] ?? null) ? $pathItem['parameters'] : [],
            );

            foreach ($pathItem as $method => $operation) {
                if (!$this->isOperationMethod($method)) {
                    continue;
                }

                if (!is_array($operation)) {
                    $errors[] = sprintf('The operation [%s %s] must be an object.', $method, $path);

                    continue;
                }

                $responses = $operation['responses'] ?? null;

                if (!is_array($responses) || $responses === []) {
                    $errors[] = sprintf('The operation [%s %s] must declare at least one response.', $method, $path);
                }

                $operationParameters = $this->normalizeParameters(
                    $document,
                    is_array($operation['parameters'] ?? null) ? $operation['parameters'] : [],
                );
                $this->validateParameterDuplicates($path, $method, $pathParameters, 'path item', $errors);
                $this->validateParameterDuplicates($path, $method, $operationParameters, 'operation', $errors);
                $this->validatePathParameters($path, $method, $pathParameters, $operationParameters, $errors);
                $this->validateResponseStatuses($path, $method, $responses, $errors);
            }
        }
    }

    /**
     * @param list<array{name: string, in: string, required: bool}> $pathParameters
     * @param list<array{name: string, in: string, required: bool}> $operationParameters
     * @param list<string>                                          $errors
     */
    private function validatePathParameters(
        string $path,
        string $method,
        array $pathParameters,
        array $operationParameters,
        array &$errors,
    ): void {
        preg_match_all('~\{([^}]+)\}~', $path, $matches);
        $templateParameters = $matches[1];

        foreach ($templateParameters as $parameterName) {
            $resolved = $this->findPathParameter($parameterName, $operationParameters)
                ?? $this->findPathParameter($parameterName, $pathParameters);

            if ($resolved === null) {
                $errors[] = sprintf(
                    'The operation [%s %s] is missing required path parameter [%s].',
                    $method,
                    $path,
                    $parameterName,
                );

                continue;
            }

            if ($resolved['required'] === true) {
                continue;
            }

            $errors[] = sprintf(
                'The operation [%s %s] must mark path parameter [%s] as required.',
                $method,
                $path,
                $parameterName,
            );
        }
    }

    /**
     * @param list<array{name: string, in: string, required: bool}> $parameters
     * @param list<string>                                          $errors
     */
    private function validateParameterDuplicates(
        string $path,
        string $method,
        array $parameters,
        string $scope,
        array &$errors,
    ): void {
        $seen = [];

        foreach ($parameters as $parameter) {
            $signature = sprintf('%s:%s', $parameter['in'], $parameter['name']);

            if (array_key_exists($signature, $seen)) {
                $errors[] = sprintf(
                    'The %s for [%s %s] declares duplicate parameter [%s].',
                    $scope,
                    $method,
                    $path,
                    $signature,
                );
            }

            $seen[$signature] = true;
        }
    }

    /**
     * @param array<string, mixed>|mixed $responses
     * @param list<string>               $errors
     */
    private function validateResponseStatuses(
        string $path,
        string $method,
        mixed $responses,
        array &$errors,
    ): void {
        if (!is_array($responses)) {
            return;
        }

        foreach (array_keys($responses) as $status) {
            $statusValue = (string) $status;

            if (preg_match('~^(?:default|[1-5]\d{2}|[1-5]XX)$~', $statusValue) === 1) {
                continue;
            }

            $errors[] = sprintf(
                'The operation [%s %s] uses invalid response status [%s].',
                $method,
                $path,
                $statusValue,
            );
        }
    }

    /**
     * @param array<string, mixed> $document
     * @param list<string>         $references
     */
    private function collectReferences(array $document, array &$references): void
    {
        foreach ($document as $key => $value) {
            if ($key === '$ref' && is_string($value)) {
                $references[] = $value;

                continue;
            }

            if (!is_array($value)) {
                continue;
            }

            /** @var array<string, mixed> $child */
            $child = $value;
            $this->collectReferences($child, $references);
        }
    }

    /**
     * @param array<string, mixed> $document
     */
    private function resolveJsonPointer(array $document, string $reference): mixed
    {
        if ($reference === '#') {
            return $document;
        }

        if (!str_starts_with($reference, '#/')) {
            return null;
        }

        $segments = explode('/', mb_substr($reference, 2));
        $current = $document;

        foreach ($segments as $segment) {
            $segment = str_replace(['~1', '~0'], ['/', '~'], rawurldecode($segment));

            if (is_array($current) && array_is_list($current) && ctype_digit($segment) && array_key_exists((int) $segment, $current)) {
                $current = $current[(int) $segment];

                continue;
            }

            if (is_array($current) && array_key_exists($segment, $current)) {
                $current = $current[$segment];

                continue;
            }

            return null;
        }

        return $current;
    }

    private function isExternalReference(string $reference): bool
    {
        if (preg_match('~^[A-Za-z][A-Za-z0-9+.-]*:~', $reference) === 1) {
            return true;
        }

        if (str_starts_with($reference, './') || str_starts_with($reference, '../') || str_starts_with($reference, '/')) {
            return true;
        }

        return str_ends_with($reference, '.json')
            || str_contains($reference, '.json#')
            || str_ends_with($reference, '.yaml')
            || str_contains($reference, '.yaml#')
            || str_ends_with($reference, '.yml')
            || str_contains($reference, '.yml#');
    }

    private function isOperationMethod(string|int $method): bool
    {
        return is_string($method) && preg_match(
            '~^(get|put|post|delete|options|head|patch|trace)$~',
            $method,
        ) === 1;
    }

    /**
     * @param  array<string, mixed>                                  $document
     * @param  array<mixed>                                          $parameters
     * @return list<array{name: string, in: string, required: bool}>
     */
    private function normalizeParameters(array $document, array $parameters): array
    {
        $normalized = [];

        foreach ($parameters as $parameter) {
            if (!is_array($parameter)) {
                continue;
            }

            $resolved = $parameter;

            if (is_string($parameter['$ref'] ?? null) && str_starts_with($parameter['$ref'], '#')) {
                $referenced = $this->resolveJsonPointer($document, $parameter['$ref']);

                if (is_array($referenced)) {
                    $resolved = $referenced;
                }
            }

            if (!is_string($resolved['name'] ?? null)) {
                continue;
            }

            if (!is_string($resolved['in'] ?? null)) {
                continue;
            }

            $normalized[] = [
                'name' => $resolved['name'],
                'in' => $resolved['in'],
                'required' => ($resolved['required'] ?? false) === true,
            ];
        }

        return $normalized;
    }

    /**
     * @param  list<array{name: string, in: string, required: bool}> $parameters
     * @return null|array{name: string, in: string, required: bool}
     */
    private function findPathParameter(string $name, array $parameters): ?array
    {
        foreach ($parameters as $parameter) {
            if ($parameter['in'] === 'path' && $parameter['name'] === $name) {
                return $parameter;
            }
        }

        return null;
    }
}
