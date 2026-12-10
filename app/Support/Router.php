<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Tiny router. Patterns use {name} placeholders matching one path segment.
 *
 * Route options:
 *   - access: 'user' (signed in), 'guest' (anyone), 'device' (remembered device, PIN screen)
 *   - csrf:   false to skip CSRF verification on POST (token-authenticated endpoints only)
 */
final class Router
{
    /** @var list<array{method: string, regex: string, handler: callable|array{0: class-string, 1: string}, options: array<string, mixed>}> */
    private array $routes = [];

    /** @param callable|array{0: class-string, 1: string} $handler */
    public function get(string $pattern, callable|array $handler, array $options = []): void
    {
        $this->add('GET', $pattern, $handler, $options);
    }

    /** @param callable|array{0: class-string, 1: string} $handler */
    public function post(string $pattern, callable|array $handler, array $options = []): void
    {
        $this->add('POST', $pattern, $handler, $options);
    }

    /** @param callable|array{0: class-string, 1: string} $handler */
    public function add(string $method, string $pattern, callable|array $handler, array $options = []): void
    {
        $this->routes[] = [
            'method' => strtoupper($method),
            'regex' => self::compile($pattern),
            'handler' => $handler,
            'options' => $options + ['access' => 'user', 'csrf' => true],
        ];
    }

    /**
     * @return array{status: int, handler?: callable|array{0: class-string, 1: string}, params?: array<string, string>, options?: array<string, mixed>, allow?: list<string>}
     */
    public function match(string $method, string $path): array
    {
        $allowed = [];
        foreach ($this->routes as $route) {
            if (preg_match($route['regex'], $path, $m) !== 1) {
                continue;
            }
            $methodMatches = $route['method'] === $method || ($method === 'HEAD' && $route['method'] === 'GET');
            if (!$methodMatches) {
                $allowed[] = $route['method'];
                continue;
            }
            $params = array_filter($m, 'is_string', ARRAY_FILTER_USE_KEY);

            return [
                'status' => 200,
                'handler' => $route['handler'],
                'params' => array_map('strval', $params),
                'options' => $route['options'],
            ];
        }

        return $allowed === []
            ? ['status' => 404]
            : ['status' => 405, 'allow' => array_values(array_unique($allowed))];
    }

    private static function compile(string $pattern): string
    {
        // preg_quote() turns "{name}" into "\{name\}"; replace those with named groups.
        $quoted = preg_quote(Request::normalizePath($pattern), '#');
        $regex = (string) preg_replace_callback(
            '/\\\\\{([a-z_][a-z0-9_]*)\\\\\}/i',
            static fn (array $m): string => '(?P<' . $m[1] . '>[^/]+)',
            $quoted
        );

        return '#^' . $regex . '$#';
    }
}
