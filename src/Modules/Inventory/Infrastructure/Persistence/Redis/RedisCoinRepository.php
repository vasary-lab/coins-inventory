<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Infrastructure\Persistence\Redis;

use App\Modules\Inventory\Domain\Coin;
use App\Modules\Inventory\Domain\Repository\CoinRepository;
use App\Shared\Domain\ConcurrencyConflict;
use App\Shared\Domain\Id;
use Predis\ClientInterface;
use Predis\Command\Processor\KeyPrefixProcessor;

/**
 * One JSON document per coin under "coin:<id>"; the client adds its "inventory:" prefix.
 * The document format is shared with coins stored before this class existed: see CoinDocument. Saving and removing
 * compare the stored version in a Lua script, so the check and the write are one atomic step.
 */
final readonly class RedisCoinRepository implements CoinRepository
{
    private const string KEY = 'coin:';

    private const int SCAN_BATCH = 100;

    /**
     * Writes ARGV[2] only if the stored version is ARGV[1] — or, for version 0, only if nothing is stored yet.
     * A document without "version" was stored before versions existed and counts as version 1.
     */
    private const string SAVE = <<<'LUA'
        local current = redis.call('GET', KEYS[1])
        local expected = tonumber(ARGV[1])
        if current then
            local stored = cjson.decode(current)['version'] or 1
            if stored ~= expected then return 0 end
        elseif expected ~= 0 then
            return 0
        end
        redis.call('SET', KEYS[1], ARGV[2])
        return 1
        LUA;

    /**
     * Deletes the document only if its stored version is ARGV[1].
     */
    private const string REMOVE = <<<'LUA'
        local current = redis.call('GET', KEYS[1])
        if not current then return 0 end
        local stored = cjson.decode(current)['version'] or 1
        if stored ~= tonumber(ARGV[1]) then return 0 end
        redis.call('DEL', KEYS[1])
        return 1
        LUA;

    public function __construct(private ClientInterface $client, private CoinDocument $document)
    {
    }

    /**
     * @throws ConcurrencyConflict
     * @throws \JsonException
     */
    public function save(Coin $coin): void
    {
        $json = $this->document->encode(coin: $coin, version: $coin->version->next());
        // phpcs:ignore CoinInventory.Functions.RequireNamedArguments -- Predis commands are __call magic: names would arrive as array keys
        $written = $this->client->eval(self::SAVE, 1, self::KEY . $coin->id, (string)$coin->version->value, $json);

        if (1 !== $written) {
            throw new ConcurrencyConflict($coin->id);
        }
    }

    /**
     * @throws \UnexpectedValueException
     */
    public function get(Id $id): ?Coin
    {
        $json = $this->client->get(self::KEY . $id);

        return null === $json
            ? null
            : $this->document->decode($json);
    }

    /**
     * @return list<Coin>
     * @throws \UnexpectedValueException
     */
    public function all(): array
    {
        $coins = [];

        foreach ($this->keys() as $key) {
            $json = $this->client->get($key);

            if (null === $json) {
                continue; // removed between SCAN and GET
            }

            $coins[] = $this->document->decode($json);
        }

        return $coins;
    }

    /**
     * @throws ConcurrencyConflict
     */
    public function remove(Coin $coin): void
    {
        // phpcs:ignore CoinInventory.Functions.RequireNamedArguments -- Predis commands are __call magic: names would arrive as array keys
        $removed = $this->client->eval(self::REMOVE, 1, self::KEY . $coin->id, (string)$coin->version->value);

        if (1 !== $removed) {
            throw new ConcurrencyConflict($coin->id);
        }
    }

    /**
     * Keys without the client prefix: SCAN matches and returns them prefixed, GET adds the prefix itself.
     *
     * @return list<string>
     */
    private function keys(): array
    {
        $prefix = $this->prefix();
        $keys = [];
        $cursor = '0';

        do {
            /** @var array{0: string, 1: list<string>} $page */
            // phpcs:ignore CoinInventory.Functions.RequireNamedArguments -- Predis commands are __call magic: names would arrive as array keys
            $page = $this->client->scan($cursor, ['MATCH' => $prefix . self::KEY . '*', 'COUNT' => self::SCAN_BATCH]);
            [$cursor, $found] = $page;

            foreach ($found as $key) {
                $keys[] = \substr($key, \strlen($prefix));
            }
        } while ('0' !== (string)$cursor);

        return \array_values(\array_unique($keys));
    }

    private function prefix(): string
    {
        $prefix = $this->client->getOptions()->prefix;

        return $prefix instanceof KeyPrefixProcessor
            ? $prefix->getPrefix()
            : '';
    }
}
