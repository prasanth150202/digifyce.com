<?php
// Sends a job applicant's CV to a logged-in admin. CVs have no public URL.
session_start();
require_once __DIR__ . '/admin_bootstrap.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../helpers/storage.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ' . admin_login_url());
    exit;
}

$stmt = Database::getInstance()->prepare('SELECT cv_filename, cv_filepath FROM job_applications WHERE id = ?');
$stmt->execute([(int) ($_GET['id'] ?? 0)]);
$app = $stmt->fetch(PDO::FETCH_ASSOC);
$file = ($app && $app['cv_filepath']) ? storage_path($app['cv_filepath']) : null;

if ($file === null) {
    http_response_code(404);
    exit('CV not found.');
}

$types = ['pdf' => 'application/pdf', 'doc' => 'application/msword',
          'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
$ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));

while (ob_get_level() > 0) {
    ob_end_clean();
}
header('Content-Type: ' . ($types[$ext] ?? 'application/octet-stream'));
header('Content-Disposition: attachment; filename="' . basename($file) . '"');
header('Content-Length: ' . filesize($file));
header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');
header('X-Robots-Tag: noindex');
readfile($file);
