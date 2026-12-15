<?php
// blog.php - Blog post entry point
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/app/helpers/seo.php';

// Load environment variables
$envFile = __DIR__ . '/.env';
require_once __DIR__ . '/app/utilities/AppUrl.php';
$appUrl = AppUrl::resolve();
if (file_exists($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos($line, '=') !== false && strpos($line, '#') === false) {
            list($key, $value) = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value);
            if ($key === 'APP_URL') {
                $appUrl = rtrim($value, '/');
            }
        }
    }
}

$pdo = Database::getInstance();
require_once __DIR__ . '/app/utilities/PublishScheduled.php';
publish_due_blogs($pdo);

$slug = $_GET['slug'] ?? null;
if (!$slug) {
    include __DIR__ . '/404.php';
    exit;
}

// Redirect old /blog?slug=X to clean /blog/slug
$requestPath = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if (!preg_match('#/blog/[^/]+$#', $requestPath)) {
    header('Location: ' . $appUrl . '/blog/' . rawurlencode($slug), true, 301);
    exit;
}

$stmt = $pdo->prepare('SELECT b.*, a.name as author_name, a.avatar_url as author_avatar, a.bio as author_bio, c.name as category_name, c.slug as category_slug FROM blogs b LEFT JOIN blog_authors a ON b.author_id=a.id LEFT JOIN blog_categories c ON b.category_id=c.id WHERE b.slug=? AND b.status="published"');
$stmt->execute([$slug]);
$blog = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$blog) {
    include __DIR__ . '/404.php';
    exit;
}

// Get tags
$tagsStmt = $pdo->prepare('SELECT t.name, t.slug FROM blog_tag_map m JOIN blog_tags t ON m.tag_id=t.id WHERE m.blog_id=?');
$tagsStmt->execute([$blog['id']]);
$blog['tags'] = $tagsStmt->fetchAll(PDO::FETCH_ASSOC);

// Set page meta tags for SEO
$pageTitle = $blog['meta_title'] ?: ($blog['title'] . ' | Digifyce');
$pageDescription = $blog['meta_description'] ?: (substr(strip_tags($blog['excerpt'] ?? $blog['content']), 0, 160));

// Get 3 related posts: the next ones after this post in its category, wrapping
// round to the start, filled with others. Picking "newest 3" left older posts
// with no link from any article.
$relatedStmt = $pdo->prepare('SELECT b.id, b.title, b.slug, b.featured_image, c.name as category_name FROM blogs b LEFT JOIN blog_categories c ON b.category_id = c.id WHERE b.id != ? AND b.status = "published" ORDER BY (b.category_id = ?) DESC, (b.id > ?) DESC, b.id ASC LIMIT 3');
$relatedStmt->execute([$blog['id'], $blog['category_id'], $blog['id']]);
$relatedBlogs = $relatedStmt->fetchAll(PDO::FETCH_ASSOC);

// Increment view count
$pdo->prepare('UPDATE blogs SET view_count=view_count+1 WHERE id=?')->execute([$blog['id']]);

// Format published date (fall back to created_at when published_at wasn't set)
$publishedDate = date('M d, Y', strtotime($blog['published_at'] ?: $blog['created_at']));
$estimatedRead = max(1, ceil(str_word_count(strip_tags($blog['content'])) / 200));

// Canonical is the clean, DB-cased post URL (no tracking params, no slug case variants).
$canonicalUrl = $appUrl . '/blog/' . rawurlencode($blog['slug']);

// Share-card image + type (read by header.php); same file the BlogPosting schema uses.
$ogType = 'article';
$ogImage = !empty($blog['featured_image']) ? $appUrl . '/storage/uploads/' . rawurlencode($blog['featured_image']) : '';

// Old post bodies link to "../../blog.php?slug=x" and "../../page.php", which redirect.
$blog['content'] = preg_replace(
    ['#href="(?:\.\./)+blog\.php\?slug=([A-Za-z0-9_-]+)"#', '#href="(?:\.\./)+([A-Za-z0-9_-]+)\.php"#'],
    ['href="' . $appUrl . '/blog/$1"', 'href="' . $appUrl . '/$1"'],
    $blog['content']
);

// Up to two service pages that match the post's topic (first matches win).
$serviceRules = [
    'shopify' => ['/shopify-development', 'Shopify development company in India'],
    '(performance|roas|cac|ads?|retargeting|ctr)\b' => ['/performance-marketing-service', 'Performance marketing agency'],
    '(leads?)\b' => ['/lead_generations', 'Lead generation services'],
    'branding|brand identity|brand-identity|packaging|position' => ['/d2c-branding-service', 'D2C branding agency'],
    'd2c' => ['/d2c', 'D2C marketing agency'],
    'e-?commerce|conversion|cart' => ['/e-commerce-marketing-service', 'E-commerce marketing agency'],
];
$serviceLinks = [];
$topic = strtolower($blog['slug'] . ' ' . $blog['title']);
foreach ($serviceRules as $pattern => $link) {
    if (preg_match('/\b(' . $pattern . ')/', str_replace('_', ' ', $topic))) {
        $serviceLinks[] = $link;
    }
}
$serviceLinks = array_slice($serviceLinks ?: [['/service', 'Digital marketing services']], 0, 2);

include __DIR__ . '/app/views/blog.php';
