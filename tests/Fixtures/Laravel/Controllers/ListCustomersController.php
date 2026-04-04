<?php declare(strict_types=1);

namespace Tests\Fixtures\Laravel\Controllers;

use Illuminate\Http\JsonResponse;
use Tests\Fixtures\Laravel\Requests\ListCustomersRequest;

final class ListCustomersController
{
    public function __invoke(ListCustomersRequest $request): JsonResponse
    {
        $request->validated();

        return new JsonResponse(['data' => []]);
    }
}
