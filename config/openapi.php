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
];
