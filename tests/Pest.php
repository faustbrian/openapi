<?php declare(strict_types=1);

use Tests\AbstractTestCase;
use Tests\Laravel\AbstractLaravelTestCase;

pest()->extend(AbstractTestCase::class)->in(__DIR__.'/Feature/GenerateOpenApiDocumentTest.php');
pest()->extend(AbstractLaravelTestCase::class)->in(__DIR__.'/Feature/Laravel');
