<?php
// ====================================================================
// admin/settings.php  —  KONFIGURIMET E SISTEMIT (Google AI Studio / Gemini)
// ====================================================================
$page_title = 'Konfigurimet';
require_once __DIR__ . '/includes/header.php';

// Modelet që mund të zgjedhë admini: 'emri_teknik' => 'teksti që shfaqet'
// SHËNIM: Google i ndërron/heq modelet me kohën (p.sh. gemini-2.5-flash nuk jepet më për përdorues të rinj).
// Nëse një model jep gabim, zgjidh një tjetër ose shkruaj emrin e ri te fusha "Emër tjetër modeli" më poshtë.
$models = [
    'gemini-3.8-flash'      => 'Gemini 3.8 Flash (Rekomanduar)',
    'gemini-3.7-flash'      => 'Gemini 3.7 Flash',
    'gemini-3.1-flash-lite' => 'Gemini 3.1 Flash-Lite (më i lirë)',
    'gemini-flash-latest'   => 'Gemini Flash (versioni më i fundit automatikisht)',
    'gemini-2.5-flash'      => 'Gemini 2.5 Flash (i vjetër, mund të mos punojë)',
];

$testResult = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Ruajmë çdo konfigurim te tabela "settings"
    set_setting('api_key', clean($_POST['api_key'] ?? ''));
    // Nëse admini shkroi një emër modeli me dorë, e përdorim atë; përndryshe atë nga lista
    $custom = trim($_POST['ai_model_custom'] ?? '');
    $model  = $custom !== '' ? $custom : ($_POST['ai_model'] ?? 'gemini-3.8-flash');
    // Lejojmë vetëm shkronja të vogla, numra, pikë dhe vizë (siguri)
    if (!preg_match('/^[a-z0-9.\-]{3,60}$/', $model)) $model = 'gemini-3.8-flash';
    set_setting('ai_model', $model);
    set_setting('youtube_api_key', clean($_POST['youtube_api_key'] ?? ''));
    set_setting('limit_per_minute', max(1, (int)($_POST['limit_per_minute'] ?? 15)));
    set_setting('limit_per_day', max(1, (int)($_POST['limit_per_day'] ?? 1500)));
    set_setting('free_tier_terms', isset($_POST['free_tier_terms']) ? '1' : '0');
    set_setting('language', ($_POST['language'] ?? 'Shqip') === 'English' ? 'English' : 'Shqip');
    set_setting('email_notifications', isset($_POST['email_notifications']) ? '1' : '0');

    // Butoni "Testo lidhjen": dërgon një kërkesë të vogël te Gemini
    if (isset($_POST['test'])) {
        [$ok, $text] = call_gemini('Kthe vetëm këtë JSON: {"status":"ok"}');
        $testResult = $ok ? ['success', 'Lidhja me Gemini funksionon! Përgjigja: ' . $text] : ['error', $text];
    } else {
        set_flash('success', 'Konfigurimet u ruajtën.');
        redirect('admin/settings.php');
    }
}

// Lexojmë vlerat aktuale për t'i shfaqur në formë
$cfg = [
    'api_key'  => get_setting('api_key'),
    'model'    => get_setting('ai_model', 'gemini-3.8-flash'),
    'yt_key'   => get_setting('youtube_api_key'),
    'per_min'  => get_setting('limit_per_minute', 15),
    'per_day'  => get_setting('limit_per_day', 1500),
    'terms'    => get_setting('free_tier_terms', '1'),
    'language' => get_setting('language', 'Shqip'),
    'email'    => get_setting('email_notifications', '0'),
];
?>
<div class="settings-box">
    <h1>Konfigurimet e Sistemit</h1>

    <?php if ($testResult): ?>
        <div class="alert alert-<?= $testResult[0] ?>"><?= e($testResult[1]) ?></div>
    <?php endif; ?>

    <form method="post">
        <h2>Integrimi i Google AI Studio (Free)</h2>

        <label class="form-label" for="api_key">API Key</label>
        <input class="form-control" type="password" id="api_key" name="api_key" value="<?= e($cfg['api_key']) ?>" placeholder="Ngjit këtu çelësin nga Google AI Studio">
        <label class="checkbox-line"><input class="form-check-input" type="checkbox" data-toggle-password="api_key"> Shfaq / Fshih çelësin</label>

        <label class="form-label" for="ai_model">Modeli i IA</label>
        <select class="form-select" id="ai_model" name="ai_model">
            <?php foreach ($models as $value => $label): ?>
                <option value="<?= e($value) ?>" <?= $cfg['model'] === $value ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
        <label class="form-label" for="ai_model_custom">Emër tjetër modeli (opsionale)</label>
        <input class="form-control" type="text" id="ai_model_custom" name="ai_model_custom" placeholder="p.sh. gemini-3.8-flash — lëre bosh për të përdorur listën sipër">
        <p class="muted">Modeli aktual i ruajtur: <strong><?= e($cfg['model']) ?></strong></p>

        <label class="form-label">Limitet e Kërkesave (Free Tier)</label>
        <div class="inline">
            <input class="form-control" type="number" name="limit_per_minute" value="<?= e($cfg['per_min']) ?>" min="1"> kërkesa për minutë
            <input class="form-control" type="number" name="limit_per_day" value="<?= e($cfg['per_day']) ?>" min="1"> kërkesa për ditë
        </div>

        <br>
        <label class="checkbox-line">
            <input class="form-check-input" type="checkbox" name="free_tier_terms" <?= $cfg['terms'] === '1' ? 'checked' : '' ?>>
            <span>Mbledh të dhënat për përmirësimin e modelit<br>(E detyrueshme në planin Free — Google mund t'i përdorë kërkesat për të përmirësuar modelet e tij)</span>
        </label>

        <hr>
        <h2>Trailerat nga YouTube</h2>
        <label class="form-label" for="youtube_api_key">YouTube API Key</label>
        <input class="form-control" type="password" id="youtube_api_key" name="youtube_api_key" value="<?= e($cfg['yt_key']) ?>" placeholder="Ngjit çelësin e YouTube Data API v3">
        <label class="checkbox-line"><input class="form-check-input" type="checkbox" data-toggle-password="youtube_api_key"> Shfaq / Fshih çelësin</label>
        <p class="muted">Me këtë çelës faqja e gjen vetë trailer-in e çdo filmi në YouTube dhe e luan te faqja e filmit.
        Si ta krijosh: console.cloud.google.com → krijo projekt → "APIs &amp; Services" → aktivizo <strong>YouTube Data API v3</strong> → "Credentials" → Create API key.
        Ky çelës është ndryshe nga çelësi i Gemini. Falas: rreth 100 filma në ditë.</p>

        <hr>
        <h2>Konfigurime të tjera</h2>

        <label class="form-label" for="language">Gjuha e Platformës</label>
        <select class="form-select" id="language" name="language">
            <option <?= $cfg['language'] === 'Shqip' ? 'selected' : '' ?>>Shqip</option>
            <option <?= $cfg['language'] === 'English' ? 'selected' : '' ?>>English</option>
        </select>

        <label class="form-label">Njoftimet me E-mail</label>
        <label class="checkbox-line">
            <input class="form-check-input" type="checkbox" name="email_notifications" <?= $cfg['email'] === '1' ? 'checked' : '' ?>>
            Dërgo e-mail kur regjistrohet një film i ri
        </label>
        <p class="muted">Shënim: gjuha dhe njoftimet ruhen në DB; për thjeshtësi nuk e përkthejnë ende faqen dhe nuk dërgojnë e-mail.</p>

        <div class="form-buttons">
            <button class="btn btn-secondary" type="submit" name="test" value="1">Ruaj &amp; Testo lidhjen</button>
            <button class="btn btn-primary" type="submit">Ruaj Ndryshimet</button>
        </div>
    </form>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
