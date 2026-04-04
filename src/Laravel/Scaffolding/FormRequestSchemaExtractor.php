<?php declare(strict_types=1);

namespace Cline\OpenApi\Laravel\Scaffolding;

use Illuminate\Foundation\Http\FormRequest;
use ReflectionClass;

use const PREG_SET_ORDER;

use function array_filter;
use function array_map;
use function array_replace;
use function array_shift;
use function array_unique;
use function array_values;
use function class_basename;
use function explode;
use function file_get_contents;
use function implode;
use function in_array;
use function is_array;
use function is_string;
use function mb_strtolower;
use function mb_substr;
use function mb_trim;
use function method_exists;
use function preg_match_all;
use function preg_replace;
use function str_replace;
use function str_starts_with;
use function ucfirst;

/**
 * Extracts OpenAPI schema and query parameter definitions from a Laravel FormRequest class.
 *
 * Instantiates the FormRequest without constructor arguments and calls `rules()` to obtain
 * the validation rule set. Rules are parsed heuristically to determine JSON Schema types,
 * formats, and constraints. Fields that are bound to route parameters via
 * `$this->route('param')` in the rules array are excluded from the schema since they are
 * documented as path parameters instead.
 *
 * Type mapping from Laravel validation rules to JSON Schema:
 * - `array` → `type: array, items: {type: string}`
 * - `boolean` → `type: boolean`
 * - `integer` → `type: integer`
 * - `numeric` → `type: number`
 * - `email` → `type: string, format: email`
 * - `uuid` → `type: string, format: uuid`
 * - `date` → `type: string, format: date`
 * - `url` → `type: string, format: uri`
 * - `min:N` → `minimum`/`minItems`/`minLength` depending on type
 * - `max:N` → `maximum`/`maxItems`/`maxLength` depending on type
 * - `in:a,b,c` → `enum: [a, b, c]`
 * - `nullable` → `nullable: true`
 * - Everything else defaults to `type: string`
 */
final class FormRequestSchemaExtractor
{
    /**
     * Extract query parameter definitions from a GET/DELETE FormRequest.
     *
     * Each top-level rule field becomes an OpenAPI query parameter. Dot-notation fields
     * are serialized using bracket notation (e.g. `filter.name` becomes `filter[name]`).
     * Fields bound to route parameters are excluded automatically.
     *
     * @param  class-string<FormRequest>  $requestHandler FormRequest class to introspect.
     * @return list<array<string, mixed>> List of OpenAPI parameter objects.
     */
    public function queryParameters(string $requestHandler): array
    {
        $rules = $this->requestRules($requestHandler);
        $excludedFields = $this->routeRuleAliases($requestHandler);
        $parameters = [];

        foreach ($rules as $field => $ruleSet) {
            if (in_array($field, $excludedFields, true)) {
                continue;
            }

            $parameters[] = [
                'name' => $this->queryParameterName($field),
                'in' => 'query',
                'required' => $this->isRequired($ruleSet),
                'description' => $this->headline(str_replace(['.', '_'], ' ', $field)).'.',
                'schema' => $this->fieldSchema($ruleSet),
            ];
        }

        return $parameters;
    }

    /**
     * Extract a named JSON Schema object definition from a POST/PUT/PATCH FormRequest.
     *
     * The schema name is derived from the class basename with `'Body'` appended
     * (e.g. `CreateCustomerRequest` → `'CreateCustomerRequestBody'`). Nested dot-notation
     * rules are expanded into nested object/array schemas. Route parameter fields are excluded.
     *
     * @param class-string<FormRequest> $requestHandler FormRequest class to introspect.
     * @return array{
     *     name: string,
     *     definition: array<string, mixed>
     * } The schema name and its JSON Schema object definition.
     */
    public function extract(string $requestHandler): array
    {
        $rules = $this->requestRules($requestHandler);
        $excludedFields = $this->routeRuleAliases($requestHandler);

        return [
            'name' => class_basename($requestHandler).'Body',
            'definition' => $this->objectSchema($rules, $excludedFields),
        ];
    }

    /**
     * @param  class-string<FormRequest>  $requestHandler
     * @return array<string, list<mixed>>
     */
    private function requestRules(string $requestHandler): array
    {
        /** @var FormRequest $request */
        $request = new $requestHandler();

        if (!method_exists($request, 'rules')) {
            return [];
        }

        /** @var mixed $rules */
        $rules = $request->rules();

        if (!is_array($rules)) {
            return [];
        }

        $normalizedRules = [];

        foreach ($rules as $field => $ruleSet) {
            if (!is_string($field)) {
                continue;
            }

            if (is_string($ruleSet)) {
                $normalizedRules[$field] = explode('|', $ruleSet);

                continue;
            }

            if (!is_array($ruleSet)) {
                continue;
            }

            $normalizedRules[$field] = array_values($ruleSet);
        }

        return $normalizedRules;
    }

    /**
     * @param  class-string<FormRequest> $requestHandler
     * @return list<string>
     */
    private function routeRuleAliases(string $requestHandler): array
    {
        $reflection = new ReflectionClass($requestHandler);
        $fileName = $reflection->getFileName();
        $source = is_string($fileName) ? file_get_contents($fileName) : false;

        if (!is_string($source) || $source === '') {
            return [];
        }

        preg_match_all("/'([^']+)'\\s*=>\\s*\\\$this->route\\('([^']+)'\\)/", $source, $matches, PREG_SET_ORDER);

        return array_values(array_unique(array_map(
            static fn (array $match): string => $match[1],
            $matches,
        )));
    }

    /**
     * @param  array<string, list<mixed>> $rules
     * @param  list<string>               $excludedFields
     * @return array<string, mixed>
     */
    private function objectSchema(array $rules, array $excludedFields): array
    {
        $schema = [
            'type' => 'object',
            'properties' => [],
        ];

        foreach ($rules as $field => $ruleSet) {
            if (in_array($field, $excludedFields, true)) {
                continue;
            }

            $this->applyFieldToSchema(
                $schema,
                explode('.', $field),
                $this->fieldSchema($ruleSet),
                $this->isRequired($ruleSet),
            );
        }

        return $schema;
    }

    /**
     * @param array<string, mixed> $schema
     * @param list<string>         $segments
     * @param array<string, mixed> $fieldSchema
     */
    private function applyFieldToSchema(array &$schema, array $segments, array $fieldSchema, bool $required): void
    {
        $segment = array_shift($segments);

        if (!is_string($segment)) {
            return;
        }

        if ($segment === '*') {
            $schema['type'] = 'array';
            $items = $schema['items'] ?? [];

            if (!is_array($items)) {
                $items = [];
            }

            if ($segments === []) {
                $schema['items'] = $fieldSchema;

                return;
            }

            if ($items === []) {
                $items = [
                    'type' => 'object',
                    'properties' => [],
                ];
            }

            /** @var array<string, mixed> $items */
            $this->applyFieldToSchema($items, $segments, $fieldSchema, $required);
            $schema['items'] = $items;

            return;
        }

        $schema['type'] = 'object';
        $properties = $schema['properties'] ?? [];

        if (!is_array($properties)) {
            $properties = [];
        }

        $property = $properties[$segment] ?? [];

        if (!is_array($property)) {
            $property = [];
        }

        if ($segments === []) {
            $property = array_replace($property, $fieldSchema);
        } else {
            if ($property === []) {
                $property = [
                    'type' => 'object',
                    'properties' => [],
                ];
            }

            /** @var array<string, mixed> $property */
            $this->applyFieldToSchema($property, $segments, $fieldSchema, $required);
        }

        $properties[$segment] = $property;
        $schema['properties'] = $properties;

        if (!$required) {
            return;
        }

        $requiredProperties = $schema['required'] ?? [];

        if (!is_array($requiredProperties)) {
            $requiredProperties = [];
        }

        if (!in_array($segment, $requiredProperties, true)) {
            $requiredProperties[] = $segment;
        }

        $schema['required'] = $requiredProperties;
    }

    /**
     * @param  list<mixed>          $ruleSet
     * @return array<string, mixed>
     */
    private function fieldSchema(array $ruleSet): array
    {
        $schema = ['type' => 'string'];

        if ($this->hasRule($ruleSet, 'array')) {
            $schema = [
                'type' => 'array',
                'items' => ['type' => 'string'],
            ];
        } elseif ($this->hasRule($ruleSet, 'boolean')) {
            $schema['type'] = 'boolean';
        } elseif ($this->hasRule($ruleSet, 'integer')) {
            $schema['type'] = 'integer';
        } elseif ($this->hasRule($ruleSet, 'numeric')) {
            $schema['type'] = 'number';
        }

        if ($schema['type'] === 'string' && $this->hasRule($ruleSet, 'email')) {
            $schema['format'] = 'email';
        }

        if ($schema['type'] === 'string' && $this->hasRule($ruleSet, 'uuid')) {
            $schema['format'] = 'uuid';
        }

        if ($schema['type'] === 'string' && $this->hasRule($ruleSet, 'date')) {
            $schema['format'] = 'date';
        }

        if ($schema['type'] === 'string' && $this->hasRule($ruleSet, 'url')) {
            $schema['format'] = 'uri';
        }

        foreach ($ruleSet as $rule) {
            if (!is_string($rule)) {
                continue;
            }

            if (str_starts_with($rule, 'min:')) {
                $value = (int) mb_substr($rule, 4);

                if (in_array($schema['type'], ['integer', 'number'], true)) {
                    $schema['minimum'] = $value;
                } elseif ($schema['type'] === 'array') {
                    $schema['minItems'] = $value;
                } else {
                    $schema['minLength'] = $value;
                }
            }

            if (str_starts_with($rule, 'max:')) {
                $value = (int) mb_substr($rule, 4);

                if (in_array($schema['type'], ['integer', 'number'], true)) {
                    $schema['maximum'] = $value;
                } elseif ($schema['type'] === 'array') {
                    $schema['maxItems'] = $value;
                } else {
                    $schema['maxLength'] = $value;
                }
            }

            if (!str_starts_with($rule, 'in:')) {
                continue;
            }

            $schema['enum'] = array_values(array_filter(
                explode(',', mb_substr($rule, 3)),
                static fn (string $value): bool => $value !== '',
            ));
        }

        if ($this->hasRule($ruleSet, 'nullable')) {
            $schema['nullable'] = true;
        }

        return $schema;
    }

    /**
     * @param list<mixed> $ruleSet
     */
    private function hasRule(array $ruleSet, string $ruleName): bool
    {
        foreach ($ruleSet as $rule) {
            if (!is_string($rule)) {
                continue;
            }

            if ($rule === $ruleName || str_starts_with($rule, $ruleName.':')) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param list<mixed> $ruleSet
     */
    private function isRequired(array $ruleSet): bool
    {
        return $this->hasRule($ruleSet, 'required');
    }

    private function queryParameterName(string $field): string
    {
        $segments = explode('.', $field);
        $name = array_shift($segments);

        foreach ($segments as $segment) {
            $name .= '['.$segment.']';
        }

        return $name;
    }

    private function headline(string $value): string
    {
        $normalized = preg_replace('/[_\-.]+/', ' ', $value) ?? $value;
        $normalized = preg_replace('/\s+/', ' ', mb_trim($normalized)) ?? mb_trim($normalized);

        if ($normalized === '') {
            return '';
        }

        $words = explode(' ', mb_strtolower($normalized));
        $words = array_map(ucfirst(...), $words);

        return implode(' ', $words);
    }
}
