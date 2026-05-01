# Chapter 1: Framework Core & The Front Controller

Welcome to the first hands-on chapter! Our goal here is to lay the foundational "skeleton" of our framework. We'll create the single entry point for all web requests, build a simple router to direct traffic, and define our first couple of routes.

---

## 1. The Front Controller (`public/index.php`)

Every modern framework has a single entry point, known as a "Front Controller." All requests from the browser will hit this one file first. This is a powerful pattern that centralizes request handling, ensuring that our application environment is always loaded consistently.

Create the file `public/index.php` and add the following code. We'll break down what each part does below.

```php
<?php

declare(strict_types=1);

// 1. Define a constant for the project's root directory
const BASE_PATH = __DIR__ . '/../';

// 2. Require the helper functions file
require BASE_PATH . 'app/Core/functions.php';

// 3. Register our class autoloader
spl_autoload_register(function ($class) {
    // Replaces the namespace separator `\` with a directory separator `/`
    // e.g., App\Core\Router becomes App/Core/Router
    $class = str_replace('\\\\', DIRECTORY_SEPARATOR, $class);

    // Require the corresponding .php file
    require base_path("{$class}.php");
});

// 4. Instantiate the router
$router = new \\App\\Core\\Router();

// 5. Load the route definitions
$routes = require base_path('routes/web.php');

// 6. Get the current request URI and method
$uri = parse_url($_SERVER['REQUEST_URI'])['path'];
$method = $_POST['_method'] ?? $_SERVER['REQUEST_METHOD'];

// 7. Route the request to the correct controller
$router->route($uri, $method);

```

### Code Breakdown:

1.  **`BASE_PATH`**: We define a global constant that points to the project's root directory. This is incredibly useful for requiring files with absolute paths, which prevents a lot of common `include` errors.
2.  **`require functions.php`**: We'll create this file next. It will contain simple helper functions available globally.
3.  **`spl_autoload_register`**: This is the magic of our application. Since we are not using Composer, we need a way to load classes automatically when they are first used. This function registers a custom autoloader. When you try to `new App\Core\Router()`, our function is triggered. It takes the class name (`App\Core\Router`), converts the namespace into a file path (`App/Core/Router.php`), and `require`s it. This mimics the PSR-4 autoloading standard.
4.  **`new \App\Core\Router()`**: We create an instance of our Router class, which we'll build in the next step.
5.  **`require base_path('routes/web.php')`**: We pull in our routes file. This file will contain all the URI patterns and the controllers they map to.
6.  **`$uri` and `$method`**: We parse the incoming request to get two key pieces of information: the path the user is trying to visit (e.g., `/`, `/books`) and the HTTP method (`GET`, `POST`). The `$_POST['_method']` part is a common trick to allow standard HTML forms (which only support GET and POST) to submit `PUT`, `PATCH`, or `DELETE` requests by including a hidden input.
7.  **`$router->route()`**: Finally, we pass the URI and method to our router, which will handle the rest.

---

## 2. Helper Functions (`app/Core/functions.php`)

Let's create a dedicated file for simple helper functions. This keeps our code organized.

Create the file `app/Core/functions.php`:

```php
<?php

declare(strict_types=1);

/**
 * Generates an absolute path from a path relative to the project root.
 *
 * @param string $path The relative path.
 * @return string The absolute path.
 */
function base_path($path)
{
    return BASE_PATH . $path;
}

/**
 * Renders a view file and extracts data for it.
 *
 * @param string $view The view name (e.g., 'home', 'books/index').
 * @param array $attributes The data to pass to the view.
 * @return void
 */
function view($view, $attributes = [])
{
    // The extract function imports variables from an array into the current symbol table.
    // This makes the keys of the $attributes array available as variables in the view file.
    extract($attributes, EXTR_SKIP);

    require base_path('resources/views/' . $view . '.php');
}
```
*The `view()` helper will be used in later chapters, but it's good to create it now while we're setting up our core helpers.*

---

## 3. The Router (`app/Core/Router.php`)

The Router's job is to store all the possible routes of our application and figure out which controller to execute based on the incoming URI and method.

Create the file `app/Core/Router.php`:

```php
<?php

declare(strict_types=1);

namespace App\\Core;

class Router
{
    protected $routes = [];

    // Add a route to our routing table
    public function add($method, $uri, $controller)
    {
        $this->routes[] = [
            'uri' => $uri,
            'controller' => $controller,
            'method' => $method,
        ];
        return $this; // Allows for method chaining, e.g., $router->get()->post();
    }

    // Convenience methods for each HTTP verb
    public function get($uri, $controller)
    {
        return $this->add('GET', $uri, $controller);
    }

    public function post($uri, $controller)
    {
        return $this->add('POST', $uri, $controller);
    }

    public function delete($uri, $controller)
    {
        return $this->add('DELETE', $uri, $controller);
    }

    public function patch($uri, $controller)
    {
        return $this->add('PATCH', $uri, $controller);
    }

    public function put($uri, $controller)
    {
        return $this->add('PUT', $uri, $controller);
    }

    // The main method to dispatch the request
    public function route($uri, $method)
    {
        foreach ($this->routes as $route) {
            // Check if the URI and method match a registered route
            if ($route['uri'] === $uri && $route['method'] === strtoupper($method)) {

                // The controller string is 'HomeController@index'
                // We need to separate the class from the method
                $controllerParts = explode('@', $route['controller']);
                $controllerClass = "App\\Controllers\\{$controllerParts[0]}";
                $controllerMethod = $controllerParts[1] ?? 'index';

                // Create an instance of the controller and call the method
                $controllerInstance = new $controllerClass();
                return $controllerInstance->$controllerMethod();
            }
        }

        // If no route was found, show a 404 error
        $this->abort();
    }

    // Helper to show an error page
    protected function abort($code = 404)
    {
        http_response_code($code);
        view("errors/{$code}"); // Assumes you have a views/errors/404.php file
        die();
    }
}
```
*Note: This is a very basic router. In a later chapter, we will improve it to handle variable routes like `/books/1`.*

---

## 4. Defining Routes (`routes/web.php`)

This file is beautifully simple. Its only job is to define the application's endpoints. This gives you a great "at a glance" view of all the pages your application can serve.

Create the file `routes/web.php`:

```php
<?php

// The $router variable is available here because we are `require`ing this file
// from `public/index.php` where $router was defined.

$router->get('/', 'HomeController@index');
$router->get('/books', 'BookController@index');

// We will add more routes here as our application grows.
```

---

## 5. Running The Application

Your core routing is now set up! To see it in action, you need to run PHP's built-in web server. The `-t` flag is important—it sets the "document root" to your `public` directory, which is a security best practice. It ensures that no one can access your `app` or `config` files directly from the browser.

Open your terminal in the project's root directory and run:

```bash
php -S localhost:8000 -t public
```

If you open `http://localhost:8000` in your browser, you will see an error. **This is expected!** We have told the router to load `HomeController`, but we haven't created that file yet.

In the next chapter, we'll set up our database connection, and then we'll create the controllers and views to make this work. Great job!