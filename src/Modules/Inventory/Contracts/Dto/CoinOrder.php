<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Contracts\Dto;

/**
 * What the list of coins is ordered by. Coins that tie are ordered by name, then by id, in either direction.
 * The country is ordered by its code; a screen that shows the names of countries in a language orders them by those.
 */
enum CoinOrder: string
{
    case Name = 'name';
    case Country = 'country';
    case Year = 'year';
    case Nominal = 'nominal';
    case PureMetal = 'pure_metal';
    case PurchaseDate = 'purchase_date';
    case PurchasePrice = 'purchase_price';
    case MarketValue = 'market_value';
    case Change = 'change';
}
