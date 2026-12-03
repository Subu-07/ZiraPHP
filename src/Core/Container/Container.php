<?php

declare(strict_types=1);

namespace ZiraPHP\Core\Container;

use Closure;
use Psr\Container\ContainerInterface as PsrContainerInterface;
use ReflectionClass;
use ReflectionFunction;
use ReflectionFunctionAbstract;
use ReflectionMethod;
use ReflectionNamedType;
use ReflectionParameter;
use ZiraPHP\Core\Container\Attribute\Inject;
use ZiraPHP\Core\Container\Attribute\Singleton;
use ZiraPHP\Core\Container\Exception\ContainerException;
use ZiraPHP\Core\Container\Exception\NotFoundException;
use ZiraPHP\Interfaces\Container\ContainerInterface;

/**
 * Autowiring PSR-11 container.
 *
 * Lookup order for get(): set() values, then bind()/singleton() factories,
 * then autowiring of any instantiable class.
 */
final class Container implements ContainerInterface
{
    /** @var array<string, mixed> */
    private array $instances = [];

    /** @var array<string, Closure(ContainerInterface): mixed> */
    private array $factories = [];

    /** @var array<string, bool> */
    private array $shared = [];

    /** @var list<string> Ids being built, to detect cycles. */
    private array $resolving = [];

    public function __construct()
    {
        $this->instances[self::class] = $this;
        $this->instances[ContainerInterface::class] = $this;
        $this->instances[PsrContainerInterface::class] = $this;
    }

    public function set(string $id, mixed $value): void
    {
        unset($this->factories[$id], $this->shared[$id]);
        $this->instances[$id] = $value;
    }

    /** @param (Closure(ContainerInterface): mixed)|string|null $concrete */
    public function bind(string $id, Closure|string|null $concrete = null, bool $shared = false): void
    {
        unset($this->instances[$id]);
        $this->factories[$id] = $this->toFactory($id, $concrete ?? $id);
        $this->shared[$id] = $shared;
    }

    /** @param (Closure(ContainerInterface): mixed)|string|null $concrete */
    public function singleton(string $id, Closure|string|null $concrete = null): void
    {
        $this->bind($id, $concrete, true);
    }

    public function bound(string $id): bool
    {
        return array_key_exists($id, $this->instances) || isset($this->factories[$id]);
    }

    public function has(string $id): bool
    {
        return $this->bound($id) || $this->isInstantiable($id);
    }

    public function get(string $id): mixed
    {
        if (array_key_exists($id, $this->instances)) {
            return $this->instances[$id];
        }

        if (isset($this->factories[$id])) {
            $factory = $this->factories[$id];
            $value = $this->guard($id, fn (): mixed => $factory($this));
            if ($this->shared[$id] ?? false) {
                $this->instances[$id] = $value;
            }

            return $value;
        }

        if (class_exists($id)) {
            $object = $this->guard($id, fn (): object => $this->build($id, []));
            if ((new ReflectionClass($id))->getAttributes(Singleton::class) !== []) {
                $this->instances[$id] = $object;
            }

            return $object;
        }

        throw NotFoundException::forId($id);
    }

    public function make(string $class, array $parameters = []): object
    {
        if (!class_exists($class)) {
            throw NotFoundException::forId($class);
        }

        return $this->guard($class, fn (): object => $this->build($class, $parameters));
    }

    public function call(callable|array|string $callable, array $parameters = []): mixed
    {
        $function = new ReflectionFunction(Closure::fromCallable($this->toCallable($callable)));

        return $function->invokeArgs($this->resolveArguments($function, $parameters));
    }

    /**
     * @param Closure(ContainerInterface): mixed|string $concrete
     * @return Closure(ContainerInterface): mixed
     */
    private function toFactory(string $id, Closure|string $concrete): Closure
    {
        if ($concrete instanceof Closure) {
            return $concrete;
        }

        if ($concrete !== $id) {
            return static fn (ContainerInterface $container): mixed => $container->get($concrete);
        }

        return function () use ($id): object {
            if (!class_exists($id)) {
                throw NotFoundException::forId($id);
            }

            return $this->build($id, []);
        };
    }

    /**
     * @template R
     * @param Closure(): R $producer
     * @return R
     */
    private function guard(string $id, Closure $producer): mixed
    {
        if (in_array($id, $this->resolving, true)) {
            throw ContainerException::circularDependency([...$this->resolving, $id]);
        }

        $this->resolving[] = $id;
        try {
            return $producer();
        } finally {
            array_pop($this->resolving);
        }
    }

    /**
     * @template T of object
     * @param class-string<T> $class
     * @param array<string, mixed> $parameters
     * @return T
     */
    private function build(string $class, array $parameters): object
    {
        $reflection = new ReflectionClass($class);
        if (!$reflection->isInstantiable()) {
            throw ContainerException::notInstantiable($class);
        }

        $constructor = $reflection->getConstructor();
        if ($constructor === null) {
            return $reflection->newInstance();
        }

        return $reflection->newInstanceArgs($this->resolveArguments($constructor, $parameters));
    }

    /**
     * @param array<string, mixed> $parameters
     * @return list<mixed>
     */
    private function resolveArguments(ReflectionFunctionAbstract $function, array $parameters): array
    {
        $arguments = [];
        foreach ($function->getParameters() as $parameter) {
            if ($parameter->isVariadic()) {
                break;
            }
            $arguments[] = $this->resolveParameter($parameter, $parameters);
        }

        return $arguments;
    }

    /** @param array<string, mixed> $parameters */
    private function resolveParameter(ReflectionParameter $parameter, array $parameters): mixed
    {
        $name = $parameter->getName();
        if (array_key_exists($name, $parameters)) {
            return $parameters[$name];
        }

        $inject = $parameter->getAttributes(Inject::class)[0] ?? null;
        if ($inject !== null) {
            return $this->get($inject->newInstance()->id);
        }

        $type = $parameter->getType();
        if ($type instanceof ReflectionNamedType && !$type->isBuiltin()) {
            // Reflection reports a "self" type literally; resolve it to the declaring class.
            $class = ltrim((string) $type, '?');
            if (strtolower($class) === 'self' && ($declaring = $parameter->getDeclaringClass()) !== null) {
                $class = $declaring->getName();
            }

            if (array_key_exists($class, $parameters)) {
                return $parameters[$class];
            }
            foreach ($parameters as $value) {
                if ($value instanceof $class) {
                    return $value;
                }
            }
            // Optional dependencies are only filled from explicit registrations,
            // so a default (often null) is never replaced by an autowired object.
            if ($this->bound($class) || (!$parameter->isDefaultValueAvailable() && $this->has($class))) {
                return $this->get($class);
            }
        }

        if ($parameter->isDefaultValueAvailable()) {
            return $parameter->getDefaultValue();
        }
        if ($type !== null && $type->allowsNull()) {
            return null;
        }

        throw ContainerException::unresolvableParameter($parameter);
    }

    private function toCallable(mixed $target): callable
    {
        if (is_string($target) && str_contains($target, '::')) {
            $target = explode('::', $target, 2);
        }

        if (is_array($target) && isset($target[0], $target[1]) && is_string($target[0]) && is_string($target[1])) {
            [$class, $method] = $target;
            if (
                class_exists($class)
                && method_exists($class, $method)
                && !(new ReflectionMethod($class, $method))->isStatic()
            ) {
                $target = [$this->get($class), $method];
            }
        } elseif (is_string($target) && !is_callable($target) && class_exists($target)) {
            $target = $this->get($target);
        }

        if (!is_callable($target)) {
            throw ContainerException::notCallable($target);
        }

        return $target;
    }

    private function isInstantiable(string $id): bool
    {
        return class_exists($id) && (new ReflectionClass($id))->isInstantiable();
    }
}
