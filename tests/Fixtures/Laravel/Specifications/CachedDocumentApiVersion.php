<?php declare(strict_types=1);

namespace Tests\Fixtures\Laravel\Specifications;

use Cline\OpenApi\Builders\ApiVersionBuilder;
use Cline\OpenApi\Contracts\ApiVersionSpecificationInterface;

final class CachedDocumentApiVersion implements ApiVersionSpecificationInterface
{
    private static int $describeCount = 0;

    public static function reset(): void
    {
        self::$describeCount = 0;
    }

    public static function describeCount(): int
    {
        return self::$describeCount;
    }

    public function describe(ApiVersionBuilder $version): ApiVersionBuilder
    {
        ++self::$describeCount;

        return $version
            ->title('Cached document')
            ->version('2026-04')
            ->endpoint(CachedDocumentEndpoint::class);
    }
}
