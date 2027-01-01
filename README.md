# 🗃️ PHP Database Manager

A small **PDO database helper class** for PHP and MySQL, plus a **user management demo page** that shows it in action: add users, list them and delete them, with no page reloads.

The `Database` class wraps one PDO connection and gives you short methods for the everyday work: `select`, `insert`, `update`, `delete`, `count`, raw prepared queries and transactions. Settings come from a `.env` file.

![PHP](https://img.shields.io/badge/PHP-777BB4?style=flat-square&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-4479A1?style=flat-square&logo=mysql&logoColor=white)
![PDO](https://img.shields.io/badge/PDO-prepared%20statements-555?style=flat-square)
![Bootstrap](https://img.shields.io/badge/Bootstrap-5.3-7952B3?style=flat-square&logo=bootstrap&logoColor=white)
![License: MIT](https://img.shields.io/badge/License-MIT-green?style=flat-square)

## 📑 Table of Contents

- [✨ Features](#-features)
- [📸 Screenshots](#-screenshots)
- [🧰 Tech Stack](#-tech-stack)
- [📂 Project Structure](#-project-structure)
- [🚀 Getting Started](#-getting-started)
- [🛠️ Using the Database Class](#️-using-the-database-class)
- [🛡️ Security](#️-security)
- [📜 License](#-license)
- [📬 Connect with Me](#-connect-with-me)

## ✨ Features

**Database class (`app/Core/Database.php`)**

- 🔌 **One PDO connection** to MySQL (`utf8mb4`), with exceptions on errors, associative arrays by default and real prepared statements (emulation off).
- 📖 **CRUD helpers:** `select()`, `insert()`, `update()`, `delete()` and `count()`. Values always go in as bound parameters.
- 🧾 **Raw queries:** `execute($sql, $params)` returns the `PDOStatement` for anything the helpers don't cover.
- 🔄 **Transactions:** `beginTransaction()`, `commit()`, `rollback()`.
- 🏷️ **Safe table and column names:** the helpers accept only plain names like `users` or `users.email` and quote them with backticks; anything else throws an `InvalidArgumentException`.
- 🔑 **CSRF helpers:** `generate_csrf_token()` and `verify_csrf_token()`.
- ⚙️ **`.env` configuration** through `vlucas/phpdotenv`; a missing setting throws an error that names it.

**Demo page (`public/index.php`)**

- 👥 **Users list** (ID, name, email) in a Bootstrap table.
- ➕ **Add a user** with a name and an email. The request is sent with `fetch()`, the new row appears at once and a SweetAlert2 dialog confirms it.
- 🗑️ **Delete a user** with one click, also without reloading the page.
- ⚠️ **Validation:** both fields are required (spaces only count as empty), at most 100 characters, and the email must be valid.
- 🚧 **Error page (`public/errors.php`)** for 400, 401, 403, 404 and 500, used by `.htaccess` as the Apache error document.
- 📱 **Works on phones:** long emails wrap so the Delete button stays on screen.

## 📸 Screenshots

### 🖥️ Desktop

| Users list | User added |
| :---: | :---: |
| ![Users list](./screenshots/01-users-list.webp) | ![User added](./screenshots/02-user-added.webp) |

| Validation error | Error page (404) |
| :---: | :---: |
| ![Validation error](./screenshots/04-validation-error.webp) | ![Error page](./screenshots/05-error-page-404.webp) |

### 📱 Mobile (390 px)

| Users list | User added | List after adding |
| :---: | :---: | :---: |
| ![Users list on mobile](./screenshots/01-users-list-mobile.webp) | ![User added on mobile](./screenshots/02-user-added-mobile.webp) | ![List after adding on mobile](./screenshots/03-list-after-add-mobile.webp) |

| Validation error | Error page (404) |
| :---: | :---: |
| ![Validation error on mobile](./screenshots/04-validation-error-mobile.webp) | ![Error page on mobile](./screenshots/05-error-page-404-mobile.webp) |

## 🧰 Tech Stack

| Part | Used |
| --- | --- |
| Language | PHP with the PDO MySQL driver |
| Database | MySQL / MariaDB |
| Configuration | [vlucas/phpdotenv](https://github.com/vlucas/phpdotenv) 5.8 (Composer) |
| Autoloading | Composer PSR-4 (`App\` → `app/`) |
| Front end | Bootstrap 5.3 and SweetAlert2 11 from a CDN, plain JavaScript (`fetch`) |
| Error page icons | Font Awesome 6 from a CDN |
| Web server | Apache with `mod_rewrite` (`.htaccess`), or PHP's built-in server for local work |

## 📂 Project Structure

```
php-database-manager/
├── app/
│   ├── Config/config.php     # loads .env, defines DB_* constants, timezone
│   └── Core/Database.php     # the Database class
├── assets/css/style.css      # small page styles
├── public/
│   ├── index.php             # user management demo page (+ JSON add/delete actions)
│   ├── errors.php            # error page for 400/401/403/404/500
│   └── favicon.ico
├── screenshots/              # README images
├── .env.example              # copy to .env
├── .htaccess                 # sends every request to /public, sets error pages
├── composer.json / composer.lock
└── database.sql              # creates the database and the users table
```

## 🚀 Getting Started

### Requirements

- PHP with the `pdo_mysql` extension
- MySQL or MariaDB
- Composer

### Setup

```bash
git clone https://github.com/Iqbolshoh/php-database-manager.git
cd php-database-manager
composer install
cp .env.example .env        # then set your own database user and password
mysql -u root -p < database.sql
```

`.env` holds four settings:

```dotenv
DB_SERVER=localhost
DB_USERNAME=root
DB_PASSWORD=
DB_NAME=php_database_manager
```

`database.sql` creates the `php_database_manager` database with one table:

| Column | Type |
| --- | --- |
| `id` | `INT AUTO_INCREMENT PRIMARY KEY` |
| `name` | `VARCHAR(100) NOT NULL` |
| `email` | `VARCHAR(100) NOT NULL` |

### Run

**Apache:** point the virtual host at the project folder. `.htaccess` rewrites every request to `public/` (CSS and images under `/assets` are served directly), so the demo opens at `/`.

**PHP built-in server:** serve the project folder and open the `public/` path:

```bash
php -S localhost:8000
# open http://localhost:8000/public/
```

## 🛠️ Using the Database Class

```php
<?php
require_once __DIR__ . '/vendor/autoload.php';

use App\Core\Database;

$db = new Database(); // reads the DB_* settings from .env
```

| Method | Returns | What it does |
| --- | --- | --- |
| `select($table, $columns = "*", $condition = "", $params = [])` | `array` | `SELECT columns FROM table [WHERE condition]`, all rows |
| `insert($table, $data)` | `string` | Inserts `['column' => value, ...]`, returns the new ID |
| `update($table, $data, $condition, $params = [])` | `int` | Updates the matching rows, returns how many changed |
| `delete($table, $condition, $params = [])` | `int` | Deletes the matching rows, returns how many were removed |
| `count($table, $condition = "", $params = [])` | `int` | Counts the matching rows |
| `execute($sql, $params = [])` | `PDOStatement` | Runs any SQL as a prepared statement |
| `beginTransaction()` / `commit()` / `rollback()` | `void` | Transaction control |
| `generate_csrf_token()` | `string` | Creates a token and stores it in `$_SESSION['csrf_token']` |
| `verify_csrf_token($token)` | `bool` | Checks a submitted token against the session |

### Examples

```php
// Read
$users = $db->select('users');
$user  = $db->select('users', 'id, name, email', 'email = ?', ['ali@example.com']);

// Create
$id = $db->insert('users', ['name' => 'Ali Valiyev', 'email' => 'ali@example.com']);

// Update
$changed = $db->update('users', ['email' => 'ali.valiyev@example.com'], 'id = ?', [$id]);

// Delete
$removed = $db->delete('users', 'id = ?', [$id]);

// Count
$total = $db->count('users');

// Anything else
$rows = $db->execute('SELECT * FROM users ORDER BY id DESC LIMIT ?', [5])->fetchAll();
```

### Transactions

```php
$db->beginTransaction();
try {
    $db->update('accounts', ['balance' => 900], 'id = ?', [1]);
    $db->update('accounts', ['balance' => 1100], 'id = ?', [2]);
    $db->commit();
} catch (PDOException $e) {
    $db->rollback();
    error_log($e->getMessage());
}
```

### Good to know

- **Conditions are raw SQL.** Write them with `?` placeholders and pass the values in `$params`; never build a condition from user input.
- **`$columns` takes plain column names only** (`"*"`, `"id, name"`, `"users.email"`). For aliases, functions like `COUNT(*)` or joins, use `execute()`.
- Query errors are thrown as `PDOException` with a `Query Error:` prefix. A failed connection is logged and the visitor only sees `Database connection error.` with HTTP 500.

## 🛡️ Security

- All values are sent as **prepared statement parameters**, and table and column names are checked before they reach the SQL.
- The demo page stores input as typed and **escapes it on output**; rows added by JavaScript are built with `textContent`, so a name like `<script>` is shown as text.
- **CSRF token** on both add and delete.
- The error page prints only one of its five known codes, never the raw URL value.
- Database errors are **logged, not shown** to the visitor.
- `.env` is in `.gitignore`; only `.env.example` is in the repository.

## 📜 License

This project is licensed under the [MIT License](./LICENSE).

## 📬 Connect with Me

💬 I love meeting new people and discussing tech, business, and creative ideas. Let's connect! You can reach me on these platforms:

<div align="center">

[![Website](https://img.shields.io/badge/Website-4285F4?style=for-the-badge&logo=googlechrome&logoColor=white)](https://iqbolshoh.uz)
[![Gmail](https://img.shields.io/badge/Gmail-EA4335?style=for-the-badge&logo=gmail&logoColor=white)](mailto:iilhomjonov777@gmail.com)
[![GitHub](https://img.shields.io/badge/GitHub-181717?style=for-the-badge&logo=github&logoColor=white)](https://github.com/iqbolshoh)
[![LinkedIn](https://img.shields.io/badge/LinkedIn-0A66C2?style=for-the-badge&logo=linkedin&logoColor=white)](https://linkedin.com/in/iqbolshoh)
[![Telegram](https://img.shields.io/badge/Telegram-26A5E4?style=for-the-badge&logo=telegram&logoColor=white)](https://t.me/+998997799333)
[![WhatsApp](https://img.shields.io/badge/WhatsApp-25D366?style=for-the-badge&logo=whatsapp&logoColor=white)](https://wa.me/998997799333)
[![Instagram](https://img.shields.io/badge/Instagram-E4405F?style=for-the-badge&logo=instagram&logoColor=white)](https://instagram.com/iqbolshoh.dev)
[![X](https://img.shields.io/badge/X-000000?style=for-the-badge&logo=x&logoColor=white)](https://x.com/iqbolshoh_dev)
[![YouTube](https://img.shields.io/badge/YouTube-FF0000?style=for-the-badge&logo=youtube&logoColor=white)](https://www.youtube.com/@iqbolshoh_dev)

</div>
