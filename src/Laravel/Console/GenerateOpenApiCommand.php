<?php declare(strict_types=1);

namespace Cline\OpenApi\Laravel\Console;

use Cline\OpenApi\Contracts\ApiVersionSpecificationInterface;
use Cline\OpenApi\Laravel\OpenApiGenerator;
use Cline\OpenApi\Laravel\Scaffolding\RouteEndpointScaffolder;
use Illuminate\Console\Command;
use Override;

use function base_path;
use function config;
use function dirname;
use function file_put_contents;
use function is_a;
use function is_array;
use function is_dir;
use function is_string;
use function mb_rtrim;
use function mkdir;
use function sprintf;

/**
 * Artisan command that generates OpenAPI JSON documents for configured API versions.
 *
 * Reads version specifications from `config/openapi.php` under the `versions` key.
 * When a specific version is supplied it generates only that document; otherwise all
 * configured versions are generated. Documents are written to the configured output path
 * (default: `<base_path>/openapi/{version}.openapi.json`).
 *
 * Pass `--sync` or set `openapi.scaffold.sync_before_generate` to `true` in config to
 * refresh the scaffolded endpoint classes from the route table before generation.
 *
 * Usage:
 * ```
 * php artisan openapi:generate
 * php artisan openapi:generate v1
 * php artisan openapi:generate v1 --output=/path/to/v1.json
 * php artisan openapi:generate --sync
 * ```
 */
final class GenerateOpenApiCommand extends Command
{
    #[Override()]
    protected $signature = 'openapi:generate
        {version? : Configured version key to generate}
        {--output= : Explicit output file path}
        {--sync : Refresh configured Laravel scaffold before generation}';

    #[Override()]
    protected $description = 'Generate OpenAPI documents from registered specification classes.';

    /**
     * Create the command with required services injected.
     *
     * @param OpenApiGenerator       $generator  The Laravel-aware document generator with route binding.
     * @param RouteEndpointScaffolder $scaffolder Scaffolder used when `--sync` is requested.
     */
    public function __construct(
        private readonly OpenApiGenerator $generator,
        private readonly RouteEndpointScaffolder $scaffolder,
    ) {
        parent::__construct();
    }

    /**
     * Execute the command.
     *
     * @return int `Command::SUCCESS` on success, `Command::FAILURE` when no versions are configured
     *             or an unknown version key is specified.
     */
    public function handle(): int
    {
        if ($this->shouldSyncScaffold()) {
            $generated = $this->scaffolder->generate();
            $this->line(sprintf(
                'Refreshed OpenAPI scaffold: %d endpoints, %d request schemas.',
                $generated['endpoint_count'],
                $generated['schema_count'],
            ));
        }

        $configuredVersions = config('openapi.versions', []);

        if (!is_array($configuredVersions) || $configuredVersions === []) {
            $this->error('No OpenAPI versions are configured.');

            return self::FAILURE;
        }

        $selectedVersion = $this->argument('version');
        $outputOption = $this->option('output');

        if (is_string($selectedVersion)) {
            $specification = $configuredVersions[$selectedVersion] ?? null;

            if (!is_string($specification) || !is_a($specification, ApiVersionSpecificationInterface::class, true)) {
                $this->error(sprintf('OpenAPI version [%s] is not configured.', $selectedVersion));

                return self::FAILURE;
            }

            $document = $this->generator->generate($specification);
            $path = is_string($outputOption) && $outputOption !== ''
                ? $outputOption
                : $this->defaultOutputPath($selectedVersion);

            $this->writeDocument($path, $document->toJson());
            $this->info(sprintf('Generated OpenAPI document [%s] at [%s].', $selectedVersion, $path));

            return self::SUCCESS;
        }

        $generatedCount = 0;

        foreach ($configuredVersions as $name => $specification) {
            if (!is_string($name)) {
                continue;
            }

            if (!is_string($specification)) {
                continue;
            }

            if (!is_a($specification, ApiVersionSpecificationInterface::class, true)) {
                continue;
            }

            $document = $this->generator->generate($specification);
            $path = $this->defaultOutputPath($name);
            $this->writeDocument($path, $document->toJson());
            $this->line(sprintf('Generated [%s] at [%s]', $name, $path));
            ++$generatedCount;
        }

        $this->info('Generated '.$generatedCount.' OpenAPI document(s).');

        return self::SUCCESS;
    }

    /**
     * Build the default output file path for the given version key.
     *
     * Reads `openapi.output_path` from config, falling back to `<base_path>/openapi`.
     * The file is named `{version}.openapi.json` inside the output directory.
     *
     * @param string $version Configured version key (e.g. `'v1'`).
     * @return string Absolute path to the output file.
     */
    private function defaultOutputPath(string $version): string
    {
        $outputPath = config('openapi.output_path', base_path('openapi'));
        $directory = is_string($outputPath)
            ? mb_rtrim($outputPath, '/')
            : base_path('openapi');

        return sprintf('%s/%s.openapi.json', $directory, $version);
    }

    /**
     * Write a JSON string to the given file path, creating parent directories as needed.
     *
     * @param string $path Absolute path to the output file.
     * @param string $json JSON content to write.
     */
    private function writeDocument(string $path, string $json): void
    {
        $directory = dirname($path);

        if (!is_dir($directory)) {
            mkdir($directory, 0o755, true);
        }

        file_put_contents($path, $json);
    }

    /**
     * Determine whether the scaffold should be synced before generation.
     *
     * Returns `true` when `--sync` is passed or when `openapi.scaffold.sync_before_generate`
     * is enabled in the application config.
     *
     * @return bool
     */
    private function shouldSyncScaffold(): bool
    {
        if ($this->option('sync') === true) {
            return true;
        }

        return config('openapi.scaffold.sync_before_generate', false) === true;
    }
}
