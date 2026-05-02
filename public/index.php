<?php

declare(strict_types=1);

use App\Core\Router;

//echo "Hello from BookStore";
//die();
const BASE_PATH = __DIR__ . '/../';

require BASE_PATH . 'app/Core/functions.php';

// 1. Register the "Rule" (The Autoloader)
spl_autoload_register(function (string $class) {
    $path = base_path(str_replace('\\', DIRECTORY_SEPARATOR, $class) . '.php');

    if (file_exists($path)) {
        require $path;
    }
    // If it doesn't exist, we do nothing.
    // This allows OTHER autoloaders in the stack a chance to find it!
});

// 2. Trigger the Rule (The instantiation)
$router = new Router();

// 3. Load the route definitions
$routes = require base_path('routes/web.php');

// 4. Get the current request URI and method
$uri = parse_url($_SERVER['REQUEST_URI'])['path'];
$method = $_POST['_method'] ?? $_SERVER['REQUEST_METHOD'];

// 5. Route the request to the correct controller
$router->route($uri, $method);