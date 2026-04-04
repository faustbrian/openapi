<?php declare(strict_types=1);

namespace Cline\OpenApi\Laravel\Console;

use Cline\OpenApi\Laravel\Scaffolding\RouteEndpointScaffolder;
use Illuminate\Console\Command;
use Override;

/**
 * Artisan command that regenerates scaffolded OpenAPI endpoint specification classes from named routes.
 *
 * Delegates entirely to {@see RouteEndpointScaffolder::generate()}, which introspects the application route table and
 * writes endpoint spec classes, a schema registry, and an endpoint registry to the configured output path. Existing
 * files are overwritten unconditionally.
 *
 * This command is also invoked automatically by `openapi:generate --sync`.
 */
final class SyncScaffoldCommand extends Command
{
    #[Override()]
    protected $signature = 'openapi:sync-scaffold';

    #[Override()]
    protected $description = 'Generate explicit Laravel OpenAPI scaffold classes from named routes.';

    /**
     * Create the command with the scaffolder service injected.
     *
     * @param RouteEndpointScaffolder $scaffolder Service that introspects routes and writes PHP scaffold files.
     */
    public function __construct(
        private readonly RouteEndpointScaffolder $scaffolder,
    ) {
        parent::__construct();
    }

    /**
     * Execute the command.
     *
     * @return int Always returns `Command::SUCCESS`.
     */
    public function handle(): int
    {
        $generated = $this->scaffolder->generate();

        $this->line('Endpoint specs: '.$generated['endpoint_count']);
        $this->line('Request schemas: '.$generated['schema_count']);
        $this->line('Endpoint registry: '.$generated['endpoint_registry_path']);
        $this->line('Schema registry: '.$generated['schema_registry_path']);

        return self::SUCCESS;
    }
}
