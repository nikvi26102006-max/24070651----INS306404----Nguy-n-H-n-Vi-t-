# Contact Manager — PHP OOP & MVC (Homework 11)

- **Student Name:** Nguyen Han Viet
- **Student ID:** 24070651
- **Course / Assignment:** INS3064 — Homework 11: OOP & MVC Contact Manager
- **Date:** 2026-12-12

## Homework 11 Demo Video

- **Homework 11 demo:** `[Insert Homework 11 demo video link here]`

---

## Overview

This project refactors the procedural Homework 10 Contact Manager into a clean, modular **PHP Object-Oriented Programming (OOP) & Model-View-Controller (MVC)** web application backed by MySQL and PDO. All Homework 10 features are preserved, including full CRUD operations, search by name or email, safe column sorting, server-side validation, sticky form values, one-time session flash messages, and XSS/SQL-injection protections.

> The original procedural Homework 10 version is preserved separately in `D:\Xampp\htdocs\INS3064\contact_manager_hw10\`.

---

## Folder Structure

```text
contact_manager/
├── .htaccess                      # Rewrites root requests seamlessly to public/
├── setup.sql                      # Database schema and sample seed contacts
├── README.md                      # Project documentation and setup guide
├── config/
│   └── database.php               # Database connection constants and config array
├── public/
│   ├── .htaccess                  # Rewrites clean URLs to public/index.php
│   ├── index.php                  # Front controller: session, autoloader, router dispatch
│   └── css/
│       └── style.css              # Responsive pure CSS stylesheet
└── app/
    ├── core/
    │   ├── Database.php           # App\Core\Database (Singleton PDO manager)
    │   └── Router.php             # App\Core\Router (clean URL & ?route= dispatcher)
    ├── models/
    │   ├── Model.php              # App\Models\Model (abstract base model)
    │   └── ContactModel.php       # App\Models\ContactModel (prepared-statement CRUD)
    ├── controllers/
    │   └── ContactController.php  # App\Controllers\ContactController (HTTP actions & views)
    └── views/
        ├── layout.php             # Shared HTML layout, navigation, flash banner, footer
        └── contacts/
            ├── index.php          # Contact directory table, total count, search & sort
            ├── create.php         # Add contact form with sticky fields & error list
            ├── edit.php           # Edit contact form pre-filled with existing values
            └── delete.php         # GET confirmation card & POST delete form
```

---

## Architecture Overview

### 1. Front Controller & PSR-4-Style Autoloader (`public/index.php`)
All HTTP traffic enters through `public/index.php`. It starts the PHP session safely and registers a custom `spl_autoload_register()` callback that resolves namespaces automatically with zero manual `require`/`include` statements for classes:
- `App\Core\*` &rarr; `app/core/`
- `App\Models\*` &rarr; `app/models/`
- `App\Controllers\*` &rarr; `app/controllers/`

### 2. Singleton Database Connection (`app/core/Database.php`)
`App\Core\Database` implements the **Singleton Pattern**:
- `private static ?Database $instance` stores the single shared instance.
- `private function __construct()` loads `config/database.php` and opens one PDO connection (`ERRMODE_EXCEPTION`, `FETCH_ASSOC`, `ATTR_EMULATE_PREPARES => false`).
- `private function __clone()` and `__wakeup()` prevent duplicating the instance.
- `Database::getInstance()->getConnection()` returns the shared `PDO` object.

### 3. Routing (`app/core/Router.php`)
`App\Core\Router` supports both Apache `mod_rewrite` clean URLs and the `?route=` query parameter, dynamically computing the base URL so both `http://localhost/INS3064/contact_manager/` and `http://localhost/INS3064/contact_manager/public/` work seamlessly. Unknown routes return a clean **404 Not Found** page, and mismatched HTTP verbs return **405 Method Not Allowed**.

| Route (Short & Alias) | HTTP Method | Controller Action | Purpose |
| --- | --- | --- | --- |
| `/` or `/contacts` | `GET` | `ContactController::index` | List, search, and sort contacts |
| `/create` or `/contacts/create` | `GET` | `ContactController::create` | Show Add Contact form |
| `/store` or `/contacts/store` | `POST` | `ContactController::store` | Validate and insert new contact |
| `/edit` or `/contacts/edit` (`?id=`) | `GET` | `ContactController::edit` | Show pre-filled Edit Contact form |
| `/update` or `/contacts/update` | `POST` | `ContactController::update` | Validate and update existing contact |
| `/delete` or `/contacts/delete` (`?id=`) | `GET` / `POST` | `ContactController::delete` | GET confirmation page; POST deletes |

### 4. Models (`app/models/`)
- `Model` is an `abstract class` that initializes `protected PDO $db` from `Database::getInstance()->getConnection()`.
- `ContactModel` extends `Model` and encapsulates all SQL queries (`countAll`, `getAll`, `findById`, `emailExists`, `create`, `update`, `delete`) using PDO prepared statements and strict sort-column whitelisting.

### 5. Controller & Views (`app/controllers/`, `app/views/`)
- `ContactController` coordinates validation (`filter_var(..., FILTER_VALIDATE_EMAIL)`, uniqueness checks, length/group checks), one-time `$_SESSION` flash messages, redirects, and buffered view rendering inside `app/views/layout.php`.
- Views escape every dynamic output via `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`.

---

## Setup & Installation (XAMPP on Windows)

1. Start **Apache** and **MySQL** in the XAMPP Control Panel.
2. Import the database schema and sample data using phpMyAdmin or CLI:
   ```powershell
   D:\Xampp\mysql\bin\mysql.exe -u root -e "source D:/Xampp/htdocs/INS3064/contact_manager/setup.sql"
   ```
3. Verify database credentials in `config/database.php` (defaults: `localhost`, database `contact_manager`, user `root`, empty password, `utf8mb4`).
4. Open the application in your browser:
   - Root URL: `http://localhost/INS3064/contact_manager/`
   - Public entry URL: `http://localhost/INS3064/contact_manager/public/`
   - Query-param fallback example: `http://localhost/INS3064/contact_manager/public/index.php?route=/contacts/create`
