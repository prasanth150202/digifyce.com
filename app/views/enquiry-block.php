<?php
// Enquiry form with call and WhatsApp buttons for the service pages.
// Include just above the footer: include __DIR__ . '/app/views/enquiry-block.php';
// Styles are self-contained because the Tailwind file is prebuilt.
require_once __DIR__ . '/../utilities/AppUrl.php';
$enqOptions  = require __DIR__ . '/../utilities/EnquiryOptions.php';
$enqBase     = rtrim($appUrl ?? AppUrl::resolve(), '/');
$enqPhone    = '+919585800776';      // business queries number, as on the Terms page
$enqPhoneText = '+91 95858 00776';
$enqWhatsApp = '919585800776';
$enqWaUrl    = 'https://wa.me/' . $enqWhatsApp . '?text=' . rawurlencode('Hi Digifyce, I would like to talk about your services.');
$enqIconCall = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6.6 10.8a15 15 0 0 0 6.6 6.6l2.2-2.2c.3-.3.7-.4 1-.2 1.1.4 2.3.6 3.6.6.6 0 1 .4 1 1V20c0 .6-.4 1-1 1C10.6 21 3 13.4 3 4c0-.6.4-1 1-1h3.5c.6 0 1 .4 1 1 0 1.3.2 2.5.6 3.6.1.3 0 .7-.2 1z"/></svg>';
$enqIconWa   = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2a10 10 0 0 0-8.600 15L2 22l5.200-1.400A10 10 0 1 0 12 2zm0 18.200c-1.500 0-3-.400-4.200-1.200l-.300-.200-3.100.800.800-3-.200-.300A8.200 8.200 0 1 1 12 20.200zm4.500-6.100c-.200-.100-1.500-.700-1.700-.800s-.400-.100-.600.100-.600.800-.800 1-.300.200-.500.100a6.700 6.700 0 0 1-3.300-2.900c-.300-.400.300-.400.700-1.300.100-.200 0-.300 0-.400l-.800-1.900c-.200-.500-.400-.400-.600-.400h-.500a1 1 0 0 0-.700.300c-.200.300-.900.900-.9 2.200s.900 2.500 1.100 2.700 1.800 2.800 4.500 3.900c1.700.700 2.300.8 3.200.6.500-.1 1.500-.6 1.700-1.200s.2-1.100.200-1.200-.200-.200-.500-.300z"/></svg>';
?>
<section class="dg-enq" id="enquire" aria-labelledby="dg-enq-title">
    <div class="dg-enq-in">
        <div class="dg-enq-intro">
            <h2 id="dg-enq-title">Talk to us about your brand</h2>
            <p>Send your details and we will get back to you within 24 hours. Prefer to talk now? Call or WhatsApp us.</p>
            <div class="dg-enq-direct">
                <a class="dg-enq-btn dg-enq-call" data-contact="call" href="tel:<?= $enqPhone ?>"><?= $enqIconCall ?><span>Call <?= $enqPhoneText ?></span></a>
                <a class="dg-enq-btn dg-enq-wa" data-contact="whatsapp" href="<?= htmlspecialchars($enqWaUrl) ?>" target="_blank" rel="noopener"><?= $enqIconWa ?><span>WhatsApp us</span></a>
            </div>
        </div>

        <form class="dg-enq-form" novalidate data-endpoint="<?= htmlspecialchars($enqBase . '/app/api/service_enquiry.php') ?>">
            <label>Your name<input name="full_name" type="text" autocomplete="name" maxlength="128" required></label>
            <label>Phone<input name="phone" type="tel" autocomplete="tel" inputmode="tel" maxlength="32" required></label>
            <label class="dg-enq-wide">Work email<input name="email" type="email" autocomplete="email" maxlength="255" required></label>
            <label>Your business
                <select name="business_type" required>
                    <option value="">Choose one</option>
                    <?php foreach ($enqOptions['business_types'] as $key => $label): ?>
                        <option value="<?= htmlspecialchars($key) ?>"><?= htmlspecialchars($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Monthly marketing budget
                <select name="budget" required>
                    <option value="">Choose one</option>
                    <?php foreach ($enqOptions['budgets'] as $key => $label): ?>
                        <option value="<?= htmlspecialchars($key) ?>"><?= htmlspecialchars($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="dg-enq-wide">Website (optional)<input name="website" type="text" inputmode="url" autocomplete="url" maxlength="255"></label>
            <label class="dg-enq-wide">What do you need help with? (optional)<textarea name="message" rows="3" maxlength="1000"></textarea></label>
            <label class="dg-enq-hp" aria-hidden="true">Leave this empty<input name="company_url" type="text" tabindex="-1" autocomplete="off"></label>
            <p class="dg-enq-status dg-enq-wide" role="status" aria-live="polite"></p>
            <button type="submit" class="dg-enq-btn dg-enq-send dg-enq-wide">Send enquiry</button>
            <p class="dg-enq-note dg-enq-wide">We use these details only to reply to you. <a href="<?= htmlspecialchars($enqBase . '/pages/privacy-policy') ?>">Privacy policy</a></p>
        </form>
    </div>
</section>

<div class="dg-enq-float">
    <a class="dg-enq-call" data-contact="call" href="tel:<?= $enqPhone ?>" aria-label="Call Digifyce"><?= $enqIconCall ?></a>
    <a class="dg-enq-wa" data-contact="whatsapp" href="<?= htmlspecialchars($enqWaUrl) ?>" target="_blank" rel="noopener" aria-label="WhatsApp Digifyce"><?= $enqIconWa ?></a>
</div>

<style>
    .dg-enq{background:#030508;border-top:1px solid rgba(255,255,255,.08);padding:72px 16px;color:#fff;scroll-margin-top:80px}
    .dg-enq-in{max-width:1100px;margin:0 auto;display:grid;gap:40px;grid-template-columns:minmax(0,1fr)}
    .dg-enq h2{font-size:clamp(28px,4vw,44px);line-height:1.15;font-weight:700;letter-spacing:-.02em;margin:0 0 16px}
    .dg-enq-intro p{color:#94a3b8;font-size:17px;line-height:1.6;margin:0 0 24px}
    .dg-enq-direct{display:flex;flex-wrap:wrap;gap:12px}
    .dg-enq-btn{display:inline-flex;align-items:center;justify-content:center;gap:10px;min-height:48px;padding:0 22px;border:1px solid transparent;font:inherit;font-weight:700;font-size:15px;cursor:pointer;text-decoration:none}
    .dg-enq-btn svg{width:20px;height:20px;fill:currentColor}
    .dg-enq-btn.dg-enq-call{border-color:rgba(255,255,255,.25);color:#fff}
    .dg-enq-btn.dg-enq-wa{background:#25d366;color:#04210f}
    .dg-enq-form{display:grid;gap:16px;grid-template-columns:minmax(0,1fr)}
    .dg-enq-form label{display:flex;flex-direction:column;gap:6px;font-size:13px;color:#94a3b8;min-width:0}
    .dg-enq-form input,.dg-enq-form select,.dg-enq-form textarea{width:100%;box-sizing:border-box;background:#0d121c;border:1px solid rgba(255,255,255,.16);color:#fff;font:inherit;font-size:16px;padding:12px 14px;border-radius:0}
    .dg-enq-form input:focus,.dg-enq-form select:focus,.dg-enq-form textarea:focus{outline:2px solid var(--electric-blue,#2563eb);outline-offset:0}
    .dg-enq-form [aria-invalid="true"]{border-color:#f87171}
    .dg-enq-send{background:var(--electric-blue,#2563eb);color:#fff;text-transform:uppercase;letter-spacing:.06em}
    .dg-enq-send:disabled{opacity:.6;cursor:wait}
    .dg-enq-status{margin:0;font-size:14px;color:#f87171}
    .dg-enq-status:empty{display:none}
    .dg-enq-status.is-ok{color:#4ade80;font-size:16px}
    .dg-enq-note{margin:0;font-size:12px;color:#64748b}
    .dg-enq-note a{text-decoration:underline}
    .dg-enq-hp{position:absolute!important;left:-9999px}
    .dg-enq-float{position:fixed;right:16px;bottom:16px;z-index:60;display:flex;flex-direction:column;gap:12px;transition:opacity .2s}
    .dg-enq-float a{width:52px;height:52px;border-radius:50%;display:flex;align-items:center;justify-content:center;box-shadow:0 6px 18px rgba(0,0,0,.35)}
    .dg-enq-float svg{width:26px;height:26px;fill:currentColor}
    .dg-enq-float .dg-enq-call{background:var(--electric-blue,#2563eb);color:#fff}
    .dg-enq-float .dg-enq-wa{background:#25d366;color:#fff}
    .dg-enq-float.is-hidden{opacity:0;visibility:hidden}
    @media (min-width:640px){.dg-enq-form{grid-template-columns:minmax(0,1fr) minmax(0,1fr)}.dg-enq-wide{grid-column:1/-1}}
    @media (min-width:960px){.dg-enq-in{grid-template-columns:minmax(0,5fr) minmax(0,6fr);gap:64px}}
</style>

<script>
(function () {
    var section = document.getElementById('enquire');
    if (!section) return;
    var form = section.querySelector('form');
    var status = form.querySelector('.dg-enq-status');
    var button = form.querySelector('button[type="submit"]');
    var floating = document.querySelector('.dg-enq-float');
    window.dataLayer = window.dataLayer || [];

    // Remember how the visitor first arrived, for the enquiry record.
    var source = {};
    try {
        source = JSON.parse(sessionStorage.getItem('dgSource') || 'null');
        if (!source) {
            var q = new URLSearchParams(location.search);
            var ref = document.referrer && document.referrer.indexOf(location.host) === -1 ? document.referrer : '';
            source = {
                came_from: ref,
                campaign: ['utm_source', 'utm_medium', 'utm_campaign'].map(function (k) { return q.get(k); }).filter(Boolean).join(' / ')
            };
            sessionStorage.setItem('dgSource', JSON.stringify(source));
        }
    } catch (e) { source = source || {}; }

    document.querySelectorAll('[data-contact]').forEach(function (link) {
        link.addEventListener('click', function () {
            window.dataLayer.push({ event: 'contact_click', method: link.getAttribute('data-contact'), page_path: location.pathname });
        });
    });

    // Hide the floating buttons while the form itself is on screen.
    if (floating && 'IntersectionObserver' in window) {
        new IntersectionObserver(function (entries) {
            floating.classList.toggle('is-hidden', entries[0].isIntersecting);
        }, { threshold: 0.15 }).observe(section);
    }

    function say(text, ok) {
        status.textContent = text;
        status.classList.toggle('is-ok', !!ok);
    }

    form.addEventListener('submit', function (event) {
        event.preventDefault();
        var firstBad = null;
        form.querySelectorAll('[required]').forEach(function (field) {
            var bad = !field.value.trim() || (field.type === 'email' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(field.value.trim()))
                || (field.type === 'tel' && field.value.replace(/\D/g, '').length < 10);
            field.setAttribute('aria-invalid', bad ? 'true' : 'false');
            if (bad && !firstBad) firstBad = field;
        });
        if (firstBad) {
            say('Please check the highlighted fields.');
            firstBad.focus();
            return;
        }

        var data = {};
        new FormData(form).forEach(function (value, key) { data[key] = value; });
        data.page = location.pathname;
        data.came_from = source.came_from || '';
        data.campaign = source.campaign || '';

        button.disabled = true;
        say('');
        fetch(form.getAttribute('data-endpoint'), {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data)
        })
            .then(function (response) { return response.json().then(function (body) { return { ok: response.ok, body: body }; }); })
            .then(function (result) {
                if (!result.ok || !result.body.success) throw new Error(result.body.message || '');
                if (result.body.lead_type) {
                    window.dataLayer.push({ event: 'generate_lead', lead_source: 'service_page', lead_type: result.body.lead_type, page_path: location.pathname });
                }
                form.reset();
                button.style.display = 'none';
                say('Thank you. We have your details and will get back to you within 24 hours.', true);
            })
            .catch(function (error) {
                button.disabled = false;
                say(error.message && error.message.indexOf('Please') !== -1 || error.message.indexOf('Too many') === 0
                    ? error.message
                    : 'We could not send that. Please call or WhatsApp us instead.');
            });
    });
})();
</script>
