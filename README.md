# AI Camera POS System

Simple full-stack **AI Camera Point of Sale** for small shops.

Cashiers photograph products with a phone camera → **Google Gemini** identifies them → the system matches **MySQL** catalog data (name, SKU, price, stock). AI never creates products or changes prices.

[![PHP](https://img.shields.io/badge/PHP-8%2B-777BB4?logo=php&logoColor=white)](https://www.php.net/)
[![MySQL](https://img.shields.io/badge/MySQL-8-4479A1?logo=mysql&logoColor=white)](https://www.mysql.com/)
[![License: MIT](https://img.shields.io/badge/License-MIT-yellow.svg)](LICENSE)

## Screenshots

Real captures from the local app:

| Login | Dashboard |
|-------|-----------|
| ![Login](docs/screenshots/login.png) | ![Dashboard](docs/screenshots/dashboard.png) |

| POS | Sales |
|-----|-------|
| ![POS](docs/screenshots/pos.png) | ![Sales](docs/screenshots/sales.png) |

## Features

| Role | Capabilities |
|------|----------------|
| **Admin** | Dashboard, products, categories, users, sales, cancel/delete orders, Gemini settings |
| **Cashier** | POS camera/AI scan, cart, checkout, receipt (50/58/80/112mm), sales history |

## Tech stack

- PHP 8+ (no Laravel / frameworks)
- MySQL + PDO prepared statements
- HTML5 / CSS3 / Vanilla JavaScript
- Bootstrap 5
- Google Gemini API

## Quick start

```bash
# 1. Clone
git clone https://github.com/YOUR_USERNAME/Ai_scan_pos_system.git
cd Ai_scan_pos_system

# 2. Config (Windows example)
copy config\database.example.php config\database.php
copy config\secrets.example.php config\secrets.php

# 3. Edit config/database.php → DB_PASS, BASE_PATH

# 4. Import DB
php database/setup_api.php

# 5. Open browser
# http://localhost/Ai_scan_pos_system/
```

Full guide: **[docs/SETUP.md](docs/SETUP.md)**

## Default logins

| Username | Password | Role |
|----------|----------|------|
| `admin` | `admin123` | Admin |
| `john` | `123456` | Cashier |

Change these after first login.

## Gemini API

1. Get a key: [Google AI Studio](https://aistudio.google.com/apikey)
2. Admin → **Settings** → paste key → select model → **Save**
3. Click **Test AI Connection**

Models:

- `gemini-3.7-flash`
- `gemini-3.5-flash-lite` (default)
- `gemini-3.1-flash-lite`

## Project structure

```text
Ai_scan_pos_system/
├── admin/                 # Dashboard, products, users, sales, settings
├── api/                   # Test Gemini
├── assets/                # CSS, JS
├── config/
│   ├── database.example.php
│   └── secrets.example.php
├── database/
│   ├── schema.sql
│   └── setup_api.php
├── docs/
│   ├── SETUP.md
│   └── screenshots/
├── includes/              # Auth, CSRF, Gemini helpers
├── pos/                   # POS, receipt, sales APIs
├── uploads/products/
├── LICENSE
└── README.md
```

## Security

**Hidden from GitHub (gitignored):**

- `config/database.php` — your MySQL password
- `config/secrets.php` — your Gemini API key

Copy from examples only:

```bash
copy config\database.example.php config\database.php
copy config\secrets.example.php config\secrets.php
```

Also:

- Password hashing (`password_hash`)
- PDO prepared statements
- CSRF protection
- Admin / cashier roles
- See [docs/SECURITY.md](docs/SECURITY.md)

## License

[MIT](LICENSE)
