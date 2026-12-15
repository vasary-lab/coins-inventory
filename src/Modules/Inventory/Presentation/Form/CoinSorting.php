<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Presentation\Form;

use App\Modules\Inventory\Contracts\Dto\CoinOrder;
use Symfony\Component\HttpFoundation\Request;

/**
 * How the table is ordered, from the address: `sort` (a CoinOrder value) and `dir` (asc or desc). Without a known `sort`
 * it is the default, the name ascending, whatever `dir` says.
 */
final readonly class CoinSorting
{
    private function __construct(public CoinOrder $order, public bool $descending)
    {
    }

    /**
     * @throws \Symfony\Component\HttpFoundation\Exception\BadRequestException when a field of the address is not text
     */
    public static function fromRequest(Request $request): self
    {
        $order = CoinOrder::tryFrom($request->query->getString('sort'));

        return null === $order
            ? new self(order: CoinOrder::Name, descending: false)
            : new self(order: $order, descending: 'desc' === $request->query->getString('dir'));
    }

    public function isDefault(): bool
    {
        return CoinOrder::Name === $this->order && !$this->descending;
    }

    /**
     * The sorting for an address: nothing for the default.
     *
     * @return array<string, string>
     */
    public function query(): array
    {
        return $this->isDefault()
            ? []
            : ['sort' => $this->order->value, 'dir' => $this->descending ? 'desc' : 'asc'];
    }

    /**
     * The sorting a click on the header of this column leads to: the opposite direction when the table is sorted by it
     * already, ascending otherwise.
     *
     * @param string $order a CoinOrder value, as the template names a column
     * @return array<string, string>
     */
    public function toggled(string $order): array
    {
        return ['sort' => $order, 'dir' => $this->isBy($order) && !$this->descending ? 'desc' : 'asc'];
    }

    /**
     * @param string $order a CoinOrder value, as the template names a column
     */
    public function isBy(string $order): bool
    {
        return $this->order->value === $order;
    }
}
