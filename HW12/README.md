# Product Management System — PHP OOP, MVC & MySQL (Homework 12)

- **Student Name:** Nguyen Han Viet
- **Student ID:** 24070651
- **Course / Assignment:** INS3064 — Homework 12: Product Management System
- **Date:** 2026-12-13

## Homework 12 Demo Video

- **Homework 12 demo:** `[Insert Homework 12 demo video link here]`

---

## Overview

A full-stack **Product Management System** built with **PHP OOP + MVC**, **MySQL (PDO)**, and **Bootstrap 5**. It manages both **Categories** and **Products** with relational integrity (`ON DELETE SET NULL`), secure image uploads (`finfo` MIME validation + extension whitelist + 2 MB size cap), combined name search and category filtering, pagination (10 products per page), and POST-Redirect-GET flash messaging.

---

## Folder Structure

```text
product_app/
├── .htaccess                      # Rewrites root requests into public/
├── config/
│   └── database.php               # Database connection config (product_app, utf8mb4)
├── sql/
│   └── schema.sql                 # Database schema + 5 categories & 16 sample products
├── public/
│   ├── .htaccess                  # Rewrites clean URLs to public/index.php
│   ├── index.php                  # Front controller: session, autoloader, router dispatch
│   ├── css/
│   │   └── style.css              # Custom responsive styles complementing Bootstrap 5
│   └── uploads/
│       └── .gitkeep               # Directory storing uploaded product images
├── app/
│   ├── core/
│   │   ├── Database.php           # App\Core\Database (Singleton PDO manager)
│   │   └── Router.php             # App\Core\Router (clean URL & ?route= dispatcher)
│   ├── models/
│   │   ├── Model.php              # App\Models\Model (abstract base model)
│   │   ├── CategoryModel.php      # App\Models\CategoryModel (CRUD + product counts)
│   │   └── ProductModel.php       # App\Models\ProductModel (CRUD, search, filter, pagination)
│   ├── controllers/
│   │   ├── CategoryController.php # Category CRUD + PRG + flash messages
│   │   └── ProductController.php  # Product CRUD, detail view, pagination, secure uploads
│   └── views/
│       ├── layout.php             # Shared responsive Bootstrap 5 layout & flash alerts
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

## Architecture & Security Highlights

1. **Front Controller & Autoloader (`public/index.php`):**
   Starts the PHP session safely and uses `spl_autoload_register()` to load `App\Core\*`, `App\Models\*`, and `App\Controllers\*` classes automatically without manual `require` statements.
2. **Singleton PDO Database (`app/core/Database.php`):**
   Guarantees one shared PDO instance (`ERRMODE_EXCEPTION`, `FETCH_ASSOC`, `ATTR_EMULATE_PREPARES => false`) across all models via `Database::getInstance()->getConnection()`.
3. **Referential Integrity (`ON DELETE SET NULL`):**
   `products.category_id` references `categories.id` with `ON DELETE SET NULL`. Deleting a category preserves all existing products and automatically sets their `category_id` to `NULL`, which the UI renders cleanly as **Uncategorized**.
4. **Secure Image Uploads (`ProductController::validateImageFile`):**
   - Validates max size (`2 MB` / `2,097,152` bytes).
   - Enforces file extension whitelist (`jpg`, `jpeg`, `png`, `gif`).
   - Inspects actual binary MIME type via PHP `finfo` (`image/jpeg`, `image/png`, `image/gif`) and checks that the extension matches the MIME type.
   - Generates collision-resistant filenames (`uniqid('prod_', true) . '.' . $ext`) saved via `move_uploaded_file()` into `public/uploads/`.
   - Automatically deletes old uploaded files when a product image is replaced, removed, or the product is deleted.
5. **Pagination & Combined Search/Filter (`ProductModel`):**
   Uses `SELECT COUNT(*)` and `LIMIT :limit OFFSET :offset` with explicitly typed `PDO::PARAM_INT` bindings (10 products per page), preserving active `search` and `category_id` parameters across Previous / numbered / Next links.
6. **XSS & SQL Injection Defense:**
   Every SQL query uses PDO prepared statements, every output is escaped via `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`, and every state-changing POST follows the POST-Redirect-GET (PRG) pattern with one-time `$_SESSION` flash messages.

---

## Route Table

| Route | Method | Controller Action | Description |
| --- | --- | --- | --- |
| `/` or `/products` | `GET` | `ProductController::index` | Paginated product catalog with search & category filter |
| `/products/show?id=` | `GET` | `ProductController::show` | Single product detail page |
| `/products/create` | `GET` | `ProductController::create` | Add Product form |
| `/products/store` | `POST` | `ProductController::store` | Validate, upload image, and create product |
| `/products/edit?id=` | `GET` | `ProductController::edit` | Pre-filled Edit Product form with image preview |
| `/products/update` | `POST` | `ProductController::update` | Validate and update product / optional image replacement |
| `/products/delete` | `POST` | `ProductController::delete` | Delete product and remove uploaded image file |
| `/categories` | `GET` | `CategoryController::index` | List categories with product count |
| `/categories/create` | `GET` | `CategoryController::create` | Add Category form |
| `/categories/store` | `POST` | `CategoryController::store` | Create new category |
| `/categories/edit?id=` | `GET` | `CategoryController::edit` | Edit Category form |
| `/categories/update` | `POST` | `CategoryController::update` | Update existing category |
| `/categories/delete` | `POST` | `CategoryController::delete` | Delete category (`ON DELETE SET NULL` on products) |

---

## Setup & Installation (XAMPP on Windows)

1. Start **Apache** and **MySQL** in the XAMPP Control Panel.
2. Import the database schema and sample data (5 categories + 16 products):
   ```powershell
   D:\Xampp\mysql\bin\mysql.exe -u root -e "source D:/Xampp/htdocs/INS3064/product_app/sql/schema.sql"
   ```
3. Confirm database credentials in `config/database.php` (defaults: `localhost`, database `product_app`, user `root`, empty password, `utf8mb4`).
4. Open the application in your browser:
   - Root URL: `http://localhost/INS3064/product_app/`
   - Public entry URL: `http://localhost/INS3064/product_app/public/`
   - Query-param fallback example: `http://localhost/INS3064/product_app/public/index.php?route=/categories`
