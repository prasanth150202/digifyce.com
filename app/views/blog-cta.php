<?php
// Contact block shown under every blog post: free audit link, call and WhatsApp.
// Include inside blog.php's <article>. Styles are self-contained because the Tailwind file is prebuilt.
$ctaAudit = rtrim($appUrl, '/') . '/leadform?' . http_build_query([
    'utm_source'   => 'Organic',
    'utm_medium'   => 'Organic_Website',
    'utm_campaign' => 'Blog_Lead_Form',
    'utm_id'       => 'Website_Blogs',
    'utm_content'  => $blog['slug'] ?? '',
]);
$ctaPhone    = '+919585800776';      // business queries number, as on the Terms page
$ctaWhatsApp = 'https://wa.me/919585800776?text=' . rawurlencode('Hi Digifyce, I read your article "' . ($blog['title'] ?? '') . '" and would like to talk.');
?>
<aside class="dg-cta" aria-labelledby="dg-cta-title">
    <h2 id="dg-cta-title">Want help with this for your brand?</h2>
    <p>Get a free audit, or call or WhatsApp us on +91 95858 00776.</p>
    <div class="dg-cta-row">
        <a class="dg-cta-audit" href="<?= htmlspecialchars($ctaAudit) ?>">Get a free audit</a>
        <a class="dg-cta-call" data-contact="call" href="tel:<?= $ctaPhone ?>">Call us</a>
        <a class="dg-cta-wa" data-contact="whatsapp" href="<?= htmlspecialchars($ctaWhatsApp) ?>" target="_blank" rel="noopener">WhatsApp us</a>
    </div>
</aside>
<style>
    .dg-cta{margin-top:48px;padding:28px 24px;border:1px solid rgba(255,255,255,.14);background:#0d121c}
    .dg-cta h2{margin:0 0 8px;font-size:22px;line-height:1.3;font-weight:700;color:#fff}
    .dg-cta p{margin:0 0 20px;color:#94a3b8;font-size:15px;line-height:1.6}
    .dg-cta-row{display:flex;flex-wrap:wrap;gap:12px}
    .dg-cta-row a{display:inline-flex;align-items:center;justify-content:center;flex:1 1 160px;min-height:48px;padding:0 20px;border:1px solid transparent;font-weight:700;font-size:15px;text-decoration:none}
    .dg-cta-audit{background:var(--electric-blue,#2563eb);color:#fff}
    .dg-cta-row .dg-cta-call{border-color:rgba(255,255,255,.25);color:#fff}
    .dg-cta-wa{background:#25d366;color:#04210f}
</style>
<script>
    window.dataLayer = window.dataLayer || [];
    document.querySelectorAll('.dg-cta [data-contact]').forEach(function (link) {
        link.addEventListener('click', function () {
            window.dataLayer.push({ event: 'contact_click', method: link.getAttribute('data-contact'), page_path: location.pathname });
        });
    });
</script>
