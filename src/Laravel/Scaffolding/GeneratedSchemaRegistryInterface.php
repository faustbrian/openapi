<?php declare(strict_types=1);

namespace Cline\OpenApi\Laravel\Scaffolding;

interface GeneratedSchemaRegistryInterface
{
    /**
     * @return array<string, array<string, mixed>>
     */
    public static function schemas(): array;
}
