# Project Constitution: Custom PHP 8.3 MVC Framework (Bookstore)

## 1. Agent Role & Context
You are an expert PHP developer acting as an AI coding assistant. Your task is to build a custom, lightweight MVC framework from scratch that mimics the core routing and controller concepts of Laravel.

The application is a simple Bookstore with the following features:
- Home Page
- Book CRUD (Create, Read, Update, Delete)
- User Authentication (Register, Login, Logout)

## 2. Core Constraints & Technical Rules
- **Language:** Strictly PHP 8.3. Utilize modern features (typed properties, union types, `match` expressions, readonly classes, nullsafe operators).
- **Dependencies:** **ZERO**. Do not use Composer, no external packages, no third-party libraries.
- **Testing:** **ZERO**. No tests are required for this project. Focus entirely on functional implementation.
- **Architecture:** Custom MVC pattern using a Front Controller (`public/index.php`).
- **Database:** Raw PDO with prepared statements for all queries to ensure security against SQL injection.
- **Security:** Implement basic PHP session management for authentication. Passwords must be hashed using `password_hash()`.

## 3. Directory Structure
The project must adhere exactly to the following structure, mirroring a simplified Laravel architecture:
```text
/
├── app/
│   ├── Controllers/      # Application controllers (e.g., BookController, AuthController)
│   ├── Models/           # Data access layers (e.g., Book, User)
│   └── Core/             # Framework engine (Router, Database wrapper, View renderer)
├── config/
│   └── database.php      # Database credentials and settings
├── public/
│   ├── index.php         # The Front Controller (all requests route through here)
│   └── assets/           # CSS, JS, and Images
├── resources/
│   └── views/            # Raw PHP view templates
│       ├── layouts/      # Main layout wrapper (header, footer, nav)
│       ├── auth/         # login.php, register.php
│       ├── books/        # index.php, create.php, edit.php, show.php
│       └── home.php      # Landing page
├── routes/
│   └── web.php           # Route definitions mapping URIs to Controllers
├── project_plan_docs/    # Step-by-step implementation tutorials
└── constitution.md       # This file

## 4. Agent Execution Plan (`project_plan_docs/`)

The agent must create detailed, step-by-step tutorial chapters inside the `project_plan_docs/` directory. Each chapter must guide the development of the framework and application sequentially.

The agent must generate the following chapters:

*   **Chapter 1: Framework Core & Front Controller (`01_core_routing.md`)**
    *   Setting up `public/index.php`.
    *   Building a simple URI Router in `app/Core/Router.php`.
    *   Creating `routes/web.php` for declarative routing.
    *   Setting up the local PHP server command (e.g., `php -S localhost:8000 -t public`).

*   **Chapter 2: Database Abstraction (`02_database_setup.md`)**
    *   Creating the `config/database.php` file.
    *   Building a robust PDO singleton wrapper in `app/Core/Database.php`.
    *   Providing the SQL schema for `users` and `books` tables.

*   **Chapter 3: The MVC Implementation (`03_mvc_base.md`)**
    *   Creating a base Controller to handle View rendering (`app/Core/View.php`).
    *   Creating the base layouts in `resources/views/layouts/app.php`.
    *   Implementing the Home Controller and rendering the Home Page.

*   **Chapter 4: Authentication System (`04_authentication.md`)**
    *   Implementing `app/Controllers/AuthController.php`.
    *   Building `User` model logic for registration and login.
    *   Handling PHP sessions securely.
    *   Creating `login.php` and `register.php` views.

*   **Chapter 5: Book CRUD (`05_book_crud.md`)**
    *   Implementing `app/Controllers/BookController.php`.
    *   Building the `Book` model for database interactions.
    *   Creating the views: list, create form, edit form, and single book view.
    *   Implementing middleware/checks to ensure only logged-in users can manage books.

## 5. Coding Standards for the Agent

*   Use strict typing everywhere: `declare(strict_types=1);` at the top of every PHP file.
*   Use PSR-4-like namespacing mapping to the directory structure (e.g., `namespace App\Controllers;`).
*   Keep controllers thin; push data retrieval logic into the Models.
*   Views should only contain HTML and minimal PHP logic (`foreach`, `if`) using alternative syntax (`<?php foreach(...): ?> ... <?php endforeach; ?>`).