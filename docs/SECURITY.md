# Security notes (for GitHub)

## Never commit

These files stay on your PC only (listed in `.gitignore`):

| File | Why |
|------|-----|
| `config/database.php` | MySQL password |
| `config/secrets.php` | Gemini API key |
| `.env` | Any environment secrets |
| `uploads/products/*` | Shop product images |

Use only the example files in the repo:

- `config/database.example.php`
- `config/secrets.example.php`

## What is safe to publish

- Demo logins `admin` / `admin123` and `john` / `123456` (seed accounts for first install — change them after setup)
- Empty `gemini_api_key` in `database/schema.sql`
- Source code, docs, screenshots

## Before every push

```bash
git status
# Confirm config/database.php and config/secrets.php are NOT listed
```

If you ever committed a real key by mistake:

1. Rotate / revoke the Gemini key in [Google AI Studio](https://aistudio.google.com/apikey)
2. Change MySQL password if it was exposed
3. Remove the file from git history (`git filter-repo` / BFG) — deleting in a new commit is not enough if it was pushed before
