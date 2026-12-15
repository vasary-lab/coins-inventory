<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Presentation\Http;

use App\Modules\Inventory\Application\CoinNotFound;
use App\Modules\Inventory\Application\Command\UpdateCoin;
use App\Modules\Inventory\Application\Handler\UpdateCoinHandler;
use App\Modules\Inventory\Contracts\Query\InventoryQueries;
use App\Modules\Inventory\Presentation\Input\CoinInput;
use App\Modules\Inventory\Presentation\Json\InventoryJson;
use App\Shared\Domain\ConcurrencyConflict;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Replaces what is recorded about a coin: the whole coin, as for placing one. 404 when there is no such coin,
 * 422 problem+json with the violations when the payload is invalid, 412 when If-Match names a version that is no longer
 * the stored one (someone changed the coin since it was read).
 */
#[AsController]
final readonly class UpdateCoinController
{
    public function __construct(
        private UpdateCoinHandler $updateCoin,
        private InventoryQueries $inventory,
        private InventoryJson $json,
    ) {
    }

    /**
     * @throws \InvalidArgumentException
     * @throws \LogicException
     * @throws \UnexpectedValueException
     */
    #[Route(path: '/api/inventory/{id}', name: 'inventory_update', methods: ['PUT'], requirements: ['id' => '[0-9a-fA-F-]{36}'])]
    public function __invoke(Request $request, string $id, #[MapRequestPayload]
    CoinInput $input,): JsonResponse
    {
        try {
            ($this->updateCoin)(new UpdateCoin(id: $id, coin: $input->toDetails(), expectedVersion: IfMatch::version($request)));
        } catch (CoinNotFound $exception) {
            return new JsonResponse(data: ['error' => $exception->getMessage()], status: JsonResponse::HTTP_NOT_FOUND);
        } catch (ConcurrencyConflict $exception) {
            return new JsonResponse(data: ['error' => $exception->getMessage()], status: JsonResponse::HTTP_PRECONDITION_FAILED);
        }

        $coin = $this->inventory->coin($id) ?? throw new \LogicException('The updated coin cannot be read back');

        return new JsonResponse(data: $this->json->coin($coin), headers: ['ETag' => IfMatch::etag($coin->version)]);
    }
}
