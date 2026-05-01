# Chapter 3: The MVC Implementation

With our routing and database layers established, it's time to bring the "V" (View) and "C" (Controller) of MVC to life. In this chapter, we will create a base layout for our application, update our `HomeController` to render a view, and finally see a real page in the browser!

---

## 1. Creating a Base Layout (`resources/views/layouts/app.php`)

A base layout is a wrapper for our site's content. It contains the common HTML structure like the `<head>`, navigation bar, and footer. Our individual page views will then be "injected" into this layout. This is a powerful way to keep our application's look and feel consistent without repeating code.

Create the directory `resources/views/layouts/` and inside it, create the file `app.php`:

```php
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bookstore</title>

    <!-- A simple, modern CSS reset and some basic styling -->
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            line-height: 1.6;
            color: #333;
            max-width: 960px;
            margin: 40px auto;
            padding: 0 20px;
        }
        nav {
            border-bottom: 1px solid #eee;
            padding-bottom: 1rem;
            margin-bottom: 2rem;
        }
        nav a {
            margin-right: 1rem;
            text-decoration: none;
            color: #007bff;
        }
        nav a:hover {
            text-decoration: underline;
        }
        main {
            margin-top: 2rem;
        }
        h1 {
            font-size: 2.5rem;
        }
    </style>
</head>
<body>
    <header>
        <nav>
            <a href="/">Home</a>
            <a href="/books">Books</a>
        </nav>
    </header>

    <main>
        <!-- This is where the content from our other view files will be injected -->
        <?php echo $content; ?>
    </main>

    <footer>
        <p style="text-align: center; margin-top: 4rem; color: #aaa;">&copy; <?php echo date('Y'); ?> Bookstore</p>
    </footer>
</body>
</html>
```

### Explanation:

*   This is a standard HTML5 boilerplate.
*   We've included some basic inline CSS for a clean, modern look. In a larger project, this would be in a separate `.css` file in the `public/assets` directory.
*   The most important part is `<?php echo $content; ?>`. This is our placeholder. We will create a `$content` variable in our other view files, and its value will be displayed here.

---

## 2. Creating the Home Page View (`resources/views/home.php`)

Now, let's create the specific view for our home page. This file will only contain the HTML unique to the home page. We'll use PHP's output buffering to capture this HTML and store it in the `$content` variable that our layout file expects.

Create the file `resources/views/home.php`:

```php
<?php
// Start output buffering. Any HTML output from this point on will be captured.
ob_start();
?>

<h1>Welcome to the Bookstore!</h1>
<p>This is the home page of our custom PHP MVC application.</p>

<?php
// Get the captured content from the buffer and clean the buffer.
$content = ob_get_clean();

// Include the base layout file. The layout file will now have access to the $content variable.
require base_path('resources/views/layouts/app.php');
?>
```

### Explanation:

*   **`ob_start()`**: This PHP function turns on output buffering. It tells PHP, "Don't send any output to the browser just yet. Instead, hold it in a memory buffer."
*   **`ob_get_clean()`**: This function does two things:
    1.  It gets all the content that has been buffered since `ob_start()` was called (in our case, the `<h1>` and `<p>` tags).
    2.  It clears the buffer and turns off output buffering.
*   We store the captured HTML in our `$content` variable.
*   Finally, we `require` our `app.php` layout. When the layout file is executed, it will find the `$content` variable we just created and echo it in the correct place. This is a simple but effective templating technique.

---

## 3. Creating the `HomeController` (`app/Controllers/HomeController.php`)

We've already told our router to use `HomeController` for the `/` route. Now, let's create it and make it render our new home page view.

Create the directory `app/Controllers/` and inside it, create the file `HomeController.php`:

```php
<?php

declare(strict_types=1);

namespace App\\Controllers;

class HomeController
{
    /**
     * Show the home page.
     */
    public function index()
    {
        // The view() function is our global helper from Chapter 1.
        // It will require the 'resources/views/home.php' file.
        view('home');
    }
}
```

### Explanation:

*   **`namespace App\Controllers;`**: We place our controller in the `App\Controllers` namespace, following the PSR-4 standard our autoloader expects.
*   **`public function index()`**: This is the method that will be called by our router for the `/` route.
*   **`view('home')`**: We use the global `view()` helper function we created in Chapter 1. This function will look for `resources/views/home.php`, and `require` it, kicking off the output buffering process we defined in that file.

---

## 4. Creating an Error View (`resources/views/errors/404.php`)

Our router's `abort()` method tries to load an error view. Let's create a simple one for `404 Not Found` errors.

Create the directory `resources/views/errors/` and inside it, create the file `404.php`:

```php
<?php ob_start(); ?>

<h1>404 - Page Not Found</h1>
<p>Sorry, the page you are looking for does not exist.</p>

<?php
$content = ob_get_clean();
require base_path('resources/views/layouts/app.php');
?>
```
*This uses the same output buffering technique to wrap the error message in our standard site layout.*

---

## Run It!

Now for the moment of truth. Make sure your PHP server is still running from Chapter 1:

```bash
php -S localhost:8000 -t public
```

*   Visit `http://localhost:8000`. You should now see your styled home page, rendered through the layout!
*   Visit `http://localhost:8000/some-non-existent-page`. You should see your styled 404 error page.

You have successfully implemented the basic MVC flow! You have a route that maps to a controller, which in turn renders a view inside a common layout. This is a huge milestone. In the next chapter, we'll build the authentication system.
