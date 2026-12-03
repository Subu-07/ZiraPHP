<?php

declare(strict_types=1);

namespace ZiraPHP\Interfaces\Container;

use Closure;
use Psr\Container\ContainerInterface as PsrContainerInterface;

/**
 * ZiraPHP service container.
 *
 * Extends PSR-11 with registration and invocation. Concrete classes that
 * were never registered are autowired from their constructor signatures.
 */
interface ContainerInterface extends PsrContainerInterface
{
    /** Register a ready-made value under an id. */
    public function set(string $id, mixed $value): void;

    /**
     * Register how to build an id.
     *
     * @param (Closure(ContainerInterface): mixed)|string|null $concrete
     *        A factory, another id to alias, or null to autowire $id itself.
     * @param bool $shared Reuse the first built value for every later get().
     */
    public function bind(string $id, Closure|string|null $concrete = null, bool $shared = false): void;

    /**
     * Same as bind() with $shared = true.
     *
     * @param (Closure(ContainerInterface): mixed)|string|null $concrete
     */
    public function singleton(string $id, Closure|string|null $concrete = null): void;

    /** Whether the id was registered with set(), bind() or singleton(). */
    public function bound(string $id): bool;

    /**
     * Build a fresh instance of a class, ignoring shared instances of that class.
     *
     * @template T of object
     * @param class-string<T> $class
     * @param array<string, mixed> $parameters Constructor arguments keyed by parameter name or class name.
     * @return T
     */
    public function make(string $class, array $parameters = []): object;

    /**
     * Call a callable, filling its parameters from $parameters first, then the container.
     *
     * Accepts closures, "Class::method" strings, [Class::class, 'method'] arrays
     * (non-static methods are called on an instance from the container) and
     * invokable class names.
     *
     * @param callable|array<mixed>|string $callable
     * @param array<string, mixed> $parameters Arguments keyed by parameter name or class name.
     */
    public function call(callable|array|string $callable, array $parameters = []): mixed;
}
