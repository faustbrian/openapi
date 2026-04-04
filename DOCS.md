# openapi documentation

## Table of Contents

1. [Overview](#overview)
2. [Installation](#installation)
3. [Laravel Integration](#laravel-integration)
4. [Core Concepts](#core-concepts)
5. [Quick Start](#quick-start)
6. [Document Specifications](#document-specifications)
7. [Endpoint Specifications](#endpoint-specifications)
8. [Reusable Schema Specifications](#reusable-schema-specifications)
9. [The OpenApi Facade](#the-openapi-facade)
10. [Document-Level Builders](#document-level-builders)
11. [Operation-Level Builders](#operation-level-builders)
12. [Schema Builders](#schema-builders)
13. [Components And References](#components-and-references)
14. [JSON:API Helpers](#jsonapi-helpers)
15. [Generation And Serialization](#generation-and-serialization)
16. [Validation Behavior](#validation-behavior)
17. [Merge And Extension Escape Hatches](#merge-and-extension-escape-hatches)
18. [Testing Recommendations](#testing-recommendations)
19. [Patterns For Large APIs](#patterns-for-large-apis)
20. [Troubleshooting](#troubleshooting)

## Overview

`cline/openapi` is a standalone, explicit OpenAPI document builder for PHP 8.5+.
It also ships with an optional Laravel adapter for route-aware generation.

It is designed for large codebases where inferred documentation becomes noisy,
unreliable, or impossible to maintain. Instead of docblocks or large numbers of
attributes, you define your contract in plain PHP specification classes and
generate a deterministic OpenAPI 3.1 document from them.

The core package is framework-agnostic:

- No Laravel dependency
- No controller scanning
- No routing assumptions
- No runtime reflection magic

If Laravel is installed, you can additionally:

- bind endpoint specs to named routes or controller actions
- validate declared request handlers against controller signatures
- scaffold explicit endpoint and schema registries from named routes and
  `FormRequest` rules
- generate configured documents with `php artisan openapi:generate`
- keep the OpenAPI contract self-contained in specification classes instead of
  adding attributes to controllers

You describe:

- one document version with an `ApiVersionSpecificationInterface`
- one operation with an `EndpointSpecificationInterface`
- reusable components with `SchemaSpecificationInterface` or explicit component builders

The output is a `Document` object that can be turned into an array or JSON.

## Installation

```bash
composer require cline/openapi
```

Minimum requirement:

- PHP 8.5+

Optional Laravel integration:

```bash
composer require laravel/framework
```

## Laravel Integration

The Laravel adapter lives under `Cline\OpenApi\Laravel\...` and is optional.
The core builders and generator do not depend on Laravel.

The intended model is:

- the API version spec is the authoritative list of published endpoint specs
- each endpoint spec declares its Laravel binding metadata
- the Laravel adapter resolves that metadata against the route table
- controllers remain free of OpenAPI attributes

This scales better for large systems because the contract points to the app
code, rather than the app code pointing back to the contract.

### Service provider and config

If Laravel package discovery is enabled, the service provider is registered
automatically. Otherwise register
`Cline\OpenApi\Laravel\OpenApiServiceProvider::class` manually.

The published config file is `config/openapi.php`:

```php
return [
    'versions' => [
        'customers' => App\OpenApi\CustomersApiVersion::class,
    ],
    'output_path' => base_path('openapi'),
    'scaffold' => [
        'sync_before_generate' => false,
        'route_name_prefix' => 'api_',
        'route_name_pattern' => '',
        'output_path' => base_path('src/SharedKernel/Presentation/OpenApi/Generated'),
        'base_namespace' => 'App\\SharedKernel\\Presentation\\OpenApi\\Generated',
        'endpoint_namespace' => 'App\\SharedKernel\\Presentation\\OpenApi\\Generated\\Endpoints',
        'endpoint_registry_class' => 'App\\SharedKernel\\Presentation\\OpenApi\\Generated\\GeneratedOpenApiEndpointRegistry',
        'schema_registry_class' => 'App\\SharedKernel\\Presentation\\OpenApi\\Generated\\GeneratedOpenApiSchemaRegistry',
        'request_content_type' => 'application/json',
    ],
];
```

Use `versions` as the authoritative list of generated documents.

Use `scaffold` when you want the package to generate explicit endpoint classes
and request schema registries from your route table.

### Scaffold-first Laravel workflow

For large APIs, the intended Laravel workflow is:

1. keep one hand-written API version class
2. let the package scaffold explicit endpoint classes from named routes
3. let the package scaffold request schema registries from `FormRequest` rules
4. generate the final OpenAPI document from those explicit classes

This keeps the contract explicit without forcing hundreds of hand-written
endpoint boilerplate classes on day one.

The main commands are:

```bash
php artisan openapi:sync-scaffold
php artisan openapi:generate
php artisan openapi:generate customers --sync
```

`openapi:sync-scaffold` writes generated PHP classes into the
configured scaffold namespace and path.

`openapi:generate --sync` refreshes the scaffold first, then writes the
configured OpenAPI JSON output.

### Generated version specifications

If you want a hand-written API version class backed by generated endpoint and
schema registries, extend
`Cline\OpenApi\Laravel\Scaffolding\AbstractGeneratedApiVersionSpecification`.

```php
<?php

use Cline\OpenApi\Builders\ApiVersionBuilder;
use Cline\OpenApi\Laravel\Scaffolding\AbstractGeneratedApiVersionSpecification;

final class PublicApiVersion extends AbstractGeneratedApiVersionSpecification
{
    protected function configure(ApiVersionBuilder $version): ApiVersionBuilder
    {
        return $version
            ->title('Public API')
            ->version('2026-04');
    }

    protected function generatedEndpointRegistryClass(): string
    {
        return \App\SharedKernel\Presentation\OpenApi\Generated\GeneratedOpenApiEndpointRegistry::class;
    }

    protected function generatedSchemaRegistryClass(): string
    {
        return \App\SharedKernel\Presentation\OpenApi\Generated\GeneratedOpenApiSchemaRegistry::class;
    }
}
```

This pattern works well when you want:

- one explicit version class under source control
- generated endpoint definitions derived from real Laravel routes
- generated request schema components derived from `FormRequest` rules
- a clean place to layer shared auth, headers, tags, and servers above the
  generated registry

### Route-bound endpoint specs

For Laravel apps, prefer route-name-first specs:

```php
<?php

use App\Http\Controllers\Api\Customers\ListCustomersController;
use App\Http\Requests\Api\ListCustomersRequest;
use Cline\OpenApi\Builders\EndpointBuilder;
use Cline\OpenApi\Contracts\EndpointSpecificationInterface;

final class ListCustomersEndpoint implements EndpointSpecificationInterface
{
    public function describe(EndpointBuilder $endpoint): EndpointBuilder
    {
        return $endpoint
            ->routeName('api_customers_list')
            ->controller(ListCustomersController::class)
            ->requestHandler(ListCustomersRequest::class)
            ->operationId('listCustomers')
            ->summary('List customers');
    }
}
```

The Laravel adapter will:

- resolve the route by name
- derive the final HTTP method and path from Laravel
- confirm the resolved controller matches the declared controller when present
- confirm the controller signature contains the declared request handler when present

For non-invokable controllers, add `controllerMethod(...)`:

```php
$endpoint
    ->controller(InvoiceController::class)
    ->controllerMethod('show')
    ->routeName('api_invoices_show');
```

### Artisan generation

Generate one configured document:

```bash
php artisan openapi:generate customers
```

Generate all configured documents:

```bash
php artisan openapi:generate
```

Override the output path for a single generation:

```bash
php artisan openapi:generate customers --output=storage/app/customers.json
```

Refresh the scaffold first during generation:

```bash
php artisan openapi:generate customers --sync
```

### Laravel generator

If you want the resolved Laravel route metadata in code, use
`Cline\OpenApi\Laravel\OpenApiGenerator` instead of the standalone generator.

### Laravel scaffold output

The scaffold command generates:

- one endpoint specification class per matching named route
- one endpoint registry class implementing
  `GeneratedEndpointRegistryInterface`
- one schema registry class implementing
  `GeneratedSchemaRegistryInterface`

The route filters are controlled by:

- `openapi.scaffold.route_name_prefix`
- `openapi.scaffold.route_name_pattern`

This lets you scope scaffold generation to your published API surface instead
of every route in the application.

Current schema extraction is intentionally conservative. It reads common
`FormRequest` rules and converts them into explicit request body schemas and
query parameter definitions. If an endpoint needs richer semantics, examples,
descriptions, or custom media types, you can replace or extend the generated
endpoint class with a hand-written one in your version spec.

## Core Concepts

The package has three main authoring concepts.

### ApiVersionSpecificationInterface

This is the root document definition.

Use it to define:

- `info`
- `servers`
- top-level `security`
- reusable components
- webhooks
- the list of endpoint specs included in the document

Each implementation produces one OpenAPI document.

### EndpointSpecificationInterface

This describes exactly one operation.

Use it to define:

- HTTP method
- path
- operation id
- summary and description
- tags
- parameters
- request body
- responses
- callbacks
- operation-level security
- vendor extensions

### SchemaSpecificationInterface

This is a reusable named schema component.

Use it when you want a dedicated schema class with a stable component name,
especially for large APIs with shared resource shapes.

### ResourceSchemaSpecificationInterface

This is a reusable API resource/model schema abstraction.

Use it when one public API shape should be defined once and then emit related
derived schemas with it, such as:

- the base resource schema
- an array collection of that schema
- JSON:API resource wrappers
- JSON:API item and collection documents

## Quick Start

The smallest useful flow is:

1. define a document spec
2. define an endpoint spec
3. generate JSON

```php
<?php

use Cline\OpenApi\Builders\ApiVersionBuilder;
use Cline\OpenApi\Builders\EndpointBuilder;
use Cline\OpenApi\Contracts\ApiVersionSpecificationInterface;
use Cline\OpenApi\Contracts\EndpointSpecificationInterface;
use Cline\OpenApi\OpenApi;

final class ListUsersEndpoint implements EndpointSpecificationInterface
{
    public function describe(EndpointBuilder $endpoint): EndpointBuilder
    {
        return $endpoint
            ->operationId('listUsers')
            ->method('GET')
            ->path('/users')
            ->summary('List users')
            ->response(
                '200',
                OpenApi::response('User collection')
                    ->content(
                        'application/json',
                        OpenApi::mediaType()->schema(
                            OpenApi::schema()
                                ->object()
                                ->property(
                                    'data',
                                    OpenApi::schema()->arrayOf(
                                        OpenApi::schema()
                                            ->object()
                                            ->property('id', OpenApi::schema()->string())
                                            ->property('name', OpenApi::schema()->string()),
                                    ),
                                ),
                        ),
                    ),
            );
    }
}

final class UserApiVersion implements ApiVersionSpecificationInterface
{
    public function describe(ApiVersionBuilder $version): ApiVersionBuilder
    {
        return $version
            ->title('User API')
            ->version('2026-04')
            ->server('/api')
            ->endpoint(ListUsersEndpoint::class);
    }
}

$document = OpenApi::generator()->generate(UserApiVersion::class);

file_put_contents('openapi.json', $document->toJson());
```

## Document Specifications

Implement `Cline\OpenApi\Contracts\ApiVersionSpecificationInterface`.

```php
use Cline\OpenApi\Builders\ApiVersionBuilder;
use Cline\OpenApi\Contracts\ApiVersionSpecificationInterface;

final class BillingApiVersion implements ApiVersionSpecificationInterface
{
    public function describe(ApiVersionBuilder $version): ApiVersionBuilder
    {
        return $version
            ->title('Billing API')
            ->version('2026-04')
            ->description('Explicit billing contract.');
    }
}
```

### Common document-level methods

- `title(string $title)`
- `version(string $version)`
- `description(string $description)`
- `infoObject(InfoBuilder $info)`
- `server(string $url, string $description = '')`
- `serverObject(ServerBuilder $server)`
- `header(string $name, HeaderBuilder $header)`
- `securityScheme(string $name, SecuritySchemeBuilder $scheme)`
- `securityRequirement(string $name, array $scopes = [])`
- `securityRequirementObject(SecurityRequirementBuilder $security)`
- `schema(string|SchemaSpecificationInterface $schema)`
- `endpoint(string|EndpointSpecificationInterface $endpoint)`
- `externalDocs(ExternalDocsBuilder $externalDocs)`
- `tag(TagBuilder $tag)`
- `webhook(string $name, string $method, OperationBuilder $operation)`
- `webhookPathItem(string $name, PathItemBuilder $pathItem)`
- `schemaComponent(string $name, SchemaBuilder $schema)`
- `requestBodyComponent(string $name, RequestBodyBuilder $requestBody)`
- `responseComponent(string $name, ResponseBuilder $response)`
- `parameterComponent(string $name, ParameterBuilder $parameter)`
- `exampleComponent(string $name, ExampleBuilder $example)`
- `linkComponent(string $name, LinkBuilder $link)`
- `callbackComponent(string $name, CallbackBuilder $callback)`
- `component(string $type, string $name, array $definition)`
- `merge(array $fragment)`

### Document-level `info`

For a richer root `info` object, use `infoObject(...)`.

```php
$version->infoObject(
    OpenApi::info()
        ->title('Payments API')
        ->version('2026-04')
        ->summary('Payment contract')
        ->description('Explicit OpenAPI contract for payments.')
        ->termsOfService('https://example.com/terms')
        ->contact(
            OpenApi::contact()
                ->name('Platform Team')
                ->email('platform@example.com'),
        )
        ->license(
            OpenApi::license()
                ->name('MIT')
                ->identifier('MIT'),
        ),
);
```

### Document-level servers

For simple cases:

```php
$version->server('/api', 'Primary server');
```

For templated server variables:

```php
$version->serverObject(
    OpenApi::server()
        ->url('https://{region}.example.com/{basePath}')
        ->description('Regional server')
        ->variable(
            'region',
            OpenApi::serverVariable()
                ->default('eu')
                ->enum('eu', 'us'),
        )
        ->variable(
            'basePath',
            OpenApi::serverVariable()->default('api'),
        ),
);
```

### Document-level security

Register schemes:

```php
$version->securityScheme(
    'bearerAuth',
    OpenApi::securityScheme(SecuritySchemeType::Http)
        ->scheme('bearer')
        ->bearerFormat('JWT'),
);
```

Apply as a top-level requirement:

```php
$version->securityRequirement('bearerAuth');
```

Or use the object builder:

```php
$version->securityRequirementObject(
    OpenApi::securityRequirement('oauth', ['users:write']),
);
```

## Endpoint Specifications

Implement `Cline\OpenApi\Contracts\EndpointSpecificationInterface`.

```php
use Cline\OpenApi\Builders\EndpointBuilder;
use Cline\OpenApi\Contracts\EndpointSpecificationInterface;

final class ShowInvoiceEndpoint implements EndpointSpecificationInterface
{
    public function describe(EndpointBuilder $endpoint): EndpointBuilder
    {
        return $endpoint
            ->operationId('showInvoice')
            ->method('GET')
            ->path('/invoices/{id}');
    }
}
```

### Common endpoint methods

- `controller(string $controller)`
- `controllerMethod(string $method)`
- `routeName(string $routeName)`
- `requestHandler(string $requestHandler)`
- `operationId(string $operationId)`
- `method(string $method)`
- `path(string $path)`
- `summary(string $summary)`
- `description(string $description)`
- `deprecated(bool $deprecated = true)`
- `externalDocs(ExternalDocsBuilder $externalDocs)`
- `tag(string $tag)`
- `queryParameter(string $name, SchemaBuilder $schema, bool $required = false)`
- `parameter(...)`
- `parameterObject(ParameterBuilder $parameter)`
- `parameterReference(string $name)`
- `response(string $status, ResponseBuilder $response)`
- `responseReference(string $status, string $name)`
- `requestBody(RequestBodyBuilder $requestBody)`
- `requestBodyReference(string $name)`
- `callback(string $name, CallbackBuilder $callback)`
- `security(array $security)`
- `merge(array $fragment)`
- `extension(string $key, mixed $value)`

### Controller metadata

The standalone core stores route/controller metadata as vendor extensions. The
Laravel adapter actively uses them for route resolution and validation.

```php
$endpoint
    ->controller(App\Http\Controllers\ShowInvoiceController::class)
    ->routeName('api.invoices.show')
    ->requestHandler(App\Http\Requests\ShowInvoiceRequest::class);
```

Those produce:

- `x-controller`
- `x-controller-method`
- `x-route-name`
- `x-request-handler`

## Reusable Schema Specifications

Implement `Cline\OpenApi\Contracts\SchemaSpecificationInterface` when you want a named,
reusable schema class.

```php
use Cline\OpenApi\Builders\SchemaBuilder;
use Cline\OpenApi\Contracts\SchemaSpecificationInterface;

final class UserSchema implements SchemaSpecificationInterface
{
    public function name(): string
    {
        return 'User';
    }

    public function describe(SchemaBuilder $schema): SchemaBuilder
    {
        return $schema
            ->object()
            ->required('id', 'name')
            ->property('id', OpenApi::schema()->string())
            ->property('name', OpenApi::schema()->string());
    }
}
```

Register it on the document:

```php
$version->schema(UserSchema::class);
```

## Reusable Resource Schema Specifications

Implement `Cline\OpenApi\Contracts\ResourceSchemaSpecificationInterface` when a
single API-facing model shape should own more than one reusable schema
component.

```php
use Cline\OpenApi\Builders\ResourceSchemaBuilder;
use Cline\OpenApi\Builders\SchemaBuilder;
use Cline\OpenApi\Contracts\ResourceSchemaSpecificationInterface;
use Cline\OpenApi\OpenApi;

final class CustomerResourceSchema implements ResourceSchemaSpecificationInterface
{
    public function name(): string
    {
        return 'Customer';
    }

    public function describe(ResourceSchemaBuilder $resource): ResourceSchemaBuilder
    {
        return $resource
            ->schema(
                OpenApi::schema()
                    ->object()
                    ->required('id', 'name', 'email')
                    ->property('id', SchemaBuilder::make()->string())
                    ->property('name', SchemaBuilder::make()->string())
                    ->property('email', SchemaBuilder::make()->string()->format('email')),
            )
            ->collection()
            ->jsonApi('customers');
    }
}
```

Register it on the document:

```php
$version->resource(CustomerResourceSchema::class);
```

That single resource specification will register:

- `Customer`
- `CustomerCollection`
- `CustomerResource`
- `CustomerDocument`
- `CustomerCollectionDocument`

This is the preferred abstraction for Eloquent-backed public API resources:
define the external contract once, then reference it from endpoint specs with
`OpenApi::ref(...)` instead of rebuilding those shapes inline.

## Common API Helper Builders

The package now ships dedicated helper builders for the patterns that show up
constantly in large APIs.

### QueryParametersBuilder

Create one with `OpenApi::queryParameters()`.

- `include(array $allowedRelationships = [], string $name = 'include')`
- `sort(array $allowedFields = [], string $name = 'sort')`
- `filter(SchemaBuilder|Reference|null $schema = null, string $name = 'filter')`

Example:

```php
$query = OpenApi::queryParameters();

$endpoint
    ->parameterObject($query->include(['author', 'comments']))
    ->parameterObject($query->sort(['createdAt', 'title']))
    ->parameterObject(
        $query->filter(
            OpenApi::schema()
                ->object()
                ->property('status', OpenApi::schema()->string()),
        ),
    );
```

### PaginationBuilder

Create one with `OpenApi::pagination()`.

- `pageNumberParameter(...)`
- `pageSizeParameter(...)`
- `cursorParameter(...)`
- `linksSchema()`
- `metaSchema()`

Example:

```php
$pagination = OpenApi::pagination();

$endpoint
    ->parameterObject($pagination->pageNumberParameter())
    ->parameterObject($pagination->pageSizeParameter(maximum: 100));

$version
    ->schemaComponent('PaginationLinks', $pagination->linksSchema())
    ->schemaComponent('PaginationMeta', $pagination->metaSchema());
```

### RelationshipBuilder

Create one with `OpenApi::relationships()`.

- `resourceIdentifier(?string $resourceType = null)`
- `toOne(SchemaBuilder|Reference $identifier, bool $nullable = false)`
- `toMany(SchemaBuilder|Reference $identifier)`
- `linksSchema()`

Example:

```php
$relationships = OpenApi::relationships();

$version->schemaComponent(
    'ArticleRelationship',
    $relationships->toMany(
        $relationships->resourceIdentifier('articles'),
    ),
);
```

## The OpenApi Facade

The main entrypoint is `Cline\OpenApi\OpenApi`.

Factory methods currently include:

- `generator()`
- `schema()`
- `resourceSchema(string $name)`
- `reference(string $reference)`
- `response(string $description)`
- `info()`
- `contact()`
- `license()`
- `ref(string $name, string $componentType = 'schemas')`
- `header(SchemaBuilder $schema)`
- `discriminator(string $propertyName)`
- `securityScheme(SecuritySchemeType $type)`
- `jsonApi()`
- `pagination()`
- `queryParameters()`
- `relationships()`
- `externalDocs(string $description, string $url)`
- `tag(string $name)`
- `requestBody()`
- `example()`
- `link()`
- `callback()`
- `operation()`
- `parameter(string $name, ParameterLocation $location)`
- `pathItem()`
- `mediaType()`
- `xml()`
- `encoding()`
- `securityRequirement(string $name, array $scopes = [])`
- `oauthFlow()`
- `oauthFlows()`
- `server()`
- `serverVariable()`

## Document-Level Builders

### InfoBuilder

Use for the root `info` object.

- `title(...)`
- `version(...)`
- `summary(...)`
- `description(...)`
- `termsOfService(...)`
- `contact(...)`
- `license(...)`
- `extension(...)`
- `merge(...)`

### ContactBuilder

- `name(...)`
- `url(...)`
- `email(...)`

### LicenseBuilder

- `name(...)`
- `identifier(...)`
- `url(...)`

### ServerBuilder

- `url(...)`
- `description(...)`
- `variable(string $name, ServerVariableBuilder $variable)`

### ServerVariableBuilder

- `default(...)`
- `enum(...)`
- `description(...)`

### ApiVersionBuilder Additions Worth Knowing

- `schema(string|SchemaSpecificationInterface $schema)`
- `resource(string|ResourceSchemaSpecificationInterface $resource)`
- `endpoint(string|EndpointSpecificationInterface $endpoint)`
- `schemaComponent(string $name, SchemaBuilder $schema)`
- `responseComponent(string $name, ResponseBuilder $response)`

`resource(...)` is the preferred registration path when you have a reusable
public API model shape that should emit multiple related components.

## Validation

The generator now validates more than unresolved component refs.

It will also fail document generation when it detects:

- missing `info.title`
- missing `info.version`
- operations without any responses
- invalid response status keys
- invalid path keys
- missing required path parameters
- duplicate parameters within a path item or operation list

External refs are now preserved as valid `$ref` values instead of being treated
as unresolved component references. Local JSON Pointers like `#/paths/...` are
also resolved against the generated document during validation.

### SecuritySchemeBuilder

Supports `apiKey`, `http`, `mutualTLS`, `oauth2`, and `openIdConnect`.

Available methods:

- `description(...)`
- `name(...)`
- `in(...)`
- `scheme(...)`
- `bearerFormat(...)`
- `openIdConnectUrl(...)`
- `flows(OAuthFlowsBuilder $flows)`

### OAuthFlowsBuilder and OAuthFlowBuilder

```php
OpenApi::securityScheme(SecuritySchemeType::OAuth2)
    ->flows(
        OpenApi::oauthFlows()->clientCredentials(
            OpenApi::oauthFlow()
                ->tokenUrl('https://example.com/oauth/token')
                ->scope('users:write', 'Create users'),
        ),
    );
```

`OAuthFlowsBuilder` methods:

- `implicit(...)`
- `password(...)`
- `clientCredentials(...)`
- `authorizationCode(...)`

`OAuthFlowBuilder` methods:

- `authorizationUrl(...)`
- `tokenUrl(...)`
- `refreshUrl(...)`
- `scope(string $name, string $description)`

## Operation-Level Builders

### OperationBuilder

Useful for callbacks, webhooks, and typed path items.

- `operationId(...)`
- `summary(...)`
- `description(...)`
- `deprecated(...)`
- `externalDocs(...)`
- `tag(...)`
- `parameterObject(...)`
- `parameterReference(...)`
- `requestBody(...)`
- `requestBodyReference(...)`
- `response(...)`
- `responseReference(...)`
- `callback(...)`
- `security(...)`
- `extension(...)`
- `merge(...)`

### PathItemBuilder

Useful when you want full path-item semantics instead of just a single
operation.

- `reference(...)`
- `summary(...)`
- `description(...)`
- `operation(...)`
- `parameterObject(...)`
- `parameterReference(...)`
- `serverObject(...)`

### ParameterBuilder

- `description(...)`
- `required(...)`
- `deprecated(...)`
- `allowEmptyValue(...)`
- `allowReserved(...)`
- `style(...)`
- `explode(...)`
- `schema(...)`
- `example(...)`
- `exampleReference(...)`
- `content(...)`
- `extension(...)`
- `merge(...)`

### HeaderBuilder

- `required(...)`
- `description(...)`
- `deprecated(...)`
- `example(...)`
- `exampleReference(...)`
- `extension(...)`
- `merge(...)`

### RequestBodyBuilder

- `description(...)`
- `content(...)`
- `required(...)`
- `jsonContent(...)`
- `extension(...)`
- `merge(...)`

### ResponseBuilder

- `description(...)`
- `jsonContent(...)`
- `content(...)`
- `header(...)`
- `link(...)`
- `linkReference(...)`
- `extension(...)`
- `merge(...)`

### MediaTypeBuilder

- `schema(...)`
- `example(...)`
- `exampleReference(...)`
- `encoding(...)`
- `extension(...)`

### EncodingBuilder

- `contentType(...)`
- `header(...)`
- `style(...)`
- `explode(...)`
- `allowReserved(...)`

### ExampleBuilder

- `summary(...)`
- `description(...)`
- `value(...)`
- `externalValue(...)`
- `extension(...)`

### LinkBuilder

- `operationId(...)`
- `operationRef(...)`
- `parameter(...)`
- `requestBody(...)`
- `description(...)`
- `server(...)`
- `extension(...)`

### CallbackBuilder

- `expression(string $expression, string $method, OperationBuilder $operation)`
- `pathItem(string $expression, PathItemBuilder $pathItem)`

### ExternalDocsBuilder

```php
OpenApi::externalDocs('Human guide', 'https://example.com/docs');
```

### TagBuilder

- `description(...)`
- `externalDocs(...)`

## Schema Builders

`SchemaBuilder` is intentionally broad. It supports common OpenAPI schema
authoring plus longer-tail JSON Schema 2020-12 keywords.

### Core type methods

- `object()`
- `string()`
- `integer()`
- `boolean()`
- `null()`
- `number()`
- `arrayOf(...)`
- `items(...)`

### Metadata methods

- `title(...)`
- `description(...)`
- `format(...)`
- `example(...)`
- `examples(...)`
- `default(...)`
- `deprecated(...)`
- `readOnly(...)`
- `writeOnly(...)`
- `nullable(...)`
- `xml(...)`

### Constant and enum methods

- `const(...)`
- `enum(...)`

### Composition methods

- `allOf(...)`
- `anyOf(...)`
- `oneOf(...)`
- `not(...)`
- `discriminator(...)`
- `discriminatorObject(...)`

### Object methods

- `required(...)`
- `property(...)`
- `additionalProperties(...)`
- `unevaluatedProperties(...)`
- `propertyNames(...)`
- `patternProperty(...)`
- `minProperties(...)`
- `maxProperties(...)`
- `dependentRequired(...)`
- `dependentSchema(...)`

### Array methods

- `prefixItems(...)`
- `contains(...)`
- `minContains(...)`
- `maxContains(...)`
- `minItems(...)`
- `maxItems(...)`
- `uniqueItems(...)`
- `unevaluatedItems(...)`

### Numeric methods

- `minimum(...)`
- `maximum(...)`
- `exclusiveMinimum(...)`
- `exclusiveMaximum(...)`
- `multipleOf(...)`

### String methods

- `minLength(...)`
- `maxLength(...)`
- `pattern(...)`
- `contentEncoding(...)`
- `contentMediaType(...)`
- `contentSchema(...)`

### XML methods

Use `XmlBuilder` for XML-specific OpenAPI metadata.

```php
OpenApi::schema()
    ->string()
    ->xml(
        OpenApi::xml()
            ->name('id')
            ->attribute(),
    );
```

`XmlBuilder` methods:

- `name(...)`
- `namespace(...)`
- `prefix(...)`
- `attribute(...)`
- `wrapped(...)`

### Discriminator mappings

Use `DiscriminatorBuilder` when you need explicit mapping.

```php
OpenApi::schema()
    ->oneOf(
        OpenApi::ref('Cat'),
        OpenApi::ref('Dog'),
    )
    ->discriminatorObject(
        OpenApi::discriminator('kind')
            ->mapping('cat', '#/components/schemas/Cat')
            ->mapping('dog', '#/components/schemas/Dog'),
    );
```

## Components And References

Use `OpenApi::ref()` to reference existing components.

```php
OpenApi::ref('User');
OpenApi::ref('CreateUserRequest', 'requestBodies');
OpenApi::ref('Accepted', 'responses');
```

Supported component groups in practice include:

- `schemas`
- `responses`
- `requestBodies`
- `parameters`
- `headers`
- `examples`
- `links`
- `callbacks`
- `securitySchemes`

### Typed component helpers

Prefer the typed helpers when possible:

```php
$version
    ->schemaComponent('User', OpenApi::schema()->object())
    ->requestBodyComponent('CreateUserRequest', OpenApi::requestBody())
    ->responseComponent('Accepted', OpenApi::response('Accepted'))
    ->parameterComponent('TraceId', OpenApi::parameter('X-Trace-Id', ParameterLocation::Header))
    ->exampleComponent('UserExample', OpenApi::example())
    ->linkComponent('GetUser', OpenApi::link())
    ->callbackComponent('UserLifecycle', OpenApi::callback());
```

### Generic component registration

If you need a component type without a dedicated helper:

```php
$version->component('responses', 'CustomResponse', [
    'description' => 'Custom response',
]);
```

## JSON:API Helpers

`OpenApi::jsonApi()` provides JSON:API-oriented helpers without forcing the
core package to become JSON:API-specific.

Current helper:

- `collectionResponse(...)`

Example:

```php
OpenApi::jsonApi()->collectionResponse(
    name: 'ListUsersResponse',
    resourceType: 'users',
    resourceSchema: OpenApi::ref('User'),
    description: 'A paginated user collection',
    examples: [
        'default' => [
            'data' => [],
            'meta' => ['total' => 0],
        ],
    ],
);
```

This helper also generates supporting schema components for the JSON:API
resource object and document envelope.

## Generation And Serialization

Generate a document through `OpenApi::generator()`.

```php
$document = OpenApi::generator()->generate(MyApiVersion::class);
```

You can pass either:

- a class string implementing `ApiVersionSpecificationInterface`
- an instantiated specification object

### Array output

```php
$array = $document->toArray();
```

### JSON output

```php
$json = $document->toJson();
```

`Document::toJson()` defaults to:

- `JSON_PRETTY_PRINT`
- `JSON_UNESCAPED_SLASHES`
- always adds `JSON_THROW_ON_ERROR`

## Validation Behavior

The generator currently enforces two core guarantees:

### Duplicate operation ids

If two endpoint specs in the same document define the same `operationId`, the
generator throws `DuplicateOperationIdException`.

### Unresolved component references

If any `#/components/...` reference points to a missing component, the
generator throws `UnresolvedReferenceException`.

This keeps the generated contract structurally trustworthy even when you mix
typed builders with manual fragments.

## Merge And Extension Escape Hatches

The package is intentionally explicit, but not artificially restrictive.

Most major builders support one or both of:

- `merge(array $fragment)`
- `extension(string $key, mixed $value)`

Use `merge(...)` when:

- the OpenAPI shape is valid
- there is no dedicated fluent method yet
- you want to inject a full fragment directly

Use `extension(...)` for vendor keys like:

- `x-controller`
- `x-sdk-group`
- `x-response`

Example:

```php
OpenApi::response('Created')
    ->extension('x-sdk-group', 'users')
    ->merge([
        'links' => [
            'GetUser' => [
                '$ref' => '#/components/links/GetUser',
            ],
        ],
    ]);
```

This is the recommended approach for very unusual or cutting-edge OpenAPI
fields while keeping the package strongly typed for the majority case.

## Testing Recommendations

For a contract-first package, test the generated document rather than only the
builder call chain.

Recommended pattern:

1. generate the document
2. extract the relevant path/component subtree
3. assert the exact contract shape you care about

Example:

```php
$document = OpenApi::generator()->generate(BillingApiVersion::class)->toArray();
$paths = $document['paths'] ?? [];
$showInvoice = $paths['/invoices/{id}']['get'] ?? [];

expect($showInvoice)->toMatchArray([
    'operationId' => 'showInvoice',
    'responses' => [
        '200' => [
            'description' => 'Invoice details',
        ],
    ],
]);
```

This package itself is verified with:

- Pest feature tests
- type coverage
- PHPStan
- ECS
- Rector dry runs

## Patterns For Large APIs

For large systems, the following structure scales well.

### One class per operation

Keep one endpoint spec class per operation:

- `ListUsersEndpoint`
- `CreateInvoiceEndpoint`
- `ArchiveSubscriptionEndpoint`

This keeps review diffs tight and the generated contract explicit.

### One class per reusable schema

Use dedicated schema specs for important shared resources:

- `UserSchema`
- `InvoiceSchema`
- `ErrorDocumentSchema`

### One document spec per published API version

Treat each published contract as its own root specification:

- `PublicApiV1`
- `PublicApiV2`
- `PartnerApiV1`

### For Laravel, let specs point to routes and controllers

For large Laravel APIs, keep the binding inside the endpoint spec:

- `routeName(...)` as the primary binding
- `controller(...)` as a validation guard
- `controllerMethod(...)` only for non-invokable actions
- `requestHandler(...)` when the form request is part of the contract

That keeps documentation ownership in the contract layer and avoids scattering
OpenAPI metadata across hundreds of controllers.

### Prefer typed builders first

Reach for fluent builders first because they:

- reduce malformed fragments
- keep intent obvious in review
- improve discoverability

Only drop to `merge(...)` for rare shapes that are not worth first-classing yet.

### Use references aggressively

For large APIs, prefer references over repeating inline structures:

- shared errors
- shared pagination params
- shared auth headers
- shared resource documents

This keeps the generated document smaller and the specs easier to maintain.

## Troubleshooting

### “Duplicate operation id”

Cause:

- two endpoints in one document use the same `operationId`

Fix:

- make the operation ids unique inside the document

### “Unresolved reference”

Cause:

- a `$ref` points to a missing component

Fix:

- register the referenced component
- or correct the component name or type

Examples:

- `OpenApi::ref('User')` expects `#/components/schemas/User`
- `OpenApi::ref('Accepted', 'responses')` expects `#/components/responses/Accepted`

### “Why isn’t this discovering my controllers or routes?”

Because this package is intentionally standalone.

It does not:

- inspect frameworks
- scan route tables
- reflect controllers automatically

That behavior belongs in a separate adapter package.

### “What if a spec field is still missing?”

Use:

- `merge(...)` for arbitrary fragments
- `extension(...)` for `x-*` keys
- `component(...)` for unsupported component groups

That lets you keep moving without waiting for a dedicated builder method.
