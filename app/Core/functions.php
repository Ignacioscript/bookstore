<?php

declare(strict_types=1);


/**
 * Generates an absolute path from a path relative to the project root.
 *
 * @param string $path The relative path.
 * @return string The absolute path.
 */
function base_path($path): string
{
    return BASE_PATH . $path;
};

function view(string $view, array $attributes = []): void
{
    extract($attributes, EXTR_SKIP);
    $view_path = base_path('resources/views/' . $view . '.php');
    require $view_path;
}