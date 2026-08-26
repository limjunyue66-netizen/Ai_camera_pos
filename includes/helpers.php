<?php
/**
 * General helper functions
 */
require_once __DIR__ . '/../config/database.php';


function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function get_flashes(): array
{
    $flashes = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $flashes;
}

function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function money(float|string|null $amount): string
{
    $currency = get_setting('currency', 'RM');
    return $currency . number_format((float)$amount, 2);
}

function load_secrets(): array
{
    static $secrets = null;
    if ($secrets === null) {
        $file = __DIR__ . '/../config/secrets.php';
        $secrets = is_file($file) ? (require $file) : [];
        if (!is_array($secrets)) {
            $secrets = [];
        }
    }
    return $secrets;
}

function get_setting(string $key, ?string $default = null): ?string
{
    if (!isset($GLOBALS['_app_settings_cache']) || !is_array($GLOBALS['_app_settings_cache'])) {
        $GLOBALS['_app_settings_cache'] = [];
    }
    $cache = &$GLOBALS['_app_settings_cache'];
    if (array_key_exists($key, $cache)) {
        return $cache[$key];
    }
    try {
        $stmt = db()->prepare('SELECT setting_value FROM settings WHERE setting_key = ? LIMIT 1');
        $stmt->execute([$key]);
        $row = $stmt->fetch();
        $value = $row ? $row['setting_value'] : $default;
    } catch (Throwable $e) {
        $value = $default;
    }

    // Fall back to config/secrets.php when DB value is empty (useful for first setup)
    if (($value === null || $value === '') && in_array($key, ['gemini_api_key', 'gemini_model'], true)) {
        $secrets = load_secrets();
        if (!empty($secrets[$key])) {
            $value = (string)$secrets[$key];
        }
    }

    $cache[$key] = $value;
    return $cache[$key];
}

function set_setting(string $key, ?string $value): void
{
    $stmt = db()->prepare(
        'INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
    );
    $stmt->execute([$key, $value]);
    if (!isset($GLOBALS['_app_settings_cache']) || !is_array($GLOBALS['_app_settings_cache'])) {
        $GLOBALS['_app_settings_cache'] = [];
    }
    $GLOBALS['_app_settings_cache'][$key] = $value;
}

function audit_log(?int $userId, string $action, string $details = ''): void
{
    try {
        $stmt = db()->prepare(
            'INSERT INTO audit_logs (user_id, action, details, ip_address) VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([
            $userId,
            $action,
            $details,
            $_SERVER['REMOTE_ADDR'] ?? null,
        ]);
    } catch (Throwable $e) {
        // Do not break the app if logging fails
    }
}

function json_response(array $data, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data);
    exit;
}

function generate_receipt_no(): string
{
    return 'RCP' . date('YmdHis') . random_int(100, 999);
}

function product_image_url(?string $image): string
{
    if ($image && is_file(UPLOAD_DIR . $image)) {
        return UPLOAD_URL . rawurlencode($image);
    }
    return BASE_PATH . '/assets/img/no-image.svg';
}

function upload_product_image(array $file): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Image upload failed.');
    }

    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    if (!isset($allowed[$mime])) {
        throw new RuntimeException('Only JPG, PNG, WEBP or GIF images are allowed.');
    }
    if (($file['size'] ?? 0) > 5 * 1024 * 1024) {
        throw new RuntimeException('Image must be 5MB or smaller.');
    }

    if (!is_dir(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 0755, true);
    }

    $name = 'prod_' . date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.' . $allowed[$mime];
    $dest = UPLOAD_DIR . $name;
    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        throw new RuntimeException('Could not save uploaded image.');
    }
    return $name;
}
