<?php declare(strict_types=1);

namespace Tests\Fixtures\Laravel\Controllers;

use Illuminate\Http\JsonResponse;

final class PingController
{
    public function __invoke(): JsonResponse
    {
        return new JsonResponse(['pong' => true]);
    }
}
