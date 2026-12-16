<?php
// ====================================================================
// recommendations.php  —  REKOMANDIMET E IA (bazuar në disponimin tuaj)
// ====================================================================
require_once __DIR__ . '/includes/functions.php';
require_login();                       // vetëm për përdorues të kyçur
$page_title = 'Rekomandime';

$result = ai_recommend(current_user_id());   // IA zgjedh filmat për këtë përdorues

require_once __DIR__ . '/includes/header.php';
?>
<div class="container py-4">
    <h1 class="display-6 mb-3"><i class="bi bi-stars text-primary"></i> Rekomandimet e IA bazuar në disponimin tuaj</h1>

    <?php if ($result['note']): ?>
        <div class="alert alert-info"><?= e($result['note']) ?></div>
    <?php endif; ?>
    <?php if (empty($result['items'])): ?>
        <p>Nuk ka rekomandime për momentin. Shiko disa filma dhe shtyp "Më pëlqen"!</p>
    <?php endif; ?>

    <?php foreach ($result['items'] as $item): $m = $item['movie']; $pct = (int)$item['match']; ?>
        <!-- Çdo rresht ka 2 karta: majtas "Përputhja", djathtas "Pse e rekomandon IA" -->
        <div class="row g-3 mb-3">
            <div class="col-md-6">
                <div class="rec-card">
                    <div class="rec-head d-flex justify-content-between"><span>Përputhja</span><span class="text-primary"><?= $pct ?>%</span></div>
                    <div class="progress rounded-0"><div class="progress-bar" style="width:<?= $pct ?>%"></div></div>
                    <div class="d-flex gap-3 p-3">
                        <?= poster_html($m) ?>
                        <div>
                            <h2 class="h4"><?= e($m['title']) ?></h2>
                            <p class="muted mb-2"><?= e($m['year']) ?> &middot; <?= e($m['genres']) ?></p>
                            <?php if (!empty($m['trailer_url'])): ?>
                                <a class="btn btn-outline-secondary btn-sm" href="<?= e($m['trailer_url']) ?>" target="_blank" rel="noopener"><i class="bi bi-play-btn"></i> Shiko Trailer-in</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="rec-card">
                    <div class="rec-head">Pse e rekomandon IA</div>
                    <div class="p-3">
                        <h2 class="h4"><?= e($m['title']) ?></h2>
                        <p><?= e($item['reason']) ?></p>
                        <a class="btn btn-primary btn-sm" href="<?= BASE_URL ?>movie.php?id=<?= (int)$m['id'] ?>">Më shumë info</a>
                    </div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
