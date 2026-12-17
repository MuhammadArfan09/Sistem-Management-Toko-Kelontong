<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Router minimal: mencocokkan method + path ke [Controller::class, 'method'].
 */
final class Router
{
    /** @var array<string,array<string,array{0:class-string,1:string}>> */
    private array $routes = [];

    public function get(string $path, array $handler): void
    {
        $this->routes['GET'][$path] = $handler;
    }

    public function post(string $path, array $handler): void
    {
        $this->routes['POST'][$path] = $handler;
    }

    public function dispatch(string $method, string $uri): void
    {
        $path = parse_url($uri, PHP_URL_PATH) ?: '/';
        $path = '/' . trim($path, '/');

        $handler = $this->routes[$method][$path] ?? null;
        if ($handler === null) {
            http_response_code(404);
            View::render('pages/404', ['title' => 'Halaman tidak ditemukan']);
            return;
        }

        [$class, $action] = $handler;
        (new $class())->$action();
    }
}
