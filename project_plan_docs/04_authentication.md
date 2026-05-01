# Chapter 4: The Authentication System

In this chapter, we will build a complete authentication system. This is a critical part of our application, as it will allow us to register new users, log them in, and protect certain pages (like creating or editing books) from public access. We will use PHP's native session handling to keep track of logged-in users.

---

## 1. The `User` Model (`app/Models/User.php`)

First, we need a "Model" to interact with our `users` table in the database. This class will contain all the logic for creating new users and finding existing ones.

Create the directory `app/Models/` and inside it, create the file `User.php`:

```php
<?php

declare(strict_types=1);

namespace App\\Models;

use App\\Core\\Database;
use PDO;

class User
{
    private PDO $db;

    public function __construct()
    {
        // Get the database connection from our singleton Database class
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * Create a new user in the database.
     *
     * @param string $name
     * @param string $email
     * @param string $password
     * @return bool
     */
    public function create(string $name, string $email, string $password): bool
    {
        // NEVER store plain text passwords. Always hash them.
        $hashedPassword = password_hash($password, PASSWORD_BCRYPT);

        $stmt = $this->db->prepare(
            "INSERT INTO users (name, email, password) VALUES (:name, :email, :password)"
        );

        return $stmt->execute([
            ':name' => $name,
            ':email' => $email,
            ':password' => $hashedPassword
        ]);
    }

    /**
     * Find a user by their email address.
     *
     * @param string $email
     * @return array|false
     */
    public function findByEmail(string $email): array|false
    {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE email = :email");
        $stmt->execute([':email' => $email]);
        return $stmt->fetch();
    }
}
```

### Explanation:

*   **`namespace App\Models;`**: We place our model in the `App\Models` namespace.
*   **`__construct()`**: The constructor gets the PDO connection object from our `Database` class and stores it.
*   **`create()`**: This method takes the user's name, email, and password.
    *   **`password_hash()`**: This is the most important line here. It's a built-in PHP function that securely hashes a password using a strong, one-way algorithm (BCRYPT). We **never** store passwords in plain text.
    *   **`prepare()` and `execute()`**: We use a prepared statement to safely insert the data. This is the best practice for preventing SQL injection.
*   **`findByEmail()`**: This method retrieves a single user record from the database based on their email address.

---

## 2. The Authentication Views

Next, let's create the HTML forms for registration and login.

### Registration View (`resources/views/auth/register.php`)

Create the directory `resources/views/auth/` and inside it, create the file `register.php`:

```php
<?php ob_start(); ?>

<h1>Create an Account</h1>

<form action="/register" method="POST">
    <div style="margin-bottom: 1rem;">
        <label for="name">Name</label><br>
        <input type="text" id="name" name="name" required>
    </div>
    <div style="margin-bottom: 1rem;">
        <label for="email">Email</label><br>
        <input type="email" id="email" name="email" required>
    </div>
    <div style="margin-bottom: 1rem;">
        <label for="password">Password</label><br>
        <input type="password" id="password" name="password" required>
    </div>
    <button type="submit">Register</button>
</form>

<?php
$content = ob_get_clean();
require base_path('resources/views/layouts/app.php');
?>
```

### Login View (`resources/views/auth/login.php`)

In the same `resources/views/auth/` directory, create the file `login.php`:

```php
<?php ob_start(); ?>

<h1>Login</h1>

<form action="/login" method="POST">
    <div style="margin-bottom: 1rem;">
        <label for="email">Email</label><br>
        <input type="email" id="email" name="email" required>
    </div>
    <div style="margin-bottom: 1rem;">
        <label for="password">Password</label><br>
        <input type="password" id="password" name="password" required>
    </div>
    <button type="submit">Login</button>
</form>

<?php
$content = ob_get_clean();
require base_path('resources/views/layouts/app.php');
?>
```

---

## 3. The `AuthController` (`app/Controllers/AuthController.php`)

This controller will orchestrate the authentication process. It will show the forms and handle the form submissions.

Create the file `app/Controllers/AuthController.php`:

```php
<?php

declare(strict_types=1);

namespace App\\Controllers;

use App\\Models\\User;

class AuthController
{
    // Show the user registration form
    public function showRegistrationForm()
    {
        view('auth/register');
    }

    // Handle the registration form submission
    public function register()
    {
        // Basic validation (in a real app, this would be more robust)
        $name = $_POST['name'];
        $email = $_POST['email'];
        $password = $_POST['password'];

        $userModel = new User();
        $userModel->create($name, $email, $password);

        // Redirect to the login page after successful registration
        header('Location: /login');
        exit();
    }

    // Show the user login form
    public function showLoginForm()
    {
        view('auth/login');
    }

    // Handle the login form submission
    public function login()
    {
        $email = $_POST['email'];
        $password = $_POST['password'];

        $userModel = new User();
        $user = $userModel->findByEmail($email);

        // Verify the user exists and the password is correct
        if ($user && password_verify($password, $user['password'])) {
            // Start the session
            session_start();

            // Store user ID in the session to mark them as logged in
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];

            // Redirect to a protected page (e.g., the book list)
            header('Location: /books');
            exit();
        } else {
            // If login fails, redirect back to the login page
            // In a real app, you'd show an error message
            header('Location: /login');
            exit();
        }
    }

    // Handle user logout
    public function logout()
    {
        session_start();
        session_unset(); // Unset all session variables
        session_destroy(); // Destroy the session

        header('Location: /');
        exit();
    }
}
```

### Explanation:

*   **`register()`**: This method takes the `POST` data from the registration form, creates a new `User` model, and calls the `create()` method. It then redirects the user to the login page.
*   **`login()`**: This is the core of the login logic.
    1.  It finds a user by the submitted email address.
    2.  It uses `password_verify()` to check if the submitted password, when hashed, matches the hashed password stored in the database. This is the secure way to verify a password without ever decrypting it.
    3.  If verification is successful, it calls `session_start()` and stores the user's ID in the `$_SESSION` superglobal. This is how we'll check if a user is logged in on subsequent requests.
    4.  It then redirects to the `/books` page.
*   **`logout()`**: This method destroys the user's session, effectively logging them out, and redirects them to the home page.
*   **`exit()`**: It's a good practice to call `exit()` immediately after a `header('Location: ...')` redirect to ensure no further code is executed.

---

## 4. Update Routes (`routes/web.php`)

Finally, let's add the routes for our authentication system to `routes/web.php`.

```php
<?php

// ... existing routes ...
$router->get('/', 'HomeController@index');
$router->get('/books', 'BookController@index'); // We'll build this controller soon

// Add these new authentication routes
$router->get('/register', 'AuthController@showRegistrationForm');
$router->post('/register', 'AuthController@register');
$router->get('/login', 'AuthController@showLoginForm');
$router->post('/login', 'AuthController@login');
$router->get('/logout', 'AuthController@logout');
```

---

## 5. Update the Layout to Show Login/Logout Links

Let's make our navigation bar smarter. It should show "Register" and "Login" links to guests, and a "Logout" link to logged-in users.

Update `resources/views/layouts/app.php`. You'll need to add `session_start()` at the very top of the file.

```php
<?php
// Start session on all pages to check login status
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <!-- ... head content ... -->
</head>
<body>
    <header>
        <nav>
            <a href="/">Home</a>
            <a href="/books">Books</a>

            <div style="float: right;">
                <?php if (isset($_SESSION['user_id'])): ?>
                    <span>Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?>!</span>
                    <a href="/logout">Logout</a>
                <?php else: ?>
                    <a href="/register">Register</a>
                    <a href="/login">Login</a>
                <?php endif; ?>
            </div>
        </nav>
    </header>

    <main>
        <?php echo $content; ?>
    </main>

    <!-- ... footer ... -->
</body>
</html>
```

### Explanation:

*   We add `session_start()` at the top so we can access `$_SESSION` variables on every page. `session_status() === PHP_SESSION_NONE` is a check to prevent starting a session if one is already active.
*   We then use a simple `if` statement to check if `$_SESSION['user_id']` is set.
*   If it is, we show a welcome message and a "Logout" link.
*   If not, we show the "Register" and "Login" links.

---

## Test Your Work

1.  Make sure your PHP server is running: `php -S localhost:8000 -t public`
2.  Go to `http://localhost:8000/register` and create an account.
3.  You should be redirected to the login page. Log in with your new credentials.
4.  You should be redirected to `/books` (it will be a 404 error for now, which is expected). Notice that the navigation bar now shows your name and a "Logout" link.
5.  Click "Logout". You should be returned to the home page, and the navigation should revert to showing "Register" and "Login".

Congratulations! You have a fully functional authentication system. In the final chapter, we'll build the book CRUD functionality that this system is designed to protect.
