# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Added
- Standalone OpenAPI document builder with explicit specification classes.
- JSON:API response and schema helpers.
- Validation for duplicate operation IDs and unresolved component references.
- Generic top-level and component fragment merging to preserve arbitrary OpenAPI
  3.1 structures, including non-schema components, callbacks, and webhooks.
- First-class typed builders for external docs, tags, request bodies, examples,
  links, callbacks, operations, typed references, and webhook registration.
- First-class typed builders for info/contact/license, servers and server
  variables, media encodings, richer parameters and headers, and OAuth/OpenID
  security scheme definitions.
- First-class typed path item builders for callbacks and webhooks plus broader
  schema vocabulary helpers for validation constraints and OpenAPI 3.1-style
  nullable object graphs.
- First-class typed XML and discriminator builders plus richer extension hooks
  for examples, links, request bodies, and responses.
- Longer-tail JSON Schema/OpenAPI 3.1 builder support for `not`,
  `prefixItems`, `contains`, dependent schemas, content encoding/media type,
  property naming rules, and unevaluated item/property constraints.
