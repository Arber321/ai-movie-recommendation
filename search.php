<?php
// ====================================================================
// search.php  —  KËRKIMI ME IA
// ====================================================================
// Përdoruesi shkruan p.sh. "film me udhëtim në kohë", dhe IA zgjedh filmat.
// Rezultati ka dy pjesë: filmat e katalogut tonë + sugjerime jashtë katalogut.
require_once __DIR__ . '/includes/functions.php';
$page_title = 'Kërko me IA';

// $_GET përmban atë që vjen nga adresa: search.php?q=komedi
$q = clean($_GET['q'] ?? '');
$result = null;
if ($q !== '') {
    $result = ai_search($q);   // funksioni te includes/functions.php
}

// Shembujt e kërkimit që shfaqen si "chips"
$examples = ['Sci-fi me ngjarje fantastike', 'Komedi e këndshme', 'Aksion', 'Filma me mister', 'Feel-good comedy', 'Film turk'];

require_once __DIR__ . '/includes/header.php';
?>
<div class="container py-4">

    <section class="ai-hero">
        <h1 class="display-5"><i class="bi bi-stars text-primary"></i> Hapësira e kërkimit me IA</h1>
        <p class="text-secondary mb-4">Përshkruaj çfarë dëshiron të shikosh dhe IA të sugjeron filma.</p>
        <form id="ai-search-form" class="mx-auto" style="max-width:720px" method="get" action="search.php">
            <div class="input-group input-group-lg">
                <input type="text" class="form-control" name="q" value="<?= e($q) ?>" placeholder="Përshkruaj çfarë dëshiron të shikosh..." required>
                <button class="btn btn-primary px-4" type="submit">Pyet IA</button>
            </div>
        </form>
        <div class="suggestions mt-3">
            <span class="text-secondary">Shembuj:</span>
            <?php foreach ($examples as $ex): ?>
                <a href="search.php?q=<?= urlencode($ex) ?>"><?= e($ex) ?></a>
            <?php endforeach; ?>
        </div>
    </section>

    <?php if ($result !== null): ?>
        <?php if ($result['note']): ?>
            <div class="alert alert-info mt-4"><?= e($result['note']) ?></div>
        <?php endif; ?>

        <!-- 1) Filmat që i kemi në katalogun tonë -->
        <div class="section-head"><h2>Në katalogun tonë</h2></div>
        <?php if (empty($result['movies'])): ?>
            <p class="muted">Nuk kemi ende asnjë film të tillë në katalog.</p>
        <?php else: ?>
            <div class="<?= movie_grid_class() ?>">
                <?php foreach ($result['movies'] as $movie) movie_card($movie); ?>
            </div>
        <?php endif; ?>

        <!-- 2) Sugjerime nga IA për filma që NUK i kemi -->
        <?php if (!empty($result['external'])): ?>
            <div class="section-head"><h2>Sugjerime nga IA (jashtë katalogut)</h2></div>
            <p class="muted mb-3">Këta filma nuk janë në platformën tonë. IA i sugjeron nga njohuritë e saj dhe nuk ka verifikuar disponueshmërinë, prandaj përdor lidhjet e kërkimit për t'i gjetur.</p>
            <div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-3">
                <?php foreach ($result['external'] as $x): $links = external_search_links($x['title'], $x['year']); ?>
                    <div class="col">
                        <div class="ext-card p-3 d-flex flex-column">
                            <h3 class="h4 mb-1"><?= e($x['title']) ?></h3>
                            <p class="muted mb-2"><?= e($x['year']) ?><?= $x['country'] ? ' &middot; ' . e($x['country']) : '' ?></p>
                            <p class="mb-2"><?= e($x['why']) ?></p>
                            <?php if ($x['where']): ?>
                                <p class="muted mb-3">Mund të gjendet në: <?= e(implode(', ', $x['where'])) ?></p>
                            <?php endif; ?>
                            <div class="d-flex flex-wrap gap-2 mt-auto">
                                <?php foreach ($links as $label => $url): ?>
                                    <a class="btn btn-outline-secondary btn-sm" target="_blank" rel="noopener" href="<?= e($url) ?>">
                                        <i class="bi bi-<?= $label === 'YouTube' ? 'youtube' : 'google' ?>"></i> Kërko në <?= e($label) ?>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
