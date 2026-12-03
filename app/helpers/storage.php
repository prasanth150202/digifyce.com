<?php
// Where uploaded files live.
//
// A Git deploy replaces the site folder, so any file that is not in the repo
// (a new blog image, a CV, a logo uploaded in the admin panel) is deleted on
// the next deploy. New uploads are therefore written to a folder outside the
// deployed code, and read back from there:
//   1. the folder named by PERSISTENT_STORAGE_DIR in .env, if it exists, else
//   2. a folder called "persistent" next to the site folder
//      (on Hostinger: domains/digifyce.com/persistent, beside public_html).
// If neither exists, everything works as before (files stay inside the site folder).
//
// The paths saved in the database do not change ("storage/uploads/x.webp",
// "public/assets/cl_logos/x.png"), so URLs and existing rows keep working:
// a file is looked up in the persistent folder first, then in the site folder.

const STORAGE_AREAS = [
    'storage/uploads'        => 'uploads',
    'storage/uploads/cv'     => 'cv',
    'storage/case_studies'   => 'case_studies',
    'public/assets/img'      => 'assets/img',
    'public/assets/site'     => 'assets/site',
    'public/assets/cl_logos' => 'assets/cl_logos',
];

function storage_site_root(): string {
    return dirname(__DIR__, 2);
}

// The persistent folder (see above), or null when there is none.
function storage_persistent_root(): ?string {
    static $root = false;
    if ($root !== false) {
        return $root;
    }
    $value = $_ENV['PERSISTENT_STORAGE_DIR'] ?? getenv('PERSISTENT_STORAGE_DIR');
    if (!$value) {
        $dotenv = storage_site_root() . '/.env';
        if (is_file($dotenv)) {
            foreach (file($dotenv, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
                $line = trim($line);
                if ($line !== '' && $line[0] !== '#' && strpos($line, '=') !== false) {
                    [$key, $val] = array_map('trim', explode('=', $line, 2));
                    if ($key === 'PERSISTENT_STORAGE_DIR') {
                        $value = trim($val, "\"'");
                    }
                }
            }
        }
    }
    $root = null;
    foreach ([$value, dirname(storage_site_root()) . '/persistent'] as $candidate) {
        $real = $candidate ? @realpath($candidate) : false;
        if ($real && @is_dir($real)) {
            $root = $real;
            break;
        }
    }
    return $root;
}

// Folder that new uploads for $area (a key of STORAGE_AREAS) are written to.
function storage_dir(string $area): string {
    if (!isset(STORAGE_AREAS[$area])) {
        throw new InvalidArgumentException('Unknown storage area: ' . $area);
    }
    $root = storage_persistent_root();
    $dir = $root !== null
        ? $root . '/' . STORAGE_AREAS[$area]
        : storage_site_root() . '/' . $area;
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    return $dir;
}

// Absolute path of an existing uploaded file, from the path saved in the
// database (e.g. "storage/uploads/blog_1.webp"), or null. Only files directly
// inside a known upload folder are returned.
function storage_path(string $savedPath): ?string {
    $savedPath = ltrim(str_replace('\\', '/', $savedPath), '/');
    $area = dirname($savedPath);
    $name = basename($savedPath);
    if (!isset(STORAGE_AREAS[$area]) || !preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]*$/', $name)) {
        return null;
    }
    $root = storage_persistent_root();
    $candidates = [];
    if ($root !== null) {
        $candidates[] = $root . '/' . STORAGE_AREAS[$area] . '/' . $name;
    }
    $candidates[] = storage_site_root() . '/' . $area . '/' . $name;
    foreach ($candidates as $file) {
        if (is_file($file)) {
            return $file;
        }
    }
    return null;
}

// Delete an uploaded file wherever it is stored.
function storage_delete(string $savedPath): void {
    $file = storage_path($savedPath);
    if ($file !== null) {
        @unlink($file);
    }
}
