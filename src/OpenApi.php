<?php declare(strict_types=1);

namespace Cline\OpenApi;

use Cline\OpenApi\Builders\CallbackBuilder;
use Cline\OpenApi\Builders\ContactBuilder;
use Cline\OpenApi\Builders\DiscriminatorBuilder;
use Cline\OpenApi\Builders\EncodingBuilder;
use Cline\OpenApi\Builders\ExampleBuilder;
use Cline\OpenApi\Builders\ExternalDocsBuilder;
use Cline\OpenApi\Builders\HeaderBuilder;
use Cline\OpenApi\Builders\InfoBuilder;
use Cline\OpenApi\Builders\LicenseBuilder;
use Cline\OpenApi\Builders\LinkBuilder;
use Cline\OpenApi\Builders\MediaTypeBuilder;
use Cline\OpenApi\Builders\OAuthFlowBuilder;
use Cline\OpenApi\Builders\OAuthFlowsBuilder;
use Cline\OpenApi\Builders\OperationBuilder;
use Cline\OpenApi\Builders\ParameterBuilder;
use Cline\OpenApi\Builders\PathItemBuilder;
use Cline\OpenApi\Builders\RequestBodyBuilder;
use Cline\OpenApi\Builders\ResponseBuilder;
use Cline\OpenApi\Builders\SchemaBuilder;
use Cline\OpenApi\Builders\SecurityRequirementBuilder;
use Cline\OpenApi\Builders\SecuritySchemeBuilder;
use Cline\OpenApi\Builders\ServerBuilder;
use Cline\OpenApi\Builders\ServerVariableBuilder;
use Cline\OpenApi\Builders\TagBuilder;
use Cline\OpenApi\Builders\XmlBuilder;
use Cline\OpenApi\Enums\ParameterLocation;
use Cline\OpenApi\Enums\SecuritySchemeType;
use Cline\OpenApi\JsonApi\JsonApiBuilder;
use Cline\OpenApi\Support\Reference;

/**
 * Static factory facade providing entry points to every OpenAPI builder.
 *
 * All builder and generator instances are created through this class, giving consumers
 * a single, discoverable API surface for constructing OpenAPI documents. Each method
 * returns a fluent builder whose terminal call contributes its output to the document
 * being assembled by the `Generator`.
 *
 * ```php
 * $document = OpenApi::generator()->generate(MyApiVersion::class);
 * ```
 */
final class OpenApi
{
    /**
     * Create a new document generator instance.
     *
     * The generator accepts an `ApiVersionSpecificationInterface` (or its class name) and
     * produces a fully-resolved `Document` value object ready for serialisation.
     *
     * @return Generator
     */
    public static function generator(): Generator
    {
        return new Generator();
    }

    /**
     * Create a new Schema Object builder.
     *
     * @return SchemaBuilder
     */
    public static function schema(): SchemaBuilder
    {
        return SchemaBuilder::make();
    }

    /**
     * Create a new Response Object builder.
     *
     * @param string $description A short, human-readable description of the response.
     * @return ResponseBuilder
     */
    public static function response(string $description): ResponseBuilder
    {
        return new ResponseBuilder($description);
    }

    /**
     * Create a new Info Object builder.
     *
     * @return InfoBuilder
     */
    public static function info(): InfoBuilder
    {
        return new InfoBuilder();
    }

    /**
     * Create a new Contact Object builder.
     *
     * @return ContactBuilder
     */
    public static function contact(): ContactBuilder
    {
        return new ContactBuilder();
    }

    /**
     * Create a new License Object builder.
     *
     * @return LicenseBuilder
     */
    public static function license(): LicenseBuilder
    {
        return new LicenseBuilder();
    }

    /**
     * Create a `$ref` pointer to a named component in the document's components object.
     *
     * @param string $name          Name of the component as registered under `componentType`.
     * @param string $componentType The components sub-object that owns the component.
     *                              Defaults to `'schemas'`.
     * @return Reference
     */
    public static function ref(string $name, string $componentType = 'schemas'): Reference
    {
        return new Reference($name, $componentType);
    }

    /**
     * Create a new Header Object builder.
     *
     * @param SchemaBuilder $schema The schema describing the header's value type and constraints.
     * @return HeaderBuilder
     */
    public static function header(SchemaBuilder $schema): HeaderBuilder
    {
        return new HeaderBuilder($schema);
    }

    /**
     * Create a new Discriminator Object builder.
     *
     * @param string $propertyName The name of the property used to discriminate between schemas
     *                             in a `oneOf`, `anyOf`, or `allOf` composition.
     * @return DiscriminatorBuilder
     */
    public static function discriminator(string $propertyName): DiscriminatorBuilder
    {
        return new DiscriminatorBuilder($propertyName);
    }

    /**
     * Create a new Security Scheme Object builder.
     *
     * @param SecuritySchemeType $type The type of the security scheme (e.g. `http`, `apiKey`, `oauth2`).
     * @return SecuritySchemeBuilder
     */
    public static function securityScheme(SecuritySchemeType $type): SecuritySchemeBuilder
    {
        return new SecuritySchemeBuilder($type);
    }

    /**
     * Create a new JSON:API document builder.
     *
     * @return JsonApiBuilder
     */
    public static function jsonApi(): JsonApiBuilder
    {
        return new JsonApiBuilder();
    }

    /**
     * Create a new External Documentation Object builder.
     *
     * @param string $description A description of the target external documentation.
     * @param string $url         The URL pointing to the external documentation resource.
     * @return ExternalDocsBuilder
     */
    public static function externalDocs(string $description, string $url): ExternalDocsBuilder
    {
        return new ExternalDocsBuilder($description, $url);
    }

    /**
     * Create a new Tag Object builder.
     *
     * @param string $name The name of the tag used to group operations in the document.
     * @return TagBuilder
     */
    public static function tag(string $name): TagBuilder
    {
        return new TagBuilder($name);
    }

    /**
     * Create a new Request Body Object builder.
     *
     * @return RequestBodyBuilder
     */
    public static function requestBody(): RequestBodyBuilder
    {
        return new RequestBodyBuilder();
    }

    /**
     * Create a new Example Object builder.
     *
     * @return ExampleBuilder
     */
    public static function example(): ExampleBuilder
    {
        return new ExampleBuilder();
    }

    /**
     * Create a new Link Object builder.
     *
     * @return LinkBuilder
     */
    public static function link(): LinkBuilder
    {
        return new LinkBuilder();
    }

    /**
     * Create a new Callback Object builder.
     *
     * @return CallbackBuilder
     */
    public static function callback(): CallbackBuilder
    {
        return new CallbackBuilder();
    }

    /**
     * Create a new Operation Object builder.
     *
     * @return OperationBuilder
     */
    public static function operation(): OperationBuilder
    {
        return new OperationBuilder();
    }

    /**
     * Create a new Parameter Object builder.
     *
     * @param string            $name     The name of the parameter as it appears in the request.
     * @param ParameterLocation $location Where the parameter is transmitted (path, query, header, or cookie).
     * @return ParameterBuilder
     */
    public static function parameter(string $name, ParameterLocation $location): ParameterBuilder
    {
        return new ParameterBuilder($name, $location);
    }

    /**
     * Create a new Path Item Object builder.
     *
     * @return PathItemBuilder
     */
    public static function pathItem(): PathItemBuilder
    {
        return new PathItemBuilder();
    }

    /**
     * Create a new Media Type Object builder.
     *
     * @return MediaTypeBuilder
     */
    public static function mediaType(): MediaTypeBuilder
    {
        return new MediaTypeBuilder();
    }

    /**
     * Create a new XML Object builder.
     *
     * @return XmlBuilder
     */
    public static function xml(): XmlBuilder
    {
        return new XmlBuilder();
    }

    /**
     * Create a new Encoding Object builder.
     *
     * @return EncodingBuilder
     */
    public static function encoding(): EncodingBuilder
    {
        return new EncodingBuilder();
    }

    /**
     * Create a new Security Requirement Object builder.
     *
     * @param string       $name   The name of the security scheme as declared in `components.securitySchemes`.
     * @param list<string> $scopes Required OAuth 2.0 scopes for this security requirement. Pass an empty
     *                             array for non-OAuth schemes such as HTTP bearer or API key.
     * @return SecurityRequirementBuilder
     */
    public static function securityRequirement(string $name, array $scopes = []): SecurityRequirementBuilder
    {
        return new SecurityRequirementBuilder($name, $scopes);
    }

    /**
     * Create a new OAuth Flow Object builder.
     *
     * @return OAuthFlowBuilder
     */
    public static function oauthFlow(): OAuthFlowBuilder
    {
        return new OAuthFlowBuilder();
    }

    /**
     * Create a new OAuth Flows Object builder.
     *
     * @return OAuthFlowsBuilder
     */
    public static function oauthFlows(): OAuthFlowsBuilder
    {
        return new OAuthFlowsBuilder();
    }

    /**
     * Create a new Server Object builder.
     *
     * @return ServerBuilder
     */
    public static function server(): ServerBuilder
    {
        return new ServerBuilder();
    }

    /**
     * Create a new Server Variable Object builder.
     *
     * @return ServerVariableBuilder
     */
    public static function serverVariable(): ServerVariableBuilder
    {
        return new ServerVariableBuilder();
    }
}
