<?php

declare(strict_types=1);

namespace App\Core;

class Router
{
    protected $routes = [];

    protected function add(string $method, string $uri, string $controller)
    {
        return [
            'uri' => $uri,
            'controller' => $controller,
            'method' => $method
        ];
    }

    public function get(string $uri, string $controller)
    {
        return $this->add('GET', $uri, $controller);
    }

    public function post(string $uri, string $controller)
    {
        return $this->add('POST', $uri, $controller);
    }

    public function delete(string $uri, string $controller)
    {
        return $this->add('DELETE', $uri, $controller);
    }

    public function put(string $uri, string $controller)
    {
        return $this->add('PUT', $uri, $controller);
    }

    public function patch(string $uri, string $controller)
    {
        return $this->add('PATCH', $uri, $controller);
    }

    // The main method to dispatch the request
    // before php8 way
    public function route(string $uri, string $method)
    {
        foreach ($this->routes as $route) {
            if($route['uri'] === $uri && $route['method'] === strtoupper($method)) {

                $controllerParts = explode('@', $route['controller']);
                $controllerClass = "App\Controller\{$controllerParts[0]}";
                $controllerMethod = $controllerParts[1] ?? 'index';

                $controllerInstance = new $controllerClass();
                return $controllerInstance->$controllerMethod();
            }
        }
        $this->abort();
    }

    // php 8+ way
    public function routeN($uri, $method)
    {
        foreach ($this->routes as $route) {
            if ($route['uri'] === $uri && $route['method'] === strtoupper($method)) {

                // $route['controller'] is now an array: [BookController::class, 'index']
                [$class, $methodName] = $route['controller'];

                // 1. The Class part is already a full namespace string
                // 2. Instantiate and Call
                $controllerInstance = new $class();

                return $controllerInstance->$methodName();
            }
        }

        $this->abort();
    }


    protected function abort(int $code = 404)
    {
        http_response_code($code);
        view("errors/{$code}");
        die();
    }
}