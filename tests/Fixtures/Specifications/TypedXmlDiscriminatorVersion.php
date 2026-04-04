<?php declare(strict_types=1);

namespace Tests\Fixtures\Specifications;

use Cline\OpenApi\Builders\ApiVersionBuilder;
use Cline\OpenApi\Contracts\ApiVersionSpecificationInterface;
use Cline\OpenApi\OpenApi;

final class TypedXmlDiscriminatorVersion implements ApiVersionSpecificationInterface
{
    public function describe(ApiVersionBuilder $version): ApiVersionBuilder
    {
        return $version
            ->title('Typed XML Discriminator')
            ->version('7.0.0')
            ->exampleComponent(
                'TypedAnimalXml',
                OpenApi::example()
                    ->summary('XML animal')
                    ->description('Serialized XML animal example')
                    ->extension('x-example', 'typed-example')
                    ->externalValue('https://example.com/examples/animal.xml'),
            )
            ->schemaComponent(
                'TypedCat',
                OpenApi::schema()
                    ->object()
                    ->required('kind', 'id')
                    ->property('kind', OpenApi::schema()->string()->const('cat'))
                    ->property(
                        'id',
                        OpenApi::schema()
                            ->string()
                            ->xml(
                                OpenApi::xml()->name('id')->attribute(),
                            ),
                    )
                    ->xml(
                        OpenApi::xml()
                            ->name('cat')
                            ->namespace('https://example.com/animals')
                            ->prefix('animal'),
                    ),
            )
            ->schemaComponent(
                'TypedDog',
                OpenApi::schema()
                    ->object()
                    ->required('kind', 'id')
                    ->property('kind', OpenApi::schema()->string()->const('dog'))
                    ->property('id', OpenApi::schema()->string())
                    ->xml(
                        OpenApi::xml()
                            ->name('dog')
                            ->namespace('https://example.com/animals')
                            ->prefix('animal'),
                    ),
            )
            ->schemaComponent(
                'TypedAnimal',
                OpenApi::schema()
                    ->oneOf(
                        OpenApi::ref('TypedCat'),
                        OpenApi::ref('TypedDog'),
                    )
                    ->discriminatorObject(
                        OpenApi::discriminator('kind')
                            ->mapping('cat', '#/components/schemas/TypedCat')
                            ->mapping('dog', '#/components/schemas/TypedDog'),
                    )
                    ->xml(
                        OpenApi::xml()
                            ->name('animal')
                            ->wrapped(),
                    ),
            )
            ->endpoint(TypedXmlDiscriminatorEndpoint::class);
    }
}
