<?php

declare(strict_types=1);

namespace ZiraPHP\Core\Container\Exception;

use Psr\Container\ContainerExceptionInterface;
use ReflectionParameter;
use RuntimeException;

class ContainerException extends RuntimeException implements ContainerExceptionInterface
{
    /** @param list<string> $chain */
    public static function circularDependency(array $chain): self
    {
        return new self('Circular dependency: ' . implode(' -> ', $chain) . '.');
    }

    public static function notInstantiable(string $class): self
    {
        return new self(sprintf('Class "%s" cannot be instantiated.', $class));
    }

    public static function unresolvableParameter(ReflectionParameter $parameter): self
    {
        $function = $parameter->getDeclaringFunction();
        $class = $parameter->getDeclaringClass();
        if ($function->isClosure()) {
            $owner = sprintf(
                'the closure at %s:%d',
                (string) $function->getFileName(),
                (int) $function->getStartLine(),
            );
        } else {
            $owner = ($class !== null ? $class->getName() . '::' : '') . $function->getName() . '()';
        }
        $type = $parameter->getType();

        return new self(sprintf(
            'Cannot resolve parameter %s$%s of %s: it has no default and nothing in the container matches.',
            $type !== null ? (string) $type . ' ' : '',
            $parameter->getName(),
            $owner,
        ));
    }

    public static function notCallable(mixed $target): self
    {
        return new self(sprintf('Cannot call a value of type %s.', get_debug_type($target)));
    }
}
