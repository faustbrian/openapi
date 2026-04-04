<?php declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Registered OpenAPI documents
    |--------------------------------------------------------------------------
    |
    | Each entry maps a short output key to an ApiVersionSpecificationInterface
    | implementation. The Laravel generator and artisan command use this as the
    | authoritative list of published documents.
    |
    */
    'versions' => [],

    /*
    |--------------------------------------------------------------------------
    | Output directory
    |--------------------------------------------------------------------------
    |
    | When generating all configured documents through the artisan command,
    | files will be written to:
    |
    |     {output_path}/{version-key}.openapi.json
    |
    */
    'output_path' => base_path('openapi'),
    /*
    |--------------------------------------------------------------------------
    | Laravel scaffold generation
    |--------------------------------------------------------------------------
    |
    | The optional Laravel scaffold command can generate explicit endpoint
    | specification classes and request-body schema registries from named
    | routes and FormRequest rule definitions.
    |
    */
    'scaffold' => [
        'sync_before_generate' => false,
        'route_name_prefix' => '',
        'route_name_pattern' => '',
        'output_path' => base_path('app/OpenApi/Generated'),
        'base_namespace' => 'App\\OpenApi\\Generated',
        'endpoint_namespace' => 'App\\OpenApi\\Generated\\Endpoints',
        'endpoint_registry_class' => 'App\\OpenApi\\Generated\\GeneratedOpenApiEndpointRegistry',
        'schema_registry_class' => 'App\\OpenApi\\Generated\\GeneratedOpenApiSchemaRegistry',
        'request_content_type' => 'application/json',
    ],
];
