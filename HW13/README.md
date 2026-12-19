# Product Management System with Authentication — PHP Sessions & Cookies (Homework 13)

- **Student Name:** Nguyen Han Viet
- **Student ID:** 24070651
- **Course / Assignment:** INS3064 — Homework 13: Authentication System (Cookies & Sessions)
- **Date:** 2026-12-13

## Homework 13 Demo Video

- **Homework 13 demo:** `[Insert Homework 13 demo video link here]`

---

## Overview

This project extends the Homework 12 **Product Management System** (PHP OOP + MVC + MySQL + Bootstrap 5) with a complete **Cookie & Session Authentication System**. All product, category, and user profile features are protected behind session authentication, with persistent **Remember Me** support backed by cryptographically random SHA-256 hashed tokens.

> The standalone Homework 12 version is preserved in `D:\Xampp\htdocs\INS3064\product_app_hw12\`.

---

## Folder Structure

```text
product_app/
├── .htaccess                        # Rewrites root requests into public/
├── config/
│   └── database.php                 # Database connection config (product_app, utf8mb4)
├── sql/
│   └── schema.sql                   # categories, products, and users tables + sample data
├── public/
│   ├── .htaccess                    # Rewrites clean URLs to public/index.php
│   ├── index.php                    # Front controller: session_start, autoloader, Router dispatch
│   ├── css/
│   │   └── style.css                # Custom responsive styles complementing Bootstrap 5
│   └── uploads/
│       └── .gitkeep                 # Directory for uploaded product images
├── app/
│   ├── core/
│   │   ├── Auth.php                 # Static Auth helper: session, remember-me cookie, route guards
│   │   ├── Database.php             # Singleton PDO connection manager
│   │   └── Router.php               # Clean URL & ?route= dispatcher
│   ├── models/
│   │   ├── Model.php                # Abstract base model with protected PDO $db
│   │   ├── CategoryModel.php        # Category CRUD + product counts
│   │   ├── ProductModel.php         # Product CRUD + search, category filter, pagination
│   │   └── UserModel.php            # User CRUD + remember_token lookup & email/password updates
│   ├── controllers/
│   │   ├── AuthController.php       # Registration, login, logout (PRG + flash messages)
│   │   ├── UserController.php       # Protected profile, email update, and password change
│   │   ├── CategoryController.php   # Protected Category CRUD
│   │   └── ProductController.php    # Protected Product CRUD + secure image upload
│   └── views/
│       ├── layout.php               # Auth-aware Bootstrap 5 navbar + one-time $_SESSION['flash']
│       ├── auth/
│       │   ├── login.php            # Login form with "Remember me" checkbox
│       │   └── register.php         # Registration form with sticky fields & validation
│       ├── user/
│       │   ├── profile.php          # User account details & email update form
│       │   └── change-password.php  # Change password form with current password check
│       ├── categories/
│       │   ├── index.php
│       │   ├── create.php
│       │   └── edit.php
│       └── products/
│           ├── index.php
│           ├── create.php
│           └── edit.php
└── README.md
```

---

## Authentication & Security Architecture (Homework 13)

1. **Password Hashing (`password_hash` & `password_verify`):**
   User passwords are never stored in plaintext. Registration and password updates hash passwords using `password_hash($password, PASSWORD_DEFAULT)` (bcrypt/argon2), and login/password changes verify them via `password_verify()`.
2. **Session Fixation Protection (`session_regenerate_id(true)`):**
   `public/index.php` calls `session_start()` before any output. Whenever a user logs in (`Auth::login()`), restores a session from a `remember_me` cookie (`Auth::validateRememberMe()`), or changes their password (`UserController::changePassword()`), PHP regenerates the session ID and deletes the old session file via `session_regenerate_id(true)`.
3. **Hashed "Remember Me" Cookie Token (`Auth::rememberMe` & `Auth::validateRememberMe`):**
   - Generates a 64-character hex token via `bin2hex(random_bytes(32))`.
   - Stores ONLY `hash('sha256', $token)` in `users.remember_token` so a leaked database cannot forge cookies.
   - Sends the raw token in an `HttpOnly`, `SameSite=Lax` cookie (`secure` enabled automatically on HTTPS, `false` on local HTTP) valid for 30 days.
   - On subsequent visits after the PHP session expires, `Auth::check()` calls `Auth::validateRememberMe()`, hashes the cookie token, matches it in the database, regenerates the session ID, and seamlessly restores the session. Invalid/tampered cookies are immediately expired.
4. **Complete Logout (`Auth::logout`):**
   Clears `users.remember_token` in MySQL, expires both the `remember_me` cookie and PHP session cookie, clears `$_SESSION`, calls `session_destroy()`, and redirects to `/login` with a one-time flash message.
5. **Protected Routes & Guest Guards:**
   - All product (`/`, `/products/*`), category (`/categories/*`), and user (`/profile`, `/change-password`) actions invoke `Auth::requireAuth()`, redirecting unauthenticated visitors to `/login` with an error flash alert.
   - `/login` and `/register` invoke `Auth::requireGuest()`, redirecting already authenticated users directly to `/products`.
6. **Profile & Password Management (`UserController`):**
   - `/profile` displays username, email, and registration date (`created_at`) and supports updating email (format + unique validation excluding current user ID).
   - `/change-password` verifies the current password before hashing and saving a new password (minimum 8 characters).
7. **Core Protections Preserved from HW 12:**
   PDO prepared statements for every SQL query, `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')` output escaping, `finfo` MIME + extension + 2 MB image upload checks, `ON DELETE SET NULL` category integrity, and POST-Redirect-GET with one-time `$_SESSION['flash']` alerts.

---

## Route Table

| Route | Method | Access | Controller Action | Description |
| --- | --- | --- | --- | --- |
| `/login` | `GET` / `POST` | Guest Only | `AuthController::showLogin` / `login` | Login form & credential verification |
| `/register` | `GET` / `POST` | Guest Only | `AuthController::showRegister` / `register` | Registration form & account creation |
| `/logout` | `GET` / `POST` | Any | `AuthController::logout` | Destroy session, clear token/cookie, redirect |
| `/profile` | `GET` / `POST` | Auth Required | `UserController::profile` / `updateEmail` | View profile & update email address |
| `/change-password` | `GET` / `POST` | Auth Required | `UserController::showChangePassword` / `changePassword` | Verify current password & set new password |
| `/` or `/products` | `GET` | Auth Required | `ProductController::index` | Paginated product catalog, search & filter |
| `/products/show?id=` | `GET` | Auth Required | `ProductController::show` | Single product detail view |
| `/products/create`, `/products/store` | `GET` / `POST` | Auth Required | `ProductController::create` / `store` | Add product with optional image upload |
| `/products/edit?id=`, `/products/update` | `GET` / `POST` | Auth Required | `ProductController::edit` / `update` | Edit product & replace/remove image |
| `/products/delete` | `POST` | Auth Required | `ProductController::delete` | Delete product & uploaded image |
| `/categories` | `GET` | Auth Required | `CategoryController::index` | List categories with product counts |
| `/categories/create`, `/categories/store` | `GET` / `POST` | Auth Required | `CategoryController::create` / `store` | Create new category |
| `/categories/edit?id=`, `/categories/update` | `GET` / `POST` | Auth Required | `CategoryController::edit` / `update` | Update existing category |
| `/categories/delete` | `POST` | Auth Required | `CategoryController::delete` | Delete category (`ON DELETE SET NULL`) |

---

## Setup & Installation (XAMPP on Windows)

1. Start **Apache** and **MySQL** in the XAMPP Control Panel.
2. Import the database schema (creates `categories`, `products`, and `users` tables plus sample data):
   ```powershell
   D:\Xampp\mysql\bin\mysql.exe -u root -e "source D:/Xampp/htdocs/INS3064/product_app/sql/schema.sql"
   ```
3. Open http://localhost/INS3064/product_app/ in your browser.
   - Unauthenticated visitors are automatically redirected to `/login`.
   - Click **Register** to create an account, then sign in to access Products, Categories, Profile, and Change Password.
