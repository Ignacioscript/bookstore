# Chapter 5: Book CRUD Functionality

This is the final and most exciting chapter! We will bring everything we've built together to create the core feature of our application: full CRUD (Create, Read, Update, Delete) functionality for books. We will also implement route-level protection to ensure only logged-in users can manage books.

---

## 1. Improving the Router for Dynamic Routes

Our current router only matches exact URIs. We need to upgrade it to handle dynamic segments, like the `{id}` in `/books/edit/{id}`.

Update your `app/Core/Router.php` file. The main change is in the `route()` method.

```php
<?php

declare(strict_types=1);

namespace App\\Core;

class Router
{
    // ... (add, get, post, delete, patch, put methods remain the same) ...
    protected $routes = [];

    public function add($method, $uri, $controller)
    {
        $this->routes[] = [
            'uri' => $uri,
            'controller' => $controller,
            'method' => $method,
        ];
        return $this;
    }

    public function get($uri, $controller) { return $this->add('GET', $uri, $controller); }
    public function post($uri, $controller) { return $this->add('POST', $uri, $controller); }
    public function delete($uri, $controller) { return $this->add('DELETE', $uri, $controller); }
    public function patch($uri, $controller) { return $this->add('PATCH', $uri, $controller); }
    public function put($uri, $controller) { return $this->add('PUT', $uri, $controller); }

    public function route($uri, $method)
    {
        foreach ($this->routes as $route) {
            // Convert route URI to a regex pattern
            // e.g., /books/{id} becomes /^\/books\/([^\/]+)$/
            $pattern = preg_replace('/\\\{[a-zA-Z_]+\\\}/', '([^\/]+)', preg_quote($route['uri'], '/'));
            $pattern = '/^' . str_replace('/', '\\/', $pattern) . '$/';

            // Check if the current request URI and method match the route
            if (preg_match($pattern, $uri, $matches) && $route['method'] === strtoupper($method)) {
                // Remove the full URI match from the beginning of the matches array
                array_shift($matches);

                // Resolve and call the controller method, passing the captured params
                $controllerParts = explode('@', $route['controller']);
                $controllerClass = "App\\Controllers\\{$controllerParts[0]}";
                $controllerMethod = $controllerParts[1] ?? 'index';

                $controllerInstance = new $controllerClass();

                // Use call_user_func_array to pass the URL parameters (like the ID) to the method
                call_user_func_array([$controllerInstance, $controllerMethod], $matches);
                return; // Stop searching once a match is found
            }
        }

        $this->abort();
    }

    protected function abort($code = 404)
    {
        http_response_code($code);
        view("errors/{$code}");
        die();
    }
}
```

### Explanation of Changes:

*   **`preg_replace`**: We convert our simple route URI like `/books/{id}` into a regular expression. This regex can match dynamic values. `([^\/]+)` is a capturing group that matches any character except a forward slash.
*   **`preg_match`**: We now use `preg_match` to test the incoming URI against the generated regex pattern. If it matches, the captured parts (like the ID) are stored in the `$matches` array.
*   **`array_shift($matches)`**: The first element of `$matches` is the full string that matched the pattern. We only need the captured parameters, so we remove this first element.
*   **`call_user_func_array()`**: This powerful function calls a method on an object and passes an array of arguments to it. This is how we pass the captured `{id}` from the URL as a parameter to our controller methods (e.g., `edit($id)`).

---

## 2. The `Book` Model (`app/Models/Book.php`)

Now, let's create the model to handle all database operations for the `books` table.

Create the file `app/Models/Book.php`:

```php
<?php

declare(strict_types=1);

namespace App\\Models;

use App\\Core\\Database;
use PDO;

class Book
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    public function all(): array
    {
        return $this->db->query("SELECT * FROM books ORDER BY id DESC")->fetchAll();
    }

    public function find(int $id): array|false
    {
        $stmt = $this->db->prepare("SELECT * FROM books WHERE id = :id");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }

    public function create(string $title, string $author, string $description, int $userId): bool
    {
        $stmt = $this->db->prepare(
            "INSERT INTO books (title, author, description, user_id) VALUES (:title, :author, :description, :user_id)"
        );
        return $stmt->execute([
            ':title' => $title,
            ':author' => $author,
            ':description' => $description,
            ':user_id' => $userId
        ]);
    }

    public function update(int $id, string $title, string $author, string $description): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE books SET title = :title, author = :author, description = :description WHERE id = :id"
        );
        return $stmt->execute([
            ':id' => $id,
            ':title' => $title,
            ':author' => $author,
            ':description' => $description
        ]);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare("DELETE FROM books WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }
}
```
*This model provides a clean API for all the database operations we'll need: getting all books, finding one, creating, updating, and deleting.*

---

## 3. The `BookController` (`app/Controllers/BookController.php`)

This controller is the heart of our CRUD logic. It will use the `Book` model to interact with the database and render the appropriate views. It will also protect all its methods by checking for a user session.

Create or update the file `app/Controllers/BookController.php`:

```php
<?php

declare(strict_types=1);

namespace App\\Controllers;

use App\\Models\\Book;

class BookController
{
    private Book $bookModel;

    public function __construct()
    {
        $this->bookModel = new Book();

        // Protect all methods in this controller
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (!isset($_SESSION['user_id'])) {
            header('Location: /login');
            exit;
        }
    }

    // READ: Display a list of all books
    public function index()
    {
        $books = $this->bookModel->all();
        view('books/index', ['books' => $books]);
    }

    // CREATE (Part 1): Show the form to create a new book
    public function create()
    {
        view('books/create');
    }

    // CREATE (Part 2): Store the new book in the database
    public function store()
    {
        $this->bookModel->create($_POST['title'], $_POST['author'], $_POST['description'], $_SESSION['user_id']);
        header('Location: /books');
        exit;
    }

    // UPDATE (Part 1): Show the form to edit an existing book
    public function edit(int $id)
    {
        $book = $this->bookModel->find($id);
        // Add authorization: ensure the user owns this book (optional challenge)
        view('books/edit', ['book' => $book]);
    }

    // UPDATE (Part 2): Update the book in the database
    public function update(int $id)
    {
        $this->bookModel->update($id, $_POST['title'], $_POST['author'], $_POST['description']);
        header('Location: /books');
        exit;
    }

    // DELETE: Remove a book from the database
    public function destroy(int $id)
    {
        $this->bookModel->delete($id);
        header('Location: /books');
        exit;
    }
}
```

### Explanation:

*   **`__construct()`**: The constructor now contains our protection logic. It starts a session and checks if `$_SESSION['user_id']` is set. If not, it immediately redirects the user to the login page. This single check protects every single method in the controller.
*   **`index()`**: Gets all books from the model and passes them to the `books/index` view.
*   **`create()` / `store()`**: A two-part process. `create()` shows the form, and `store()` handles the POST request from that form.
*   **`edit()` / `update()`**: Another two-part process. `edit()` fetches the book data and shows the pre-filled form. `update()` handles the form submission to save the changes.
*   **`destroy()`**: Deletes the book and redirects back to the list.

---

## 4. The Book Views

Now, let's create the user interface for managing books.

### Book List (`resources/views/books/index.php`)

Create the directory `resources/views/books/` and the file `index.php`:

```php
<?php ob_start(); ?>

<h1>My Books</h1>
<a href="/books/create" style="margin-bottom: 1rem; display: inline-block;">+ Add New Book</a>

<ul style="list-style: none; padding: 0;">
    <?php foreach ($books as $book): ?>
        <li style="border: 1px solid #eee; padding: 1rem; margin-bottom: 1rem;">
            <h2 style="margin-top: 0;"><?php echo htmlspecialchars($book['title']); ?></h2>
            <p>by <?php echo htmlspecialchars($book['author']); ?></p>
            <p><?php echo nl2br(htmlspecialchars($book['description'])); ?></p>
            <div>
                <a href="/books/edit/<?php echo $book['id']; ?>">Edit</a>
                <form action="/books/delete/<?php echo $book['id']; ?>" method="POST" style="display:inline;" onsubmit="return confirm('Are you sure?');">
                    <input type="hidden" name="_method" value="DELETE">
                    <button type="submit" style="color: red; background: none; border: none; cursor: pointer; text-decoration: underline;">Delete</button>
                </form>
            </div>
        </li>
    <?php endforeach; ?>
</ul>

<?php
$content = ob_get_clean();
require base_path('resources/views/layouts/app.php');
?>
```

### Create Book Form (`resources/views/books/create.php`)

```php
<?php ob_start(); ?>

<h1>Add a New Book</h1>

<form action="/books" method="POST">
    <div style="margin-bottom: 1rem;">
        <label for="title">Title</label><br>
        <input type="text" id="title" name="title" required>
    </div>
    <div style="margin-bottom: 1rem;">
        <label for="author">Author</label><br>
        <input type="text" id="author" name="author" required>
    </div>
    <div style="margin-bottom: 1rem;">
        <label for="description">Description</label><br>
        <textarea id="description" name="description" rows="5"></textarea>
    </div>
    <button type="submit">Save Book</button>
</form>

<?php
$content = ob_get_clean();
require base_path('resources/views/layouts/app.php');
?>
```

### Edit Book Form (`resources/views/books/edit.php`)

```php
<?php ob_start(); ?>

<h1>Edit Book: <?php echo htmlspecialchars($book['title']); ?></h1>

<form action="/books/<?php echo $book['id']; ?>" method="POST">
    <input type="hidden" name="_method" value="PUT">
    <div style="margin-bottom: 1rem;">
        <label for="title">Title</label><br>
        <input type="text" id="title" name="title" value="<?php echo htmlspecialchars($book['title']); ?>" required>
    </div>
    <div style="margin-bottom: 1rem;">
        <label for="author">Author</label><br>
        <input type="text" id="author" name="author" value="<?php echo htmlspecialchars($book['author']); ?>" required>
    </div>
    <div style="margin-bottom: 1rem;">
        <label for="description">Description</label><br>
        <textarea id="description" name="description" rows="5"><?php echo htmlspecialchars($book['description']); ?></textarea>
    </div>
    <button type="submit">Update Book</button>
</form>

<?php
$content = ob_get_clean();
require base_path('resources/views/layouts/app.php');
?>
```

### Explanation of View Techniques:

*   **`htmlspecialchars()`**: We wrap all echoed data in `htmlspecialchars()` to prevent Cross-Site Scripting (XSS) attacks.
*   **Form Method Spoofing**: Notice the hidden input `<input type="hidden" name="_method" value="DELETE">`. HTML forms only support `GET` and `POST`. This is the trick we use to tell our Front Controller (`public/index.php`) that we intend for this to be a `DELETE` or `PUT` request, allowing us to use proper RESTful routing.

---

## 5. Finalize Routes (`routes/web.php`)

Finally, update `routes/web.php` to include all the new book CRUD routes.

```php
<?php

declare(strict_types=1);

// Home Page
$router->get('/', 'HomeController@index');

// Auth routes
$router->get('/register', 'AuthController@showRegistrationForm');
$router->post('/register', 'AuthController@register');
$router->get('/login', 'AuthController@showLoginForm');
$router->post('/login', 'AuthController@login');
$router->get('/logout', 'AuthController@logout');

// Book CRUD routes
$router->get('/books', 'BookController@index');
$router->get('/books/create', 'BookController@create');
$router->post('/books', 'BookController@store');
$router->get('/books/edit/{id}', 'BookController@edit');
$router->put('/books/{id}', 'BookController@update'); // Or use post and check _method
$router->delete('/books/delete/{id}', 'BookController@destroy'); // Or use post and check _method

```

---

## You're Done!

Congratulations! You have successfully built a complete, albeit simple, PHP MVC framework from scratch.

1.  Run your server: `php -S localhost:8000 -t public`
2.  Register an account and log in.
3.  Navigate to `/books`.
4.  You can now add, view, edit, and delete books.

This project covers the most fundamental concepts of modern web application development. You should be very proud of what you've accomplished. From here, you can explore adding more features, such as more robust validation, user roles, or API endpoints.
