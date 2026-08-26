# Screenshots

These PNGs are **real captures** from the local running app (`http://localhost/Ai_scan_pos_system/`).

| File | Page |
|------|------|
| `login.png` | Login |
| `dashboard.png` | Admin dashboard |
| `pos.png` | POS |
| `sales.png` | Admin sales |

### Re-capture

With Apache running and Node.js installed:

```bash
cd scripts
npm install
npx playwright install chromium
node capture_screenshots.js
```
