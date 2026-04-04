<?php declare(strict_types=1);

namespace Tests\Fixtures\Laravel\Controllers;

use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Tests\Fixtures\Laravel\Requests\CreateCustomerRequest;

final class CreateCustomerController
{
    /**
     * Create customer.
     *
     * Accepts a basic payload and returns a created response.
     */
    public function __invoke(CreateCustomerRequest $request): JsonResponse
    {
        $request->validated();

        return new JsonResponse(['created' => true], Response::HTTP_CREATED);
    }
}
