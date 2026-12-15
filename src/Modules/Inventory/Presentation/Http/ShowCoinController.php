<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Presentation\Http;

use App\Modules\Inventory\Contracts\Query\InventoryQueries;
use App\Modules\Inventory\Presentation\Json\InventoryJson;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;

/**
 * One coin, priced at today's market.
 */
#[AsController]
final readonly class ShowCoinController
{
    public function __construct(private InventoryQueries $inventory, private InventoryJson $json)
    {
    }

    /**
     * @throws \InvalidArgumentException
     * @throws \UnexpectedValueException
     */
    #[Route(path: '/api/inventory/{id}', name: 'inventory_coin', methods: ['GET'], requirements: ['id' => '[0-9a-fA-F-]{36}'])]
    public function __invoke(string $id): JsonResponse
    {
        $coin = $this->inventory->coin($id);

        return null === $coin
            ? new JsonResponse(data: ['error' => \sprintf('No coin "%s" in the collection.', $id)], status: JsonResponse::HTTP_NOT_FOUND)
            : new JsonResponse(data: $this->json->coin($coin), headers: ['ETag' => IfMatch::etag($coin->version)]);
    }
}
