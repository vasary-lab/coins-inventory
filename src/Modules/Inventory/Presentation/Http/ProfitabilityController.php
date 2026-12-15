<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Presentation\Http;

use App\Modules\Inventory\Contracts\Query\InventoryQueries;
use App\Modules\Inventory\Presentation\Json\InventoryJson;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Profit and loss of every coin and of the collection, per purchase currency.
 */
#[AsController]
final readonly class ProfitabilityController
{
    public function __construct(private InventoryQueries $inventory, private InventoryJson $json)
    {
    }

    /**
     * @throws \InvalidArgumentException
     * @throws \UnexpectedValueException
     */
    #[Route(path: '/api/inventory/profitability', name: 'inventory_profitability', methods: ['GET'])]
    public function __invoke(): JsonResponse
    {
        return new JsonResponse($this->json->profitability($this->inventory->profitability()));
    }
}
