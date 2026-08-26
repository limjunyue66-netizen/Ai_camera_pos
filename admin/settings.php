<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/gemini.php';
require_role('admin');

$models = gemini_allowed_models();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? 'save';

    if ($action === 'save') {
        $shopName = trim($_POST['shop_name'] ?? '');
        $shopAddress = trim($_POST['shop_address'] ?? '');
        $shopPhone = trim($_POST['shop_phone'] ?? '');
        $currency = trim($_POST['currency'] ?? 'RM') ?: 'RM';
        $apiKey = trim($_POST['gemini_api_key'] ?? '');
        $model = trim($_POST['gemini_model'] ?? '');
        $threshold = max(0, (int)($_POST['low_stock_threshold'] ?? 10));

        if ($shopName === '') {
            flash('error', 'Shop name is required.');
            redirect(BASE_PATH . '/admin/settings.php');
        }
        if (!array_key_exists($model, $models)) {
            flash('error', 'Invalid Gemini model.');
            redirect(BASE_PATH . '/admin/settings.php');
        }

        // Keep existing key if blank (masked field)
        if ($apiKey === '' || $apiKey === '********') {
            $apiKey = (string)get_setting('gemini_api_key', '');
        }

        set_setting('shop_name', $shopName);
        set_setting('shop_address', $shopAddress);
        set_setting('shop_phone', $shopPhone);
        set_setting('currency', $currency);
        set_setting('gemini_api_key', $apiKey);
        set_setting('gemini_model', $model);
        set_setting('low_stock_threshold', (string)$threshold);

        audit_log((int)current_user()['id'], 'settings_update', 'Updated system settings');
        flash('success', 'Settings saved.');
        redirect(BASE_PATH . '/admin/settings.php');
    }
}

$settings = [
    'shop_name' => get_setting('shop_name', 'AI Camera POS Shop'),
    'shop_address' => get_setting('shop_address', ''),
    'shop_phone' => get_setting('shop_phone', ''),
    'currency' => get_setting('currency', 'RM'),
    'gemini_api_key' => get_setting('gemini_api_key', ''),
    'gemini_model' => get_setting('gemini_model', 'gemini-3.5-flash-lite'),
    'low_stock_threshold' => get_setting('low_stock_threshold', '10'),
];

$pageTitle = 'Settings';
$extraScripts = [BASE_PATH . '/assets/js/settings.js'];
require __DIR__ . '/../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <h2 class="h4 mb-3">System Settings</h2>
                <form method="post" id="settingsForm">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="save">

                    <h3 class="h6 text-muted text-uppercase">Shop</h3>
                    <div class="mb-3">
                        <label class="form-label">Shop Name</label>
                        <input type="text" name="shop_name" class="form-control" required value="<?= e($settings['shop_name']) ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Address</label>
                        <input type="text" name="shop_address" class="form-control" value="<?= e($settings['shop_address']) ?>">
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Phone</label>
                            <input type="text" name="shop_phone" class="form-control" value="<?= e($settings['shop_phone']) ?>">
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label">Currency</label>
                            <input type="text" name="currency" class="form-control" value="<?= e($settings['currency']) ?>">
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label">Low Stock Alert</label>
                            <input type="number" min="0" name="low_stock_threshold" class="form-control" value="<?= e($settings['low_stock_threshold']) ?>">
                        </div>
                    </div>

                    <hr>
                    <h3 class="h6 text-muted text-uppercase">Google Gemini AI</h3>
                    <div class="mb-3">
                        <label class="form-label">API Key</label>
                        <input type="password" name="gemini_api_key" id="geminiApiKey" class="form-control"
                               placeholder="<?= $settings['gemini_api_key'] ? 'Leave blank to keep current key' : 'Paste your Gemini API key' ?>"
                               value="">
                        <div class="form-text">
                            Get a key from
                            <a href="https://aistudio.google.com/apikey" target="_blank" rel="noopener">Google AI Studio</a>.
                            <?php if ($settings['gemini_api_key']): ?>
                                <span class="text-success">Key is saved.</span>
                            <?php else: ?>
                                <span class="text-danger">No key saved yet.</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">AI Model</label>
                        <select name="gemini_model" id="geminiModel" class="form-select">
                            <?php foreach ($models as $key => $label): ?>
                                <option value="<?= e($key) ?>" <?= $settings['gemini_model'] === $key ? 'selected' : '' ?>>
                                    <?= e($label) ?> (<?= e($key) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div id="aiTestResult" class="alert d-none"></div>

                    <div class="d-flex flex-wrap gap-2">
                        <button type="submit" class="btn btn-brand">Save Settings</button>
                        <button type="button" class="btn btn-outline-primary" id="btnTestAi">
                            <i class="bi bi-wifi"></i> Test AI Connection
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
