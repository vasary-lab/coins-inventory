<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Presentation\Http;

use App\Modules\Inventory\Contracts\Query\InventoryQueries;
use App\Modules\Inventory\Presentation\Json\InventoryJson;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Every coin of the collection, priced at today's market.
 */
#[AsController]
final readonly class ListCoinsController
{
    public function __construct(private InventoryQueries $inventory, private InventoryJson $json)
    {
    }

    /**
     * @throws \InvalidArgumentException
     * @throws \UnexpectedValueException
     */
    #[Route(path: '/api/inventory', name: 'inventory_coins', methods: ['GET'])]
    public function __invoke(): JsonResponse
    {
        return new JsonResponse($this->json->coins($this->inventory->coins()));
    }
}
