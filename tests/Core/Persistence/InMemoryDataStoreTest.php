<?php

declare(strict_types=1);

namespace ZiraPHP\Tests\Core\Persistence;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use stdClass;
use ZiraPHP\Core\Persistence\InMemoryDataStore;

#[CoversClass(InMemoryDataStore::class)]
final class InMemoryDataStoreTest extends TestCase
{
    private InMemoryDataStore $store;

    protected function setUp(): void
    {
        $this->store = new InMemoryDataStore();
    }

    public function testInsertAssignsIncreasingIdsPerCollection(): void
    {
        self::assertSame(1, $this->store->insert('users', ['name' => 'Ada']));
        self::assertSame(10, $this->store->insert('users', ['id' => 10, 'name' => 'Bob']));
        self::assertSame(11, $this->store->insert('users', ['name' => 'Cy']));
        self::assertSame(1, $this->store->insert('teams', ['name' => 'Core']));
        self::assertSame('k1', $this->store->insert('keys', ['id' => 'k1']));

        self::assertSame(['id' => 1, 'name' => 'Ada'], $this->store->find('users', 1));
        self::assertNull($this->store->find('users', 2));
        self::assertNull($this->store->find('nowhere', 1));
    }

    public function testInsertRejectsDuplicateAndInvalidIds(): void
    {
        $this->store->insert('users', ['id' => 1]);

        try {
            $this->store->insert('users', ['id' => 1]);
            self::fail('Expected duplicate id to be rejected.');
        } catch (InvalidArgumentException $exception) {
            self::assertStringContainsString('already has a record with id 1', $exception->getMessage());
        }

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('stdClass given');
        $this->store->insert('users', ['id' => new stdClass()]);
    }

    public function testFindByFiltersAndPages(): void
    {
        foreach (['a', 'b', 'c', 'd'] as $i => $name) {
            $this->store->insert('users', ['name' => $name, 'active' => $i % 2 === 0]);
        }

        self::assertSame(['a', 'c'], array_column($this->store->findBy('users', ['active' => true]), 'name'));
        self::assertSame(['b', 'c'], array_column($this->store->findBy('users', [], 2, 1), 'name'));
        self::assertSame([], $this->store->findBy('users', ['missing' => 1]));
        self::assertSame([], $this->store->findBy('users', ['active' => 1]));
        self::assertSame([], $this->store->findBy('nowhere'));
    }

    public function testUpdateKeepsTheId(): void
    {
        $id = $this->store->insert('users', ['name' => 'Ada']);

        self::assertTrue($this->store->update('users', $id, ['name' => 'Ada L.', 'id' => 99]));
        self::assertSame(['id' => 1, 'name' => 'Ada L.'], $this->store->find('users', $id));
        self::assertFalse($this->store->update('users', 2, ['name' => 'x']));
    }

    public function testDelete(): void
    {
        $id = $this->store->insert('users', ['name' => 'Ada']);

        self::assertTrue($this->store->delete('users', $id));
        self::assertFalse($this->store->delete('users', $id));
        self::assertNull($this->store->find('users', $id));
    }
}
