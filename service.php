<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/app/helpers/seo.php';
$_seoPdo = Database::getInstance();
$_seo = load_page_seo($_seoPdo, 'service');
$pageTitle = $_seo['meta_title'] ?: 'Digital Marketing Services – Growth & Performance Strategies';
$pageDescription = $_seo['meta_description'] ?: 'Explore Digifyce\'s expert digital marketing services including branding, paid ads, analytics, and customer acquisition solutions to grow your business.';
include __DIR__ . '/app/views/header.php';
?>
<?php
require_once __DIR__ . '/config/database.php';
$pdo = Database::getInstance();
$serviceCtaHeading = 'Ready to Scale Your Digital Infrastructure?';
$serviceCtaText = "Request a technical audit. We'll analyze your stack, your CAC/LTV benchmarks, and your competitor's marketplace velocity.";
$serviceCtaPrimaryLabel = 'Request Audit';
$serviceCtaPrimaryUrl = '#';
$serviceCtaSecondaryLabel = 'View Methodology';
$serviceCtaSecondaryUrl = '#';

try {
    $stmt = $pdo->query("SELECT setting_key, setting_value FROM site_settings WHERE setting_key IN ('service_cta_heading','service_cta_text','service_cta_primary_label','service_cta_primary_url','service_cta_secondary_label','service_cta_secondary_url')");
    $settings = $stmt ? $stmt->fetchAll() : [];
    foreach ($settings as $row) {
        switch ($row['setting_key']) {
            case 'service_cta_heading':      $serviceCtaHeading = $row['setting_value'] ?: $serviceCtaHeading; break;
            case 'service_cta_text':         $serviceCtaText = $row['setting_value'] ?: $serviceCtaText; break;
            case 'service_cta_primary_label':$serviceCtaPrimaryLabel = $row['setting_value'] ?: $serviceCtaPrimaryLabel; break;
            case 'service_cta_primary_url':  $serviceCtaPrimaryUrl = $row['setting_value'] ?: $serviceCtaPrimaryUrl; break;
            case 'service_cta_secondary_label': $serviceCtaSecondaryLabel = $row['setting_value'] ?: $serviceCtaSecondaryLabel; break;
            case 'service_cta_secondary_url': $serviceCtaSecondaryUrl = $row['setting_value'] ?: $serviceCtaSecondaryUrl; break;
        }
    }
} catch (Exception $e) {}

function buildServiceHref($url, $appUrl) {
    $href = trim($url);
    if ($href === '') return '#';
    if (strpos($href, 'http') === 0 || strpos($href, '//') === 0 || strpos($href, '#') === 0) return $href;
    return $appUrl . '/' . ltrim($href, '/');
}
function serviceHrefTarget($url) {
    $href = trim($url);
    return (strpos($href, 'http') === 0 || strpos($href, '//') === 0) ? ' target="_blank"' : '';
}

$serviceCtaPrimaryHref   = buildServiceHref($serviceCtaPrimaryUrl, $appUrl);
$serviceCtaSecondaryHref = buildServiceHref($serviceCtaSecondaryUrl, $appUrl);
$serviceCtaPrimaryTarget   = serviceHrefTarget($serviceCtaPrimaryUrl);
$serviceCtaSecondaryTarget = serviceHrefTarget($serviceCtaSecondaryUrl);
?>
<main>

<?php
$hero = null;
$blocks = [];
try {
    $hero = $pdo->query("SELECT * FROM service_hero WHERE id = 1 LIMIT 1")->fetch(PDO::FETCH_ASSOC) ?: null;
    $blocks = $pdo->query("SELECT * FROM service_blocks WHERE is_active = 1 ORDER BY sort_order ASC")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    error_log('service page: ' . $e->getMessage());
}
include __DIR__ . '/app/views/service-sections.php';
?>

<section class="max-w-[1600px] mx-auto px-6 lg:px-12 py-40">
<div class="relative bg-[var(--electric-blue)] border border-white/10 p-16 lg:p-24 overflow-hidden group">
<div class="absolute -bottom-20 -right-20 size-96 bg-white/10 rounded-full blur-3xl group-hover:bg-white/20 transition-all duration-1000"></div>
<div class="relative z-10 grid grid-cols-1 lg:grid-cols-2 gap-12 items-center">
<div>
<h2 class="text-4xl lg:text-6xl font-bold tracking-tight mb-8"><?= htmlspecialchars($serviceCtaHeading) ?></h2>
<p class="text-xl text-white/80 max-w-lg mb-0 leading-relaxed"><?= htmlspecialchars($serviceCtaText) ?></p>
</div>
<div class="flex flex-col sm:flex-row gap-4 justify-end">
<a href="<?= htmlspecialchars($serviceCtaPrimaryHref) ?>"<?= $serviceCtaPrimaryTarget ?> class="bg-white text-[var(--electric-blue)] px-10 py-5 font-bold uppercase tracking-widest text-xs hover:shadow-[0_20px_40px_rgba(0,0,0,0.3)] transition-all text-center">
    <?= htmlspecialchars($serviceCtaPrimaryLabel) ?>
</a>
<a href="<?= htmlspecialchars($serviceCtaSecondaryHref) ?>"<?= $serviceCtaSecondaryTarget ?> class="bg-black/20 backdrop-blur-md text-white border border-white/20 px-10 py-5 font-bold uppercase tracking-widest text-xs hover:bg-black/40 transition-all text-center">
    <?= htmlspecialchars($serviceCtaSecondaryLabel) ?>
</a>
</div>
</div>
</div>
</section>

<script>
(function () {
  function initSectionObserver() {
    const sectionNumbers = document.querySelectorAll('.section-number');
    const obs = new IntersectionObserver((entries) => {
      entries.forEach(e => {
        if (e.isIntersecting) {
          e.target.style.color = 'rgba(0,102,255,0.8)';
          e.target.style.textShadow = '0 0 30px rgba(0,102,255,0.8),0 0 60px rgba(0,102,255,0.4),0 0 90px rgba(0,102,255,0.2)';
          e.target.style.transform = 'scale(1.05)';
        } else {
          e.target.style.color = 'rgba(0,102,255,0.5)';
          e.target.style.textShadow = '0 0 20px rgba(0,102,255,0.4),0 0 40px rgba(0,102,255,0.2)';
          e.target.style.transform = 'scale(1)';
        }
      });
    }, { threshold: 0.3, rootMargin: '0px 0px -100px 0px' });
    sectionNumbers.forEach(n => obs.observe(n));
  }

  document.addEventListener('DOMContentLoaded', initSectionObserver);
})();
</script>

</main>
<?php include __DIR__ . '/app/views/footer.php'; ?>
