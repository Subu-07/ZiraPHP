<?php

declare(strict_types=1);

namespace ZiraPHP\Interfaces\Persistence;

/**
 * Storage-agnostic record store.
 *
 * A "collection" is a table, document collection or key prefix, depending
 * on the backend. Records are flat associative arrays. Query builders and
 * ORMs build on top of this contract; it stays deliberately small.
 */
interface DataStoreInterface
{
    /** @return array<string, mixed>|null */
    public function find(string $collection, int|string $id): ?array;

    /**
     * Records whose fields equal every value in $criteria.
     *
     * @param array<string, mixed> $criteria
     * @return list<array<string, mixed>>
     */
    public function findBy(string $collection, array $criteria = [], ?int $limit = null, int $offset = 0): array;

    /**
     * @param array<string, mixed> $record
     * @return int|string The new record's id.
     */
    public function insert(string $collection, array $record): int|string;

    /**
     * @param array<string, mixed> $changes
     * @return bool False when no record has this id.
     */
    public function update(string $collection, int|string $id, array $changes): bool;

    /** @return bool False when no record has this id. */
    public function delete(string $collection, int|string $id): bool;
}
