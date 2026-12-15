<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Presentation\Http;

use App\Modules\Inventory\Application\Command\PlaceCoin;
use App\Modules\Inventory\Application\Handler\PlaceCoinHandler;
use App\Modules\Inventory\Contracts\Query\InventoryQueries;
use App\Modules\Inventory\Presentation\Input\CoinInput;
use App\Modules\Inventory\Presentation\Json\InventoryJson;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Adds a coin. An invalid payload is answered by Symfony with 422 and the violations (application/problem+json). With an
 * `Idempotency-Key` header, the same key sent again (a retry) answers with the coin the first request placed, 201 again,
 * and places nothing; 400 when the key is not a token.
 */
#[AsController]
final readonly class PlaceCoinController
{
    public function __construct(
        private PlaceCoinHandler $placeCoin,
        private InventoryQueries $inventory,
        private InventoryJson $json,
    ) {
    }

    /**
     * @throws \InvalidArgumentException
     * @throws \LogicException
     * @throws \RuntimeException
     * @throws \Symfony\Component\HttpKernel\Exception\BadRequestHttpException
     * @throws \UnexpectedValueException
     */
    #[Route(path: '/api/inventory', name: 'inventory_place', methods: ['POST'])]
    public function __invoke(Request $request, #[MapRequestPayload]
    CoinInput $input,): JsonResponse
    {
        $id = ($this->placeCoin)(new PlaceCoin(coin: $input->toDetails(), requestId: IdempotencyKey::fromRequest($request)));
        $coin = $this->inventory->coin((string)$id) ?? throw new \LogicException('The placed coin cannot be read back');

        return new JsonResponse(data: $this->json->coin($coin), status: JsonResponse::HTTP_CREATED);
    }
}
