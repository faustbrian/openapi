[![GitHub Workflow Status][ico-tests]][link-tests]
[![Latest Version on Packagist][ico-version]][link-packagist]
[![Software License][ico-license]](LICENSE.md)
[![Total Downloads][ico-downloads]][link-downloads]

------

# OpenApi

Standalone OpenAPI 3.1 document builder for explicit PHP specifications,
with optional Laravel route binding and Artisan generation support.

## Requirements

> **Requires [PHP 8.5+](https://php.net/releases/)**

## Installation

```bash
composer require cline/openapi
```

Optional Laravel integration:

```bash
composer require laravel/framework
```

## Features

- **Contract-first authoring**: Define documents explicitly in PHP instead of
  relying on inferred annotations or reflection-heavy generation
- **Standalone core**: No Laravel or framework dependency
- **Optional Laravel adapter**: Bind endpoint specs to named Laravel routes,
  validate controller request handlers, scaffold explicit endpoint classes
  from real routes, and generate documents with `php artisan openapi:generate`
- **Versioned documents**: Build one explicit OpenAPI document per API version
- **Typed builders**: Use fluent builders for info, servers, operations,
  parameters, schemas, callbacks, links, request bodies, responses, and more
- **Reusable components**: Register schemas, parameters, request bodies,
  responses, callbacks, examples, and links as named components
- **Reusable resource contracts**: Define model-like API shapes once and emit
  related collection or JSON:API wrapper schemas from a single resource spec
- **Common API helpers**: Build pagination, relationship, and filter or sort
  parameter contracts from dedicated helpers instead of ad-hoc arrays
- **JSON:API helpers**: Generate JSON:API collection contracts without coupling
  the core package to a framework
- **Escape hatches**: Use `merge(...)`, `component(...)`, and `extension(...)`
  when you need unusual OpenAPI shapes
- **Built-in validation**: Detect duplicate `operationId` values and unresolved
  component references during generation, plus structural document drift like
  missing responses, invalid paths, and missing path parameters

## Documentation

- [DOCS.md](DOCS.md) - Full in-depth usage guide
- Includes standalone usage and optional Laravel integration
- Includes the explicit Laravel scaffold workflow for large APIs

## Change log

Please see [CHANGELOG](CHANGELOG.md) for more information on what has changed
recently.

## Contributing

Please see [CONTRIBUTING](CONTRIBUTING.md) and [CODE_OF_CONDUCT](CODE_OF_CONDUCT.md)
for details.

## Security

If you discover any security related issues, please use the [GitHub security
reporting form][link-security] rather than the issue queue.

## Credits

- [Brian Faust][link-maintainer]
- [All Contributors][link-contributors]

## License

The MIT License. Please see [License File](LICENSE.md) for more information.

[ico-tests]: https://github.com/faustbrian/openapi/actions/workflows/quality-assurance.yaml/badge.svg
[ico-version]: https://img.shields.io/packagist/v/cline/openapi.svg
[ico-license]: https://img.shields.io/badge/License-MIT-green.svg
[ico-downloads]: https://img.shields.io/packagist/dt/cline/openapi.svg

[link-tests]: https://github.com/faustbrian/openapi/actions
[link-packagist]: https://packagist.org/packages/cline/openapi
[link-downloads]: https://packagist.org/packages/cline/openapi
[link-security]: https://github.com/faustbrian/openapi/security
[link-maintainer]: https://github.com/faustbrian
[link-contributors]: ../../contributors
