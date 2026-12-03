<?php

declare(strict_types=1);

namespace ZiraPHP\Core\Routing;

use InvalidArgumentException;
use Psr\Http\Server\MiddlewareInterface;
use RuntimeException;
use ZiraPHP\Interfaces\Routing\RouteInterface;

final class Route implements RouteInterface
{
    /** Matches "{name}" and "{name:regex}"; the regex may contain {m,n} quantifiers. */
    private const PLACEHOLDER = '~\{([A-Za-z_]\w*)(?::((?:[^{}]++|\{[^{}]*+\})++))?\}~';

    private const DEFAULT_CONSTRAINT = '[^/]+';

    /** @var list<string> */
    private readonly array $methods;

    private readonly string $path;

    /** @var non-empty-string */
    private readonly string $regex;

    /** @var array<string, string> Parameter name => constraint. */
    private readonly array $constraints;

    private ?string $name = null;

    /**
     * @param list<string> $methods
     * @param list<MiddlewareInterface|string> $middleware
     */
    public function __construct(
        array $methods,
        string $path,
        private readonly mixed $handler,
        private array $middleware = [],
    ) {
        if ($methods === []) {
            throw new InvalidArgumentException('A route needs at least one HTTP method.');
        }

        $this->methods = array_values(array_unique(array_map('strtoupper', $methods)));
        $this->path = self::normalizePath($path);
        [$this->regex, $this->constraints] = $this->compile($this->path);
    }

    /** "/" for empty paths; otherwise one leading slash and no trailing slash. */
    public static function normalizePath(string $path): string
    {
        $trimmed = trim($path, '/');

        return $trimmed === '' ? '/' : '/' . $trimmed;
    }

    public function getMethods(): array
    {
        return $this->methods;
    }

    public function getPath(): string
    {
        return $this->path;
    }

    public function getHandler(): mixed
    {
        return $this->handler;
    }

    public function getMiddleware(): array
    {
        return $this->middleware;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function name(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function middleware(MiddlewareInterface|string ...$middleware): static
    {
        foreach ($middleware as $item) {
            $this->middleware[] = $item;
        }

        return $this;
    }

    public function allowsMethod(string $method): bool
    {
        $method = strtoupper($method);

        return in_array($method, $this->methods, true)
            || ($method === 'HEAD' && in_array('GET', $this->methods, true));
    }

    /**
     * @param string $path A normalized, still URL-encoded path.
     * @return array<string, string>|null Decoded parameters, or null when the path does not match.
     */
    public function matchPath(string $path): ?array
    {
        if (preg_match($this->regex, $path, $matches) !== 1) {
            return null;
        }

        $parameters = [];
        foreach (array_keys($this->constraints) as $name) {
            $parameters[$name] = rawurldecode($matches[$name]);
        }

        return $parameters;
    }

    /** @param array<string, string|int|float> $parameters */
    public function generatePath(array $parameters = []): string
    {
        $used = [];
        $path = preg_replace_callback(
            self::PLACEHOLDER,
            function (array $match) use ($parameters, &$used): string {
                $name = $match[1];
                if (!array_key_exists($name, $parameters)) {
                    throw new InvalidArgumentException(sprintf(
                        'Missing parameter "%s" for route "%s".',
                        $name,
                        $this->name ?? $this->path,
                    ));
                }

                // Constraints apply to the URL-encoded value, exactly as when matching.
                $value = (string) $parameters[$name];
                $encoded = rawurlencode($value);
                if (preg_match('~^(?:' . $this->constraints[$name] . ')$~', $encoded) !== 1) {
                    throw new InvalidArgumentException(sprintf(
                        'Parameter "%s" = "%s" does not match "%s" in route "%s".',
                        $name,
                        $value,
                        $this->constraints[$name],
                        $this->name ?? $this->path,
                    ));
                }
                $used[$name] = true;

                return $encoded;
            },
            $this->path,
        );

        if ($path === null) {
            throw new RuntimeException(sprintf('Could not build a path for route "%s".', $this->path));
        }

        $query = array_diff_key($parameters, $used);

        return $query === [] ? $path : $path . '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
    }

    /** @return array{non-empty-string, array<string, string>} */
    private function compile(string $path): array
    {
        preg_match_all(self::PLACEHOLDER, $path, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);

        $regex = '';
        $constraints = [];
        $offset = 0;
        foreach ($matches as $match) {
            [$token, $position] = $match[0];
            $name = $match[1][0];
            $constraint = ($match[2][0] ?? '') !== '' ? $match[2][0] : self::DEFAULT_CONSTRAINT;

            if (isset($constraints[$name])) {
                throw new InvalidArgumentException(sprintf('Route "%s" uses parameter "%s" twice.', $path, $name));
            }
            if (@preg_match('~^(?:' . $constraint . ')$~', '') === false) {
                throw new InvalidArgumentException(sprintf(
                    'Parameter "%s" in route "%s" has an invalid pattern "%s".',
                    $name,
                    $path,
                    $constraint,
                ));
            }

            $regex .= preg_quote(substr($path, $offset, $position - $offset), '~')
                . '(?P<' . $name . '>' . $constraint . ')';
            $constraints[$name] = $constraint;
            $offset = $position + strlen($token);
        }
        $regex .= preg_quote(substr($path, $offset), '~');

        return ['~^' . $regex . '$~', $constraints];
    }
}
