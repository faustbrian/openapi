<?php declare(strict_types=1);

namespace Cline\OpenApi\Enums;

/**
 * Enumeration of OpenAPI parameter locations.
 *
 * Identifies where in the HTTP request a parameter is transmitted.
 * Used by {@see \Cline\OpenApi\Builders\ParameterBuilder} to populate
 * the `in` field and to automatically mark path parameters as required.
 *
 * @see https://spec.openapis.org/oas/v3.1.0#parameter-locations
 */
enum ParameterLocation: string
{
    /** Appended to the URL as a query string (e.g. `?page=1`). */
    case Query = 'query';

    /** Transmitted as an HTTP request header. */
    case Header = 'header';

    /** Embedded in the URL path template (e.g. `/customers/{id}`). Always required. */
    case Path = 'path';

    /** Transmitted as an HTTP cookie. */
    case Cookie = 'cookie';
}
