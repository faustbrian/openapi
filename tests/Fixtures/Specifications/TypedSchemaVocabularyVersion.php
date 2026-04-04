<?php declare(strict_types=1);

namespace Tests\Fixtures\Specifications;

use Cline\OpenApi\Builders\ApiVersionBuilder;
use Cline\OpenApi\Contracts\ApiVersionSpecificationInterface;
use Cline\OpenApi\OpenApi;

final class TypedSchemaVocabularyVersion implements ApiVersionSpecificationInterface
{
    public function describe(ApiVersionBuilder $version): ApiVersionBuilder
    {
        return $version
            ->title('Typed Schema Vocabulary')
            ->version('6.0.0')
            ->schemaComponent(
                'TypedSchemaVocabularyResource',
                OpenApi::schema()
                    ->title('TypedSchemaVocabularyResource')
                    ->object()
                    ->required('id', 'score', 'aliases')
                    ->property(
                        'id',
                        OpenApi::schema()
                            ->string()
                            ->minLength(3)
                            ->maxLength(36)
                            ->pattern('^[a-z0-9_]+$')
                            ->readOnly(),
                    )
                    ->property(
                        'status',
                        OpenApi::schema()
                            ->string()
                            ->enum('active', 'archived')
                            ->default('active')
                            ->deprecated(),
                    )
                    ->property(
                        'nickname',
                        OpenApi::schema()
                            ->string()
                            ->nullable()
                            ->writeOnly(),
                    )
                    ->property(
                        'score',
                        OpenApi::schema()
                            ->number()
                            ->minimum(0)
                            ->exclusiveMaximum(100)
                            ->multipleOf(0.5),
                    )
                    ->property(
                        'aliases',
                        OpenApi::schema()
                            ->arrayOf(
                                OpenApi::schema()->string(),
                            )
                            ->minItems(1)
                            ->maxItems(5)
                            ->uniqueItems(),
                    )
                    ->property(
                        'metadata',
                        OpenApi::schema()
                            ->object()
                            ->additionalProperties(
                                OpenApi::schema()->string(),
                            ),
                    )
                    ->property(
                        'kind',
                        OpenApi::schema()
                            ->string()
                            ->const('resource'),
                    ),
            )
            ->endpoint(TypedSchemaVocabularyEndpoint::class);
    }
}
