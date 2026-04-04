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

final class OpenApi
{
    public static function generator(): Generator
    {
        return new Generator();
    }

    public static function schema(): SchemaBuilder
    {
        return SchemaBuilder::make();
    }

    public static function response(string $description): ResponseBuilder
    {
        return new ResponseBuilder($description);
    }

    public static function info(): InfoBuilder
    {
        return new InfoBuilder();
    }

    public static function contact(): ContactBuilder
    {
        return new ContactBuilder();
    }

    public static function license(): LicenseBuilder
    {
        return new LicenseBuilder();
    }

    public static function ref(string $name, string $componentType = 'schemas'): Reference
    {
        return new Reference($name, $componentType);
    }

    public static function header(SchemaBuilder $schema): HeaderBuilder
    {
        return new HeaderBuilder($schema);
    }

    public static function discriminator(string $propertyName): DiscriminatorBuilder
    {
        return new DiscriminatorBuilder($propertyName);
    }

    public static function securityScheme(SecuritySchemeType $type): SecuritySchemeBuilder
    {
        return new SecuritySchemeBuilder($type);
    }

    public static function jsonApi(): JsonApiBuilder
    {
        return new JsonApiBuilder();
    }

    public static function externalDocs(string $description, string $url): ExternalDocsBuilder
    {
        return new ExternalDocsBuilder($description, $url);
    }

    public static function tag(string $name): TagBuilder
    {
        return new TagBuilder($name);
    }

    public static function requestBody(): RequestBodyBuilder
    {
        return new RequestBodyBuilder();
    }

    public static function example(): ExampleBuilder
    {
        return new ExampleBuilder();
    }

    public static function link(): LinkBuilder
    {
        return new LinkBuilder();
    }

    public static function callback(): CallbackBuilder
    {
        return new CallbackBuilder();
    }

    public static function operation(): OperationBuilder
    {
        return new OperationBuilder();
    }

    public static function parameter(string $name, ParameterLocation $location): ParameterBuilder
    {
        return new ParameterBuilder($name, $location);
    }

    public static function pathItem(): PathItemBuilder
    {
        return new PathItemBuilder();
    }

    public static function mediaType(): MediaTypeBuilder
    {
        return new MediaTypeBuilder();
    }

    public static function xml(): XmlBuilder
    {
        return new XmlBuilder();
    }

    public static function encoding(): EncodingBuilder
    {
        return new EncodingBuilder();
    }

    /**
     * @param list<string> $scopes
     */
    public static function securityRequirement(string $name, array $scopes = []): SecurityRequirementBuilder
    {
        return new SecurityRequirementBuilder($name, $scopes);
    }

    public static function oauthFlow(): OAuthFlowBuilder
    {
        return new OAuthFlowBuilder();
    }

    public static function oauthFlows(): OAuthFlowsBuilder
    {
        return new OAuthFlowsBuilder();
    }

    public static function server(): ServerBuilder
    {
        return new ServerBuilder();
    }

    public static function serverVariable(): ServerVariableBuilder
    {
        return new ServerVariableBuilder();
    }
}
