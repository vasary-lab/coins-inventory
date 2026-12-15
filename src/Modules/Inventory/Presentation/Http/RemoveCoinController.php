<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Presentation\Http;

use App\Modules\Inventory\Application\CoinNotFound;
use App\Modules\Inventory\Application\Command\RemoveCoin;
use App\Modules\Inventory\Application\Handler\RemoveCoinHandler;
use App\Shared\Domain\ConcurrencyConflict;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Takes a coin out of the collection: 204, 404 when there is no such coin, 412 when If-Match names an outdated version.
 */
#[AsController]
final readonly class RemoveCoinController
{
    public function __construct(private RemoveCoinHandler $removeCoin)
    {
    }

    /**
     * @throws \InvalidArgumentException
     * @throws \UnexpectedValueException
     */
    #[Route(path: '/api/inventory/{id}', name: 'inventory_remove', methods: ['DELETE'], requirements: ['id' => '[0-9a-fA-F-]{36}'])]
    public function __invoke(Request $request, string $id): Response
    {
        try {
            ($this->removeCoin)(new RemoveCoin(id: $id, expectedVersion: IfMatch::version($request)));
        } catch (CoinNotFound $exception) {
            return new JsonResponse(data: ['error' => $exception->getMessage()], status: JsonResponse::HTTP_NOT_FOUND);
        } catch (ConcurrencyConflict $exception) {
            return new JsonResponse(data: ['error' => $exception->getMessage()], status: JsonResponse::HTTP_PRECONDITION_FAILED);
        }

        return new Response(status: Response::HTTP_NO_CONTENT);
    }
}
