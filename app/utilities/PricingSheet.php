<?php
// Sends pricing calculator leads to the team's Google Sheet (an Apps Script web app).
//
// Where the sheet's URL and password come from (first one found wins):
//   1. .env: PRICING_SHEET_URL / PRICING_SHEET_SECRET
//   2. Admin → Pricing Calculator Sheet (saved in site_settings as
//      pricing_sheet_url / pricing_sheet_secret)
// Neither is in the code, so they never end up on GitHub. The password must
// match the SECRET line in the sheet's Apps Script.
class PricingSheet
{
    const URL_PATTERN = '#^https://script\.google\.com/macros/s/[A-Za-z0-9_-]+/exec$#';

    // ['url' => string, 'secret' => string, 'source' => 'env' | 'admin' | 'none']
    public static function config(PDO $pdo): array
    {
        $url = trim($_ENV['PRICING_SHEET_URL'] ?? '');
        $secret = trim($_ENV['PRICING_SHEET_SECRET'] ?? '');
        if ($url !== '' && $secret !== '') {
            return ['url' => $url, 'secret' => $secret, 'source' => 'env'];
        }

        $url = $secret = '';
        try {
            $rows = $pdo->query("SELECT setting_key, setting_value FROM site_settings
                                 WHERE setting_key IN ('pricing_sheet_url', 'pricing_sheet_secret')")->fetchAll();
            foreach ($rows as $row) {
                if ($row['setting_key'] === 'pricing_sheet_url') $url = trim((string) $row['setting_value']);
                if ($row['setting_key'] === 'pricing_sheet_secret') $secret = trim((string) $row['setting_value']);
            }
        } catch (Exception $e) {
            error_log('PricingSheet: could not read site_settings: ' . $e->getMessage());
        }
        return ['url' => $url, 'secret' => $secret, 'source' => ($url !== '' && $secret !== '') ? 'admin' : 'none'];
    }

    // Posts one lead (see the Apps Script for the expected fields).
    // Returns ['ok' => bool, 'message' => string]; failures are also logged.
    public static function send(PDO $pdo, array $data): array
    {
        $cfg = self::config($pdo);
        if ($cfg['source'] === 'none') {
            return ['ok' => false, 'message' => 'Sheet not connected (no URL / password saved).'];
        }
        $data['secret'] = $cfg['secret'];

        // Apps Script answers a POST with a redirect to googleusercontent.com;
        // curl follows it as a GET, which is how Google returns the script's reply.
        $ch = curl_init($cfg['url']);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($data),
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 3,
            CURLOPT_TIMEOUT => 15,
        ]);
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        $reply = is_string($response) ? json_decode($response, true) : null;
        if ($httpCode === 200 && is_array($reply) && ($reply['ok'] ?? false) === true) {
            return ['ok' => true, 'message' => 'Row added to the sheet.'];
        }

        if ($curlError) {
            $message = 'Could not reach Google: ' . $curlError;
        } elseif (is_array($reply) && ($reply['error'] ?? '') === 'unauthorised') {
            $message = "The sheet rejected the password. It must match the SECRET line in the sheet's Apps Script.";
        } elseif ($httpCode !== 200 || !is_array($reply)) {
            $message = "The sheet didn't answer as expected (HTTP $httpCode). Check the Apps Script is deployed as a Web app with access for \"Anyone\".";
        } else {
            $message = 'The sheet returned an error: ' . ($reply['error'] ?? 'unknown');
        }
        error_log('PricingSheet: ' . $message . ' Response: ' . substr((string) $response, 0, 300));
        return ['ok' => false, 'message' => $message];
    }

    // A clearly labelled sample lead for the admin page's "Send test row" button.
    public static function testPayload(): array
    {
        return [
            'submitted_at' => date('Y-m-d H:i:s'),
            'lead_id'      => 'TEST',
            'full_name'    => 'TEST – sheet connection check (delete me)',
            'phone'        => '0000000000',
            'email'        => 'test@example.com',
            'industry'     => 'Test',
            'budget'       => 'Test',
            'sent_to_crm'  => 'No (test)',
            'products'     => 'Test product',
            'rows'         => [[
                'product' => 'Test product', 'variant' => '', 'manufacturing' => 40, 'packaging' => 20,
                'shipping' => 70, 'other_costs' => '', 'cost_per_unit' => 130, 'gst' => 5,
                'selling_price' => 299, 'compare_at' => 449, 'breakeven_roas' => '2.31x',
            ]],
        ];
    }
}
