<?php declare(strict_types=1);

namespace Tests\Generated\OpenApi;

use Cline\OpenApi\Laravel\Scaffolding\GeneratedSchemaRegistryInterface;

final class GeneratedOpenApiSchemaRegistry implements GeneratedSchemaRegistryInterface
{
    /**
     * @return array<string, array<string, mixed>>
     */
    public static function schemas(): array
    {
        return [
            'CreateCustomerRequestBody' => [
                'type' => 'object',
                'properties' => [
                    'name' => [
                        'type' => 'string',
                        'maxLength' => 120,
                    ],
                    'email' => [
                        'type' => 'string',
                        'format' => 'email',
                    ],
                    'is_active' => [
                        'type' => 'boolean',
                    ],
                    'tags' => [
                        'type' => 'array',
                        'items' => [
                            'type' => 'string',
                        ],
                    ],
                ],
                'required' => [
                    0 => 'name',
                    1 => 'email',
                ],
            ],
        ];
    }
}
