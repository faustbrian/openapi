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

final class GenerateOpenApiCommand extends Command
{
    #[Override()]
    protected $signature = 'openapi:generate
        {version? : Configured version key to generate}
        {--output= : Explicit output file path}
        {--sync : Refresh configured Laravel scaffold before generation}';

    #[Override()]
    protected $description = 'Generate OpenAPI documents from registered specification classes.';

    public function __construct(
        private readonly OpenApiGenerator $generator,
        private readonly RouteEndpointScaffolder $scaffolder,
    ) {
        parent::__construct();
    }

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

    private function defaultOutputPath(string $version): string
    {
        $outputPath = config('openapi.output_path', base_path('openapi'));
        $directory = is_string($outputPath)
            ? mb_rtrim($outputPath, '/')
            : base_path('openapi');

        return sprintf('%s/%s.openapi.json', $directory, $version);
    }

    private function writeDocument(string $path, string $json): void
    {
        $directory = dirname($path);

        if (!is_dir($directory)) {
            mkdir($directory, 0o755, true);
        }

        file_put_contents($path, $json);
    }

    private function shouldSyncScaffold(): bool
    {
        if ($this->option('sync') === true) {
            return true;
        }

        return config('openapi.scaffold.sync_before_generate', false) === true;
    }
}
