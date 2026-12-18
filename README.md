# Task Manager

Back-End Web Programming 2 - homework project (PHP 8 / MySQL).

- **Live demo:** https://ilaha.alwaysdata.net/taskmanager/
- **Code:** everything is in the [`taskmanager/`](taskmanager) folder (detailed README [here](taskmanager/README.md))

A single-user task manager: tasks with priority, status, difficulty, progress, deadline, several categories and tags each; a dashboard with filters, search, sorting and pagination; a drag-and-drop board; statistics with charts; archive, CSV export and a printable view.

![Dashboard](taskmanager/docs/dashboard.png)

## Technical overview

1. Plain PHP 8 with `strict_types`, no framework. Pages only read the request and print HTML; the logic is in `src/` (one class per table, a `TaskFilter` that turns URL parameters into a WHERE clause, `TaskRepository` for the CRUD and `StatsRepository` for the aggregates). Classes are autoloaded.
2. Database reused from my Databases course: TASK in the centre, lookup tables PRIORITY / STATUS / DIFFICULTY, and two many-to-many link tables TO_BELONG_TO (categories) and TASK_TAG (tags). Cascading foreign keys on the link tables, CHECK on Progress.
3. Business rules live in `Task::validate()` / `Task::applyRules()`, not in the pages, and are checked server-side even when the browser already validates.
4. Everything is filtered and counted in SQL (WHERE, GROUP BY, COUNT, SUM, AVG, LEFT JOIN); PHP only encodes the results as JSON for Chart.js. A task and its links are saved in a transaction.
5. Security: PDO prepared statements with emulation off, whitelisted sort columns, `htmlspecialchars` on every output, CSRF token on every form, HttpOnly + SameSite session cookie, checked redirect targets, `.htaccess` blocking `config/`, `src/`, `includes/` and `sql/`.
6. Credentials are not in the repo: `config/config.php` holds the localhost values, the server uses a git-ignored `config/config.local.php` and a MySQL user with rights on this database only.
7. Works without JavaScript; JS adds the drag-and-drop board (AJAX, rules re-checked in PHP), tag autocomplete and charts with a table fallback. Light/dark theme, responsive, self-hosted fonts.

## Database model

The model (CDM, LDM, relational schema, data dictionary) is in [`taskmanager/sql/model/`](taskmanager/sql/model), the SQL in [`taskmanager/sql/taskmanager.sql`](taskmanager/sql/taskmanager.sql).

| Conceptual (Chen) | Logical (cardinalities) | Relational schema |
|---|---|---|
| ![CDM](taskmanager/sql/model/Ilaha_Algayeva_CDM_graph.png) | ![LDM](taskmanager/sql/model/Ilaha_Algayeva_LDM_graph.png) | ![Relational](taskmanager/sql/model/Ilaha_Algayeva_Relational_Schema_graph.png) |

## Run it

**Locally (XAMPP):** create a database `taskmanager`, import `taskmanager/sql/taskmanager.sql`, then from the `taskmanager` folder run `php -S localhost:8000` and open http://localhost:8000. The default `config/config.php` is `localhost / root / no password`.

**On Alwaysdata:** create a database and a user with rights on it, import the SQL in phpMyAdmin, upload `taskmanager/` into `www/` (hidden `.htaccess` files included), then copy `config/config.local.example.php` to `config/config.local.php` on the server and fill in the real credentials.

## Author

Ilaha Algayeva - UFAZ, L2 - December 2026
