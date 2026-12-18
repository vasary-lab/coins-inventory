# Inventory

The coin collection: what each coin is made of, what was paid for it, and what its metal is worth today.

## Model

- **Coin** (`Domain\Coin`) — id, name, description, purchase price (`Money`, minor units), metal, `Weight`,
  `Purity`, nominal, issuing country, year and purchase date. It refuses an empty name, a weight of zero and a
  purity too low for a karat. `karat()` comes from the purity, `pureMetalWeight()` is weight × purity, `metalValue()`
  prices the pure metal at a price per gram, rounded once to the minor unit.
- **Weight** (`Domain\ValueObject\Weight`) — grams, never negative; `pure(Purity)`, `add()`, `priceAt(Money)`.
- **Purity** (`Domain\ValueObject\Purity`) — percent of pure metal, above 0 and at most 100; `karat()` is the nearest
  karat (91.67 % → 22).
- **Karat** (`Shared\Domain\Karat`) — 1–24, shared with Market; contracts carry it as an int.
- **Metal** and **Country** (`Domain\ValueObject`) — the stored values; renaming a case orphans stored coins.

## Versions

Every coin has a `Version` (`Shared\Domain\Version`, as in the reference): 0 until it is stored, one up with every
save. `RedisCoinRepository` saves and removes in a Lua script that compares the stored version first, so the check and
the write are one atomic step; a stale save or removal throws `ConcurrencyConflict` and changes nothing. A new coin
cannot take a stored id. Documents stored before versions existed have no `version` key and read as version 1.

## Writes

`Application\Handler\PlaceCoinHandler` builds a coin from `Application\Command\PlaceCoin` with an id from
`IdGenerator` (UUID v7) and saves it. Placing is idempotent per request, not per content: a command may carry a
`requestId` (the form's hidden `submission` token, one per form shown; the API's `Idempotency-Key` header, 1–128
printable characters, 400 otherwise). With one, the handler works inside `Application\Port\Mutex` (Symfony Lock in
Redis) keyed by its hash, looks the id up in `Application\Port\PlacementLog` (`placement:<sha1>` in Redis, kept a day)
and answers with the coin the first attempt placed instead of placing another; a coin removed since is placed again,
an invalid one is not remembered. Without a request id nothing is recognised. Two coins that are alike (the same issue
bought twice) are two forms or two keys and so two coins.

`UpdateCoinHandler` and `RemoveCoinHandler` find the coin (`CoinNotFound` otherwise) and, when the command carries an
expected version, refuse with `ConcurrencyConflict` if the stored one differs. `CoinBuilder` turns the entered
`CoinDetails` into a `Coin` for placing and updating alike.

`Application\Handler\RestoreInventoryHandler` replaces every stored coin with `Application\PreparedCollection`, the
collection recorded by hand (16 coins, read from `Resources/data/prepared-collection.json`). Weight is the weight of the whole coin and purity its share of metal: a 1 oz
American Eagle or Krugerrand is 33.93 g of 22-karat gold (91.67 %) holding 31.10 g of pure gold; Maple Leaf, Buffalo,
Kangaroo and Britannia 2024 on are 24-karat (99.99 %). (Until 2026-12-15 every coin was recorded as 31.1035 g at 99.99 %,
the fine-gold weight, so the 22-karat coins showed 24K and a wrong weight; the value in pure metal was the same.) Console: `make console inventory:restore`. Both collections are parsed by `Application\CoinFile` from JSON rows
(id, name, description, price, metal, weight, purity, nominal, country, year, purchase date).

`Application\Handler\SeedInventoryHandler` does the same with `Application\PreviewCollection`, the collection for preview
environments (`seed.enabled` in the chart runs `inventory:seed`). It reads a fixed list of 59 coins from
`Resources/data/preview-collection.json`: 18 real investment types (Maple Leaf, Krugerrand, American Eagle, Buffalo, Britannia,
Kangaroo, Koala; gold, silver, platinum) with their real weight, fineness, face value and minting years. Prices are
indicative (pure metal at a fixed price per gram plus a premium), not history. To change the set, edit the JSON.

## Reads

`Contracts\Query\InventoryQueries` (implemented by `Application\Query\InventoryBoard`) returns DTOs priced at
today's market: the coins ordered by name, one coin, profit and loss per coin and per purchase currency, and the
holdings (below). A coin is valued as its **pure metal** — weight × purity — at the market price of a gram of the
pure metal (`Application\Port\MetalPrices::pureMetalPerGram`), rounded once. The purity counts once: it is in the
weight of pure metal, and the price is not scaled by it as well. (Until 2026-12-15 it counted twice, which
undervalued a 22-karat coin by 8 %; 24-karat bullion coins were not affected.) The price is asked once for each metal
and currency, however many coins there are. The only adapter, `Infrastructure\Acl\MarketMetalPrices`, reads the Market
module's `MetalPrices` contract. A coin the market cannot price is worth 0.

**Filter** (`coins(?CoinCriteria)`, `Contracts\Dto\CoinCriteria`; `nominals()` lists what to choose from): by the day of
purchase (as recorded, inclusive), by the purchase price (minor units, inclusive, compared as a number whatever the
currency) and by nominal (exactly). The collection page takes them from the address (`purchased_from`, `purchased_to`,
`price_from`, `price_to`, `nominal`; `Presentation/Form/CoinFilter`), shows what was entered back, reports a value it
cannot read instead of filtering by it, and ignores a range that ends before it starts. The widgets and the chart always
cover the whole collection; the table's footer totals only the coins shown.

**Order** (`coins(…, CoinOrder $order, bool $descending)`, `Contracts\Dto\CoinOrder`): by name (the default), country, year of
issue, nominal, pure metal, purchase date, purchase price, value today, or its change since the purchase in percent. Coins that tie keep
their name order (then id) in both directions. On the page a click on a column header (name, country, year, nominal, pure metal,
purchase date, purchase price, value today) orders by it; the country is ordered by its name in the language of the page
(`CoinsPageController::byCountryName`, with `Collator`), not by its code, a second click reverses it, and the header carries `aria-sort`. The table shows 25 coins a page (`page`, the shared
`_pager.html.twig` and `Shared\Presentation\PageWindow`); the totals and the count cover every coin that matches the filter,
a page past the end redirects to the last one, and the chart-period links keep the page while the filter and the headers
start again from the first. The address
holds it as `sort` and `dir` (`Presentation/Form/CoinSorting`): without a known `sort` the order is the default, and
the filter form, the reset link and the chart's period switch keep it, as the header links keep the filter and the period.
The change since the purchase can be asked of the API's query (`CoinOrder::Change`) but has no header of its own yet.

**Price chart** (`priceChart(metal, currency, period)`, `Contracts\Dto\PriceChartDto`): the daily price of a gram of
the pure metal over `1m`, `3m`, `6m`, `1y` or `5y`, and its change from the first day to the last. The history comes
from the Market module through `Application\Port\MetalPriceHistory`; without one the chart is marked unavailable.

**Holdings** (`holdings()`, `Contracts\Dto\HoldingDto`): per metal and purchase currency, how many coins, the grams of
pure metal in them, what they cost, what they are worth, the average price paid per gram of pure metal, today's
price per gram (null when the market cannot tell) and the provider that gave it. The collection page shows them as two widgets per holding: the pure
metal and its value now against its cost, and the price of a gram now against the average paid. Under them, a line chart
(Symfony UX Chart.js, `Presentation/Chart/PriceChartFactory`) of the price of a gram with the average paid as a dashed
line and a period switch; the `price-chart` Stimulus controller formats its axis and tooltips as money.

## Storage

Redis, one JSON document per coin under `inventory:coin:<id>` (`Infrastructure\Persistence\Redis`). `CoinDocument`
keeps the format of the documents stored before the modules existed: snake_case keys, the price as a decimal
string ("2862.00"), dates in ISO 8601 with offset, `created_at` rewritten on every save; `version` was added. Changing the format means
migrating the stored coins. An unreadable document fails the read instead of being skipped.

## Interfaces

| Interface | Name | Does |
|---|---|---|
| `GET /?period=1y&nominal=50&sort=purchase_price&dir=desc&…` | `inventory_home` | The collection: the two widgets and a price chart per holding (`period` is `1m`, `3m`, `6m`, `1y` or `5y`), then the filter and the table (coin, country, year, nominal, metal and karat, pure metal with the coin's weight and purity, purchase date and price, value today and its change, edit and delete) with totals; the headers order it |
| `GET/POST /coins/new` | `inventory_coin_new` | The form that adds a coin; 422 with the errors, 303 to the list when saved |
| `GET/POST /coins/{id}/edit` | `inventory_coin_edit` | The form that changes a coin; 409 when it was changed meanwhile |
| `POST /coins/{id}/delete` | `inventory_coin_delete` | Removes a coin after the browser's confirmation (Turbo `data-turbo-confirm`) |
| `GET /api/inventory` | `inventory_coins` | Every coin with `marketMetalPriceValue` and `version` |
| `POST /api/inventory` | `inventory_place` | Places a coin; 201 with the coin, 422 problem+json with `violations`; an `Idempotency-Key` makes a retry place nothing new |
| `GET /api/inventory/{id}` | `inventory_coin` | One coin, `ETag: "<version>"`; 404 |
| `PUT /api/inventory/{id}` | `inventory_update` | Replaces a coin (same payload as POST); `If-Match: "<version>"` optional, 412 when outdated; 404, 422 |
| `DELETE /api/inventory/{id}` | `inventory_remove` | 204; `If-Match` optional, 412 when outdated; 404 |
| `GET /api/inventory/profitability` | `inventory_profitability` | Profit and loss per coin and per currency |
| MCP | `inventory_list`, `inventory_place`, `inventory_update`, `inventory_remove`, `inventory_profitability` | The same, for agents; update and remove take an optional `version` and answer `conflict` |
| Console | `inventory:restore`, `inventory:seed` | Replaces the inventory with the prepared collection, or with the generated preview one |

The pages' forms (`Presentation/Form/CoinForm`) take the price in major units with a point or a comma ("2765,50"),
show every error at its field at once, keep what was typed, and carry a stateless CSRF token (`coin`) and the coin's
version. Editing keeps the recorded time of the purchase when its day is left unchanged. Texts are in
`translations/inventory+intl-icu.<locale>.yaml`; money, numbers and dates are formatted for the locale (Twig Intl).

Input (`Presentation\Input\CoinInput`): `purchasePrice` in minor units, `metal` one of the `Metal` values,
`country` one of the `Country` values, `purchaseDate` as `YYYY-MM-DD`, `purity` 91–99.999, `year` from 1900 to next
year. The JSON output (`Presentation\Json\InventoryJson`) writes amounts as decimal strings with two places.
