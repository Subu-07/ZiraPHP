<?php

declare(strict_types=1);

namespace ZiraPHP\Core\Persistence;

use InvalidArgumentException;
use ZiraPHP\Interfaces\Persistence\DataStoreInterface;

/**
 * Reference DataStoreInterface implementation kept in memory. Useful for
 * tests and prototypes; records are lost at the end of the request.
 *
 * Records are keyed by their "id" field. insert() assigns an increasing
 * integer id when the record has none.
 */
final class InMemoryDataStore implements DataStoreInterface
{
    /** @var array<string, array<int|string, array<string, mixed>>> */
    private array $collections = [];

    /** @var array<string, int> */
    private array $sequences = [];

    public function find(string $collection, int|string $id): ?array
    {
        return $this->collections[$collection][$id] ?? null;
    }

    public function findBy(string $collection, array $criteria = [], ?int $limit = null, int $offset = 0): array
    {
        $found = array_filter(
            $this->collections[$collection] ?? [],
            static function (array $record) use ($criteria): bool {
                foreach ($criteria as $field => $value) {
                    if (!array_key_exists($field, $record) || $record[$field] !== $value) {
                        return false;
                    }
                }

                return true;
            },
        );

        return array_values(array_slice($found, max(0, $offset), $limit));
    }

    public function insert(string $collection, array $record): int|string
    {
        $given = $record['id'] ?? null;
        if ($given === null) {
            $id = $this->nextId($collection);
        } elseif (is_int($given) || is_string($given)) {
            $id = $given;
        } else {
            throw new InvalidArgumentException(sprintf(
                'Record id must be an int or string, %s given.',
                get_debug_type($given),
            ));
        }

        if (isset($this->collections[$collection][$id])) {
            throw new InvalidArgumentException(sprintf('"%s" already has a record with id %s.', $collection, $id));
        }
        if (is_int($id)) {
            $this->sequences[$collection] = max($this->sequences[$collection] ?? 0, $id);
        }

        $this->collections[$collection][$id] = ['id' => $id] + $record;

        return $id;
    }

    private function nextId(string $collection): int
    {
        $last = $this->sequences[$collection] ?? 0;

        return ++$last;
    }

    public function update(string $collection, int|string $id, array $changes): bool
    {
        if (!isset($this->collections[$collection][$id])) {
            return false;
        }

        unset($changes['id']);
        $this->collections[$collection][$id] = array_replace($this->collections[$collection][$id], $changes);

        return true;
    }

    public function delete(string $collection, int|string $id): bool
    {
        if (!isset($this->collections[$collection][$id])) {
            return false;
        }

        unset($this->collections[$collection][$id]);

        return true;
    }
}
