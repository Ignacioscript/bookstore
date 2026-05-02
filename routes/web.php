<?php


global $router;

$router->get('/', 'HomeController@index');
$router->get('/books', 'BookController@index');