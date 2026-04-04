<?php declare(strict_types=1);

namespace Cline\OpenApi\Laravel\Http\Controllers;

use Cline\OpenApi\Contracts\ApiVersionSpecificationInterface;
use Cline\OpenApi\Laravel\OpenApiGenerator;
use Illuminate\Contracts\Cache\Factory as CacheFactory;
use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Illuminate\Http\JsonResponse;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

use const ARRAY_FILTER_USE_BOTH;
use const JSON_PRETTY_PRINT;
use const JSON_UNESCAPED_SLASHES;

use function array_filter;
use function array_key_first;
use function count;
use function is_a;
use function is_array;
use function is_int;
use function is_string;
use function mb_trim;
use function sprintf;

/**
 * @psalm-immutable
 */
final readonly class ShowOpenApiDocumentController
{
    public function __construct(
        private OpenApiGenerator $generator,
        private ConfigRepository $config,
        private CacheFactory $cache,
    ) {}

    public function __invoke(): JsonResponse
    {
        [$versionKey, $specification] = $this->resolvedVersion();

        $document = $this->cacheEnabled()
            ? $this->cacheRepository()->remember(
                $this->cacheKey($versionKey),
                $this->cacheTtl(),
                fn (): array => $this->generator->generate($specification)->toArray(),
            )
            : $this->generator->generate($specification)->toArray();

        return new JsonResponse(
            $document,
            JsonResponse::HTTP_OK,
            [
                'Cache-Control' => $this->cacheEnabled()
                    ? 'public, max-age='.$this->cacheTtl()
                    : 'no-store, private',
            ],
            JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES,
        );
    }

    /**
     * @return array{0: string, 1: class-string<ApiVersionSpecificationInterface>}
     */
    private function resolvedVersion(): array
    {
        $versions = $this->configuredVersions();
        $configuredVersion = $this->config->get('openapi.serve.version');

        if (is_string($configuredVersion) && $configuredVersion !== '') {
            $specification = $versions[$configuredVersion] ?? null;

            if (!is_string($specification)) {
                throw new NotFoundHttpException(sprintf(
                    'OpenAPI version [%s] is not configured.',
                    $configuredVersion,
                ));
            }

            return [$configuredVersion, $specification];
        }

        if (count($versions) === 1) {
            $versionKey = array_key_first($versions);

            return [$versionKey, $versions[$versionKey]];
        }

        throw new RuntimeException(
            'Unable to resolve the served OpenAPI version. Configure '
            .'openapi.serve.version or register exactly one document version.',
        );
    }

    /**
     * @return array<string, class-string<ApiVersionSpecificationInterface>>
     */
    private function configuredVersions(): array
    {
        $configured = $this->config->get('openapi.versions', []);

        if (!is_array($configured)) {
            return [];
        }

        /** @var array<string, class-string<ApiVersionSpecificationInterface>> $versions */
        $versions = array_filter(
            $configured,
            static fn (mixed $specification, mixed $key): bool => is_string($key)
                && is_string($specification)
                && is_a($specification, ApiVersionSpecificationInterface::class, true),
            ARRAY_FILTER_USE_BOTH,
        );

        return $versions;
    }

    private function cacheEnabled(): bool
    {
        return $this->config->get('openapi.serve.cache.enabled', false) === true;
    }

    private function cacheTtl(): int
    {
        $ttl = $this->config->get('openapi.serve.cache.ttl', 300);

        return is_int($ttl) && $ttl > 0 ? $ttl : 300;
    }

    private function cacheKey(string $versionKey): string
    {
        $configuredKey = $this->config->get('openapi.serve.cache.key');

        if (is_string($configuredKey) && mb_trim($configuredKey) !== '') {
            return $configuredKey;
        }

        return 'openapi.document.'.$versionKey;
    }

    private function cacheRepository(): CacheRepository
    {
        $store = $this->config->get('openapi.serve.cache.store');

        return is_string($store) && $store !== ''
            ? $this->cache->store($store)
            : $this->cache->store();
    }
}
