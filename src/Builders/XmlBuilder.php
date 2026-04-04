<?php declare(strict_types=1);

namespace Cline\OpenApi\Builders;

/**
 * Fluent builder for an OpenAPI XML Object.
 *
 * Provides XML-specific metadata for a schema property, controlling how the
 * value is serialized to and from XML. Attached to a schema via
 * {@see SchemaBuilder::xml()}.
 *
 * ```php
 * $schema = OpenApi::schema()->string()->xml(
 *     OpenApi::xml()->name('customerName')->attribute()
 * );
 * ```
 *
 * @see https://spec.openapis.org/oas/v3.1.0#xml-object
 */
final class XmlBuilder
{
    /**
     * Accumulated XML metadata fields.
     *
     * @var array<string, mixed>
     */
    private array $xml = [];

    /**
     * Set the XML element or attribute name that replaces the schema property name.
     *
     * @param string $name Replacement XML name for the property.
     * @return self
     */
    public function name(string $name): self
    {
        $this->xml['name'] = $name;

        return $this;
    }

    /**
     * Set the XML namespace URI for the element.
     *
     * @param string $namespace Absolute URI identifying the XML namespace.
     * @return self
     */
    public function namespace(string $namespace): self
    {
        $this->xml['namespace'] = $namespace;

        return $this;
    }

    /**
     * Set the XML namespace prefix.
     *
     * @param string $prefix Namespace prefix used in the XML element name.
     * @return self
     */
    public function prefix(string $prefix): self
    {
        $this->xml['prefix'] = $prefix;

        return $this;
    }

    /**
     * Indicate that the property should be serialized as an XML attribute rather than an element.
     *
     * @param bool $attribute Pass `false` to explicitly serialize as an element.
     * @return self
     */
    public function attribute(bool $attribute = true): self
    {
        $this->xml['attribute'] = $attribute;

        return $this;
    }

    /**
     * Wrap array items in an outer XML element named after the property.
     *
     * Only applicable for array properties. When `true`, the array items are
     * wrapped in a container element bearing the property name (or the overridden `name`).
     *
     * @param bool $wrapped Pass `false` to omit the wrapping element.
     * @return self
     */
    public function wrapped(bool $wrapped = true): self
    {
        $this->xml['wrapped'] = $wrapped;

        return $this;
    }

    /**
     * Serialize the XML object to the array structure expected by the OpenAPI specification.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->xml;
    }
}
