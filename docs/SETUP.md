# Setup Guide

## 1. Requirements

- PHP 8+
- MySQL 5.7+ / 8+
- Apache (XAMPP recommended on Windows)
- PHP extensions: `pdo_mysql`, `curl`, `fileinfo`, `json`
- Google Gemini API key: https://aistudio.google.com/apikey

## 2. Clone & configure

```bash
git clone https://github.com/YOUR_USERNAME/Ai_scan_pos_system.git
cd Ai_scan_pos_system
```

Copy example configs (do **not** commit real passwords or API keys):

```bash
copy config\database.example.php config\database.php
copy config\secrets.example.php config\secrets.php
```

Edit `config/database.php`:

- `DB_PASS` — your MySQL password
- `BASE_PATH` — e.g. `/Ai_scan_pos_system`

Optional: put Gemini key in Admin → Settings, or in `config/secrets.php`.

## 3. Database

Start MySQL, then:

```bash
php database/setup_api.php
```

Or import `database/schema.sql` with phpMyAdmin.

## 4. Run

Open:

```text
http://localhost/Ai_scan_pos_system/
```

## 5. Default accounts

| Username | Password | Role |
|----------|----------|------|
| `admin` | `admin123` | Admin |
| `john` | `123456` | Cashier |

Change passwords after first login.

## 6. Gemini

1. Login as admin → **Settings**
2. Paste API key → choose model → **Save**
3. Click **Test AI Connection**

Models used in this project:

- `gemini-3.7-flash`
- `gemini-3.5-flash-lite`
- `gemini-3.1-flash-lite`

## 7. Security checklist before GitHub

- [ ] `config/database.php` is gitignored (real password stays local)
- [ ] `config/secrets.php` is gitignored (API key stays local)
- [ ] Only `*.example.php` files are committed
- [ ] Rotate any API key that was ever pasted in chat or committed by mistake
