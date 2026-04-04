<?php declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Registered OpenAPI Documents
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
    | Output Directory
    |--------------------------------------------------------------------------
    |
    | When generating all configured documents through the artisan command,
    | files will be written to the directory specified below. Each document
    | is written using the version key as the filename:
    |
    |     {output_path}/{version-key}.openapi.json
    |
    */

    'output_path' => base_path('openapi'),
    /*
    |--------------------------------------------------------------------------
    | Laravel Document Route
    |--------------------------------------------------------------------------
    |
    | When enabled, the Laravel adapter will register a route that serves the
    | generated OpenAPI JSON document directly from your application. This is
    | useful when you want a stable public endpoint such as `/openapi.json`
    | without committing generated artifacts to your public directory.
    |
    */

    'serve' => [
        /*
        |--------------------------------------------------------------------------
        | Enabled
        |--------------------------------------------------------------------------
        |
        | Enable or disable the HTTP route that serves the OpenAPI document.
        | When disabled, no public document route is registered by the package.
        |
        */

        'enabled' => false,
        /*
        |--------------------------------------------------------------------------
        | Path
        |--------------------------------------------------------------------------
        |
        | The public URI path used to expose the generated document. The path
        | may be provided with or without a leading slash.
        |
        */

        'path' => 'openapi.json',
        /*
        |--------------------------------------------------------------------------
        | Route Name
        |--------------------------------------------------------------------------
        |
        | The name assigned to the generated Laravel route. Set this to null
        | or an empty string if you do not want the route to be named.
        |
        */

        'route_name' => 'openapi.document',
        /*
        |--------------------------------------------------------------------------
        | Version
        |--------------------------------------------------------------------------
        |
        | The configured OpenAPI version key to serve. When null, the route
        | will serve the only configured version if exactly one exists.
        |
        */

        'version' => null,
        /*
        |--------------------------------------------------------------------------
        | Middleware
        |--------------------------------------------------------------------------
        |
        | Middleware applied to the public document route. Use an empty array
        | to expose the document without web or auth middleware.
        |
        */

        'middleware' => ['web'],

        /*
        |--------------------------------------------------------------------------
        | Response Cache
        |--------------------------------------------------------------------------
        |
        | Enable or disable Laravel cache-backed document caching for the
        | served route. When enabled, the generated array payload is cached
        | using the configured store and TTL.
        |
        */

        'cache' => [
            'enabled' => false,
            'store' => null,
            'ttl' => 300,
            'key' => null,
        ],
    ],
    /*
    |--------------------------------------------------------------------------
    | Laravel Scaffold Generation
    |--------------------------------------------------------------------------
    |
    | The optional Laravel scaffold command can generate explicit endpoint
    | specification classes and request-body schema registries from named
    | routes and FormRequest rule definitions.
    |
    */

    'scaffold' => [
        /*
        |--------------------------------------------------------------------------
        | Sync Before Generate
        |--------------------------------------------------------------------------
        |
        | When enabled, the scaffold sync command will run automatically before
        | generating OpenAPI documents. This ensures generated specification
        | classes are up to date before the document is built.
        |
        */

        'sync_before_generate' => false,
        /*
        |--------------------------------------------------------------------------
        | Route Name Prefix
        |--------------------------------------------------------------------------
        |
        | Only routes whose names begin with this prefix will be considered when
        | syncing scaffold classes. Leave this value empty to include all named
        | routes in your application.
        |
        */

        'route_name_prefix' => '',
        /*
        |--------------------------------------------------------------------------
        | Route Name Pattern
        |--------------------------------------------------------------------------
        |
        | A regular expression pattern used to further filter which named routes
        | are included during scaffold synchronisation. When left empty, no
        | pattern filtering is applied beyond the route name prefix above.
        |
        */

        'route_name_pattern' => '',
        /*
        |--------------------------------------------------------------------------
        | Scaffold Output Path
        |--------------------------------------------------------------------------
        |
        | The filesystem directory where generated scaffold classes will be
        | written. This path should reside within your application source tree
        | so that the generated classes are autoloaded by Composer.
        |
        */

        'output_path' => base_path('app/OpenApi/Generated'),
        /*
        |--------------------------------------------------------------------------
        | Base Namespace
        |--------------------------------------------------------------------------
        |
        | The root PHP namespace that will be applied to all classes produced by
        | the scaffold generator. This should correspond to the PSR-4 namespace
        | mapped to the output path in your application's composer.json file.
        |
        */

        'base_namespace' => 'App\\OpenApi\\Generated',
        /*
        |--------------------------------------------------------------------------
        | Endpoint Namespace
        |--------------------------------------------------------------------------
        |
        | The PHP namespace used for generated endpoint specification classes.
        | These classes describe individual API operations and are nested beneath
        | the base namespace defined above.
        |
        */

        'endpoint_namespace' => 'App\\OpenApi\\Generated\\Endpoints',
        /*
        |--------------------------------------------------------------------------
        | Endpoint Registry Class
        |--------------------------------------------------------------------------
        |
        | The fully-qualified class name of the generated registry that collects
        | all endpoint specification classes. The OpenAPI generator resolves this
        | class to discover every endpoint included in the published document.
        |
        */

        'endpoint_registry_class' => 'App\\OpenApi\\Generated\\GeneratedOpenApiEndpointRegistry',
        /*
        |--------------------------------------------------------------------------
        | Schema Registry Class
        |--------------------------------------------------------------------------
        |
        | The fully-qualified class name of the generated registry that collects
        | all request-body schema definitions. The OpenAPI generator resolves
        | this class when building the components/schemas section of the document.
        |
        */

        'schema_registry_class' => 'App\\OpenApi\\Generated\\GeneratedOpenApiSchemaRegistry',
        /*
        |--------------------------------------------------------------------------
        | Request Content Type
        |--------------------------------------------------------------------------
        |
        | The default MIME type used for request bodies in generated endpoint
        | specifications. This value is applied when no explicit content type is
        | declared on the corresponding FormRequest class.
        |
        */

        'request_content_type' => 'application/json',
    ],
];

// ~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~ //
// Here endeth thy configuration, noble developer!                            //
// Beyond: code so wretched, even wyrms learned the scribing arts.            //
// Forsooth, they but penned "// TODO: remedy ere long"                       //
// Three realms have fallen since...                                          //
// ~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~ //
//                                                  .~))>>                    //
//                                                 .~)>>                      //
//                                               .~))))>>>                    //
//                                             .~))>>             ___         //
//                                           .~))>>)))>>      .-~))>>         //
//                                         .~)))))>>       .-~))>>)>          //
//                                       .~)))>>))))>>  .-~)>>)>              //
//                   )                 .~))>>))))>>  .-~)))))>>)>             //
//                ( )@@*)             //)>))))))  .-~))))>>)>                 //
//              ).@(@@               //))>>))) .-~))>>)))))>>)>               //
//            (( @.@).              //))))) .-~)>>)))))>>)>                   //
//          ))  )@@*.@@ )          //)>))) //))))))>>))))>>)>                 //
//       ((  ((@@@.@@             |/))))) //)))))>>)))>>)>                    //
//      )) @@*. )@@ )   (\_(\-\b  |))>)) //)))>>)))))))>>)>                   //
//    (( @@@(.@(@ .    _/`-`  ~|b |>))) //)>>)))))))>>)>                      //
//     )* @@@ )@*     (@)  (@) /\b|))) //))))))>>))))>>                       //
//   (( @. )@( @ .   _/  /    /  \b)) //))>>)))))>>>_._                       //
//    )@@ (@@*)@@.  (6///6)- / ^  \b)//))))))>>))))>>   ~~-.                   //
// ( @jgs@@. @@@.*@_ VvvvvV//  ^  \b/)>>))))>>      _.     `bb                //
//  ((@@ @@@*.(@@ . - | o |' \ (  ^   \b)))>>        .'       b`,             //
//   ((@@).*@@ )@ )   \^^^/  ((   ^  ~)_        \  /           b `,           //
//     (@@. (@@ ).     `-'   (((   ^    `\ \ \ \ \|             b  `.         //
//       (*.@*              / ((((        \| | |  \       .       b `.        //
//                         / / (((((  \    \ /  _.-~\     Y,      b  ;        //
//                        / / / (((((( \    \.-~   _.`" _.-~`,    b  ;        //
//                       /   /   `(((((()    )    (((((~      `,  b  ;        //
//                     _/  _/      `"""/   /'                  ; b   ;        //
//                 _.-~_.-~           /  /'                _.'~bb _.'         //
//               ((((~~              / /'              _.'~bb.--~             //
//                                  ((((          __.-~bb.-~                  //
//                                              .'  b .~~                     //
//                                              :bb ,'                        //
//                                              ~~~~                          //
// ~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~ //
