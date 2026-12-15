# Market

Prices of precious metals — today's and historical — from providers, and the record of every request made to them.
It owns no prices of its own.

## Model

- **SpotPrice** (`Domain\SpotPrice`) — the price of a gram of the pure metal in major units, as published.
  `perGramOf(Karat)` scales it to an alloy and rounds once to the minor unit.
- **Metal** (`Domain\ValueObject\Metal`) — gold, silver, platinum; `isoCode()` is the ISO 4217 code (XAU, XAG, XPT).
- **Quote** (`Domain\Quote`) — one request to a provider: when, metal, currency, provider, the price or the failure,
  how long it took. `QuoteHistory` (`Domain\Repository`) keeps them all.
- **DailyClose**, **Period** — a day's closing price of a gram, and how far back a chart goes (`1m`, `3m`, `6m`,
  `1y`, `5y`).

## Providers

A provider is one company's feed. There are two kinds of provider, both with a `name()`:

- `Domain\Provider\SpotPriceProvider::spotPrice(metal, currency)` → price and whether it was `fresh` (it came from the
  provider, not from the HTTP cache in front of it);
- `Domain\Provider\PriceHistoryProvider::dailyCloses(metal, currency, period)`.

Which providers serve which metal is configuration, separately for the price today and for the history, in the
`parameters` of `Infrastructure/Symfony/services.yaml`. A metal takes one name or a list in the order to ask them:

```yaml
market.spot_providers:    { gold: [xaus, other], silver: xaus, platinum: xaus }
market.history_providers: { gold: xaus, silver: xaus, platinum: xaus }
```

To serve a metal from another company, write a class implementing the interface (it is tagged automatically) with its
own `name()`, and add the name here. The next provider of a list is asked only when the one before cannot answer, and
the answer says who gave it (`SourcedPrice`, `PriceSeries`, `MetalPriceDto::provider`, `PriceSeriesDto::provider`) so
a page can name its source. A metal left out of `history_providers` has no history (its chart says so). An assignment to
a name that no provider has, or the same name twice, fails when the service is built, not silently later.

`Application\SpotPrices` and `Application\PriceHistories` are the routers behind `SpotPriceSource` and
`PriceHistorySource`. `SpotPrices` also keeps the record: every request that reaches a provider — not an answer from the
cache — becomes a `Quote`, failed ones too, so a fallback shows in the history as the failure of the first provider
followed by the answer of the next; a history that cannot be written is logged and does not cost the caller its price.
When every provider fails, `SpotPriceUnavailable` carries the reasons of all of them. A metal with no provider answers
`SpotPriceUnavailable` and records nothing.

## Contracts

- `Contracts\Query\MetalPrices::pricePerGram(metal, karat, currency)` → `MetalPriceDto` (minor units, currency,
  `available`; 0 and `false` when no provider can tell). Implemented by `Application\Query\SpotPriceBoard`.
- `Contracts\Query\PriceHistory::daily(metal, currency, period)` → `PriceSeriesDto` (daily points, `available`).
  Implemented by `Application\Query\PriceChart`.
- `Contracts\Query\MarketQuotes::page(page, perPage)` → `QuotePageDto`: the record of requests, newest first, 1–100
  per page, with the total and the page count. Implemented by `Application\Query\QuoteBoard`.

Inventory reads the first two through its `Infrastructure/Acl`.

## The quotes page

`GET /quotes` (`market_quotes`, in the menu as "Котировки" / "Quotes"; `Presentation/Http/QuotesPageController`) lists the
record of requests newest first, 25 to a page: time (UTC), metal, currency, price of a gram, provider, result (answered, or
failed with the reason) and the response time. The pager shows the ends and the pages around the current one
(`Shared\Presentation\PageWindow` and the shared `_pager.html.twig`) and "requests 26–50 of 312"; a page past the end goes to the last, one below 1 is
the first. It lists requests that reached a provider, so it has no row for an answer from the cache.

## XAUS (the only provider today)

xaus.com is a gold API: no key, free, rate-limited per IP. `Infrastructure\Xaus\XausClient` wraps the HTTP client,
which caches every GET for an hour on disk (`kevinrob/guzzle-cache-middleware`, `var/cache/<env>/xaus`) and says
whether an answer was cached. A token bucket (`symfony/rate-limiter`, `config/packages/rate_limiter.yaml`: 60 tokens,
refilled 60 a minute, half of what xaus.com allows) in Redis, shared by every pod and the schedule, is taken by
`XausRateLimit` before each request that leaves the process: it sits behind the cache middleware, so answers from the
cache cost nothing. An empty bucket refuses the request at once (`XausRateLimited`), which the provider reports as
unavailable, so the next provider is asked or the price is missing.

| Provider class | What it asks | Notes |
|---|---|---|
| `XausSpotPriceProvider` — gold | `GET spot?currency=<ISO>&unit=gram`, `xau.price` | already per gram in the asked currency |
| — silver | the same `spot`: `silver_usd_oz` × `fx_rate` | xaus.com gives silver only in dollars per ounce; the rate converts it |
| — platinum | `spot` for `fx_rate`, and `chart?symbol=platinum&range=5d&interval=1d`, last close | platinum is only in `chart`, in dollars per ounce |
| `XausPriceHistoryProvider` | `chart?symbol=xau\|silver\|platinum&range=…&interval=1d`, and `symbol=eurusd` for euros | daily closes, dollars per ounce ÷ 31.1034768 g; euros are divided by that day's EURUSD close (the last known one on a gap) |

The history exists in USD and EUR only: xaus.com keeps no rates for other currencies, so another currency has "no
history". Timeouts, HTTP errors, unreadable JSON and a missing price are logged as warnings and reported as unavailable.
The candles of `chart` are market closes (gold: COMEX-style futures), which differ a little from the `spot` price.

## Recording prices on a schedule

`make console market:record-quote [EUR USD …] [--metal=gold …]` asks the price of each metal in each currency (all
metals, EUR by default) and prints a table with the provider that answered each; it exits with an error when any price could not be asked, so a failing
schedule shows. A price is recorded only when its request reaches xaus.com: silver is read from the same `spot` answer as
gold, so within a run it rides on gold's request and is not a record of its own.

In Kubernetes it is a CronJob, `.deployment/chart/templates/cronjob-quotes.yaml`, enabled by `quoteRecorder.enabled`
(on in `values-production.yaml`), hourly by default, with the application's image, env and secrets
(`quoteRecorder.schedule`, `currencies`, `metals` in the values). Its pods carry their own `name` label, so the Service
sends them no traffic.

## Storage

Redis, one sorted set `inventory:market:quotes`: each quote is a JSON member (snake_case keys, the time with
microseconds, `provider`) scored by its request time in seconds. A quote is kept for a month: recording one removes those older than a month
before it (`RedisQuoteHistory::RETENTION`).

Tests replace the HTTP client with `tests/Modules/Market/Fixture/XausStub.php`, which answers `spot` and `chart` the way
xaus.com does (gold 20.00, silver 0.50, platinum 25.00 per gram, EURUSD 1) unless a test quotes another price or takes
the market down.
