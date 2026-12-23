# MyTraining

A course registration website built with PHP, SQLite, CSS and a little JavaScript. No framework.

## Features
- Public site: module catalogue, registration (1 or 2 modules), contact form
- Admin portal: search, statistics, edit and delete registrations, read messages
- Security: hashed passwords, prepared statements, CSRF tokens, output escaping, login rate limit

## Run it
Requires PHP 8.1+ with the `pdo_sqlite` extension.

```bash
php bin/create-admin.php admin
php -S localhost:8000 -t public
```

Site: http://localhost:8000 · Admin: http://localhost:8000/admin/login.php

The database is created automatically in `data/mytraining.sqlite` (ignored by Git).

## Structure
- `public/`: pages and assets (the only folder served)
- `src/`: database, security and shared layout
- `bin/`: command-line tools
