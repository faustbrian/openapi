<?php declare(strict_types=1);

namespace Cline\OpenApi\Laravel\Console;

use Cline\OpenApi\Laravel\Scaffolding\RouteEndpointScaffolder;
use Illuminate\Console\Command;
use Override;

final class SyncScaffoldCommand extends Command
{
    #[Override()]
    protected $signature = 'openapi:sync-scaffold';

    #[Override()]
    protected $description = 'Generate explicit Laravel OpenAPI scaffold classes from named routes.';

    public function __construct(
        private readonly RouteEndpointScaffolder $scaffolder,
    ) {
        parent::__construct();
    }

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
