<?php
// Serves uploaded images kept in PERSISTENT_STORAGE_DIR (see app/helpers/storage.php).
// .htaccess sends a request here only when the file is not in the site folder,
// so images that are in the repo are still served directly by Apache.
// Images only: PDFs go through pdf-download.php, CVs and case studies are never public.
require_once __DIR__ . '/app/helpers/storage.php';

$types = [
    'webp' => 'image/webp', 'avif' => 'image/avif', 'png' => 'image/png', 'jpg' => 'image/jpeg',
    'jpeg' => 'image/jpeg', 'gif' => 'image/gif', 'svg' => 'image/svg+xml', 'ico' => 'image/x-icon',
];
$publicDirs = ['storage/uploads', 'public/assets/img', 'public/assets/site', 'public/assets/cl_logos'];

$dir = (string) ($_GET['dir'] ?? '');
$name = (string) ($_GET['file'] ?? '');
$ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
$file = (in_array($dir, $publicDirs, true) && isset($types[$ext])) ? storage_path($dir . '/' . $name) : null;

if ($file === null) {
    include __DIR__ . '/404.php';
    exit;
}

$mtime = filemtime($file);
$etag = '"' . dechex($mtime) . '-' . dechex(filesize($file)) . '"';
header('Content-Type: ' . $types[$ext]);
header('Cache-Control: public, max-age=2592000');
header('Last-Modified: ' . gmdate('D, d M Y H:i:s', $mtime) . ' GMT');
header('ETag: ' . $etag);
header('X-Content-Type-Options: nosniff');
if ($ext === 'svg') {
    header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; sandbox");
}
if (trim($_SERVER['HTTP_IF_NONE_MATCH'] ?? '') === $etag) {
    http_response_code(304);
    exit;
}
header('Content-Length: ' . filesize($file));
if ($_SERVER['REQUEST_METHOD'] !== 'HEAD') {
    readfile($file);
}
