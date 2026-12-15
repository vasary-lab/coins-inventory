<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Presentation\Mcp;

use App\Modules\Inventory\Application\CoinNotFound;
use App\Modules\Inventory\Application\Command\PlaceCoin;
use App\Modules\Inventory\Application\Command\RemoveCoin;
use App\Modules\Inventory\Application\Command\UpdateCoin;
use App\Modules\Inventory\Application\Handler\PlaceCoinHandler;
use App\Modules\Inventory\Application\Handler\RemoveCoinHandler;
use App\Modules\Inventory\Application\Handler\UpdateCoinHandler;
use App\Modules\Inventory\Contracts\Query\InventoryQueries;
use App\Modules\Inventory\Presentation\Input\CoinInput;
use App\Modules\Inventory\Presentation\Json\InventoryJson;
use App\Shared\Domain\ConcurrencyConflict;
use Mcp\Capability\Attribute\McpTool;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * The inventory as MCP tools: the same queries, handler and JSON as the HTTP API.
 */
final readonly class InventoryTools
{
    public function __construct(
        private InventoryQueries $inventory,
        private PlaceCoinHandler $placeCoin,
        private UpdateCoinHandler $updateCoin,
        private RemoveCoinHandler $removeCoin,
        private InventoryJson $json,
        private ValidatorInterface $validator,
    ) {
    }

    /**
     * Returns all coins in the inventory with calculated market value fields.
     *
     * @return array{coins: list<array<string, float|int|string>>}
     * @throws \UnexpectedValueException
     */
    #[McpTool(
        name: 'inventory_list',
        description: 'List all coins in the inventory, including purchase data and calculated metal market values.',
    )]
    public function listCoins(): array
    {
        return ['coins' => $this->json->coins($this->inventory->coins())];
    }

    /**
     * Returns profit and loss for each coin and portfolio totals grouped by currency.
     *
     * @return array{
     *     coins: list<array<string, bool|string>>,
     *     summary: array{byCurrency: array<string, array<string, bool|string>>}
     * }
     * @throws \UnexpectedValueException
     */
    #[McpTool(
        name: 'inventory_profitability',
        description: 'Calculate profit and loss per coin and portfolio totals grouped by currency.',
    )]
    public function profitability(): array
    {
        return $this->json->profitability($this->inventory->profitability());
    }

    /**
     * Adds a coin to the inventory. purchasePrice is the minor amount, for example 286200 for 2862.00 USD;
     * metal is "gold", "silver" or "platinum"; country is one of usa, australia, unitedKingdom, canada, southAfrica;
     * purchaseDate is YYYY-MM-DD.
     *
     * @return array{
     *     status: string,
     *     coin?: array<string, float|int|string>,
     *     violations?: list<array{field: string, message: string}>
     * }
     * @throws \InvalidArgumentException
     * @throws \LogicException
     * @throws \RuntimeException
     * @throws \UnexpectedValueException
     */
    #[McpTool(
        name: 'inventory_place',
        description: 'Add a coin to the inventory. The purchasePrice argument uses minor currency units.',
    )]
    public function placeCoin(
        string $name,
        string $description,
        int $purchasePrice,
        string $purchaseCurrency,
        string $metal,
        float $weight,
        float $purity,
        int $nominal,
        string $country,
        int $year,
        string $purchaseDate,
    ): array {
        $input = new CoinInput(
            name: $name,
            description: $description,
            purchasePrice: $purchasePrice,
            purchaseCurrency: $purchaseCurrency,
            metal: $metal,
            weight: $weight,
            purity: $purity,
            nominal: $nominal,
            country: $country,
            year: $year,
            purchaseDate: $purchaseDate,
        );
        $violations = $this->violations($input);

        if ([] !== $violations) {
            return ['status' => 'invalid', 'violations' => $violations];
        }

        $id = ($this->placeCoin)(new PlaceCoin($input->toDetails()));
        $coin = $this->inventory->coin((string)$id) ?? throw new \LogicException('The placed coin cannot be read back');

        return ['status' => 'created', 'coin' => $this->json->coin($coin)];
    }

    /**
     * Replaces what is recorded about a coin; every field is given again, as for inventory_place. With version (from
     * inventory_list), the change is refused with status "conflict" when the coin was changed since.
     *
     * @return array{
     *     status: string,
     *     coin?: array<string, float|int|string>,
     *     violations?: list<array{field: string, message: string}>
     * }
     * @throws \InvalidArgumentException
     * @throws \LogicException
     * @throws \UnexpectedValueException
     */
    #[McpTool(
        name: 'inventory_update',
        description: 'Replace the recorded data of a coin, found by its id. Same arguments as inventory_place.',
    )]
    public function updateCoin(
        string $id,
        string $name,
        string $description,
        int $purchasePrice,
        string $purchaseCurrency,
        string $metal,
        float $weight,
        float $purity,
        int $nominal,
        string $country,
        int $year,
        string $purchaseDate,
        ?int $version = null,
    ): array {
        $input = new CoinInput(
            name: $name,
            description: $description,
            purchasePrice: $purchasePrice,
            purchaseCurrency: $purchaseCurrency,
            metal: $metal,
            weight: $weight,
            purity: $purity,
            nominal: $nominal,
            country: $country,
            year: $year,
            purchaseDate: $purchaseDate,
        );
        $violations = $this->violations($input);

        if ([] !== $violations) {
            return ['status' => 'invalid', 'violations' => $violations];
        }

        try {
            ($this->updateCoin)(new UpdateCoin(id: $id, coin: $input->toDetails(), expectedVersion: $version));
        } catch (CoinNotFound) {
            return ['status' => 'not_found'];
        } catch (ConcurrencyConflict) {
            return ['status' => 'conflict'];
        }

        $coin = $this->inventory->coin($id) ?? throw new \LogicException('The updated coin cannot be read back');

        return ['status' => 'updated', 'coin' => $this->json->coin($coin)];
    }

    /**
     * Takes a coin out of the inventory; with version, only if it is still that version ("conflict" otherwise).
     *
     * @return array{status: string}
     * @throws \UnexpectedValueException
     */
    #[McpTool(name: 'inventory_remove', description: 'Remove a coin from the inventory, found by its id.')]
    public function removeCoin(string $id, ?int $version = null): array
    {
        try {
            ($this->removeCoin)(new RemoveCoin(id: $id, expectedVersion: $version));
        } catch (CoinNotFound) {
            return ['status' => 'not_found'];
        } catch (ConcurrencyConflict) {
            return ['status' => 'conflict'];
        }

        return ['status' => 'removed'];
    }

    /**
     * @return list<array{field: string, message: string}>
     */
    private function violations(CoinInput $input): array
    {
        $violations = [];

        foreach ($this->validator->validate($input) as $violation) {
            $violations[] = ['field' => $violation->getPropertyPath(), 'message' => (string)$violation->getMessage()];
        }

        return $violations;
    }
}
