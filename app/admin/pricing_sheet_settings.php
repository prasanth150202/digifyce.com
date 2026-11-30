<?php
// Admin → Pricing Calculator Sheet
// Save the Google Sheet (Apps Script web app) URL and password that pricing
// calculator leads are copied to. Stored in site_settings, so they're never in
// the code / on GitHub. Admins with "settings.edit" only.
session_start();
require_once __DIR__ . '/admin_bootstrap.php';
if (!isset($_SESSION['user_id'])) { header('Location: ' . admin_login_url()); exit; }
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../utilities/PermissionManager.php';
require_once __DIR__ . '/../utilities/PricingSheet.php';

$pdo = Database::getInstance();
$permissionManager = new PermissionManager($pdo);
$permissionManager->requirePermission('settings.edit');

if (empty($_SESSION['pricing_sheet_csrf'])) {
    $_SESSION['pricing_sheet_csrf'] = bin2hex(random_bytes(16));
}
$csrf = $_SESSION['pricing_sheet_csrf'];
$notice = null;
$error = null;

function pricingSheetSave(PDO $pdo, string $key, string $value): void
{
    $stmt = $pdo->prepare('INSERT INTO site_settings (setting_key, setting_value) VALUES (?, ?)
                           ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)');
    $stmt->execute([$key, $value]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if (!hash_equals($csrf, (string) ($_POST['csrf'] ?? ''))) {
        $error = 'Your session expired. Please try again.';
    } elseif ($action === 'save') {
        $url = trim((string) ($_POST['sheet_url'] ?? ''));
        $secret = trim((string) ($_POST['sheet_secret'] ?? ''));
        $hasSecret = PricingSheet::config($pdo)['secret'] !== '';
        if (!preg_match(PricingSheet::URL_PATTERN, $url)) {
            $error = 'The sheet URL should look like https://script.google.com/macros/s/…/exec';
        } elseif ($secret === '' && !$hasSecret) {
            $error = 'Please enter the password (the SECRET value from the Apps Script).';
        } elseif ($secret !== '' && strlen($secret) < 16) {
            $error = 'The password should be at least 16 characters.';
        } else {
            pricingSheetSave($pdo, 'pricing_sheet_url', $url);
            if ($secret !== '') {
                pricingSheetSave($pdo, 'pricing_sheet_secret', $secret);
            }
            $notice = 'Saved. New pricing calculator leads will be added to the sheet. Use "Send test row" to check it.';
        }
    } elseif ($action === 'test') {
        $result = PricingSheet::send($pdo, PricingSheet::testPayload());
        if ($result['ok']) {
            $notice = 'Test row sent. Check the "Leads" and "Products" tabs in the sheet, then delete the TEST rows.';
        } else {
            $error = 'Test failed: ' . $result['message'];
        }
    }
}

$cfg = PricingSheet::config($pdo);
$savedUrl = '';
try {
    $stmt = $pdo->prepare("SELECT setting_value FROM site_settings WHERE setting_key = 'pricing_sheet_url'");
    $stmt->execute();
    $savedUrl = (string) ($stmt->fetchColumn() ?: '');
} catch (Exception $e) {
    // site_settings unavailable: the form simply starts empty
}

$pageTitle = 'Pricing Calculator Sheet';
include __DIR__ . '/../views/admin_header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0"><i class="fas fa-table me-2"></i>Pricing Calculator Sheet</h1>
    <?php if ($cfg['source'] !== 'none'): ?>
        <span class="badge bg-success fs-6"><i class="fas fa-check me-1"></i>Connected</span>
    <?php else: ?>
        <span class="badge bg-secondary fs-6">Not connected</span>
    <?php endif; ?>
</div>

<?php if ($notice): ?>
    <div class="alert alert-success"><?= htmlspecialchars($notice) ?></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<?php if ($cfg['source'] === 'env'): ?>
    <div class="alert alert-info">
        This server's <code>.env</code> file already sets <code>PRICING_SHEET_URL</code> and <code>PRICING_SHEET_SECRET</code>,
        and those are used instead of the values below.
    </div>
<?php endif; ?>

<div class="card border-0 mb-4">
    <div class="card-header"><i class="fas fa-link me-2"></i>Google Sheet connection</div>
    <div class="card-body">
        <p class="text-muted mb-4">
            Every pricing calculator lead is copied to this Google Sheet: one row per lead in the <strong>Leads</strong> tab,
            and one row per product / variant in the <strong>Products</strong> tab.
        </p>
        <form method="post" class="row g-4" autocomplete="off">
            <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
            <input type="hidden" name="action" value="save">
            <div class="col-12">
                <label class="form-label" for="sheetUrl">Web app URL</label>
                <input type="url" class="form-control" id="sheetUrl" name="sheet_url" required
                       value="<?= htmlspecialchars($savedUrl) ?>"
                       placeholder="https://script.google.com/macros/s/…/exec">
                <div class="form-text">Apps Script → Deploy → Manage deployments → Web app URL.</div>
            </div>
            <div class="col-12">
                <label class="form-label" for="sheetSecret">Password</label>
                <input type="password" class="form-control" id="sheetSecret" name="sheet_secret"
                       autocomplete="new-password"
                       placeholder="<?= $cfg['secret'] !== '' ? 'Saved. Leave blank to keep it' : 'The SECRET value from the Apps Script' ?>">
                <div class="form-text">The value inside <code>const SECRET = '…'</code> at the top of the sheet's Apps Script.</div>
            </div>
            <div class="col-12">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i>Save</button>
            </div>
        </form>
    </div>
</div>

<div class="card border-0">
    <div class="card-header"><i class="fas fa-vial me-2"></i>Check the connection</div>
    <div class="card-body">
        <p class="text-muted">Adds one row marked <strong>TEST</strong> to the sheet. Delete it afterwards.</p>
        <form method="post">
            <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
            <input type="hidden" name="action" value="test">
            <button type="submit" class="btn btn-outline-primary" <?= $cfg['source'] === 'none' ? 'disabled' : '' ?>>
                <i class="fas fa-paper-plane me-1"></i>Send test row
            </button>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../views/admin_footer.php'; ?>
