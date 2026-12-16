<?php
// ====================================================================
// admin/trailers.php  —  GJETJA AUTOMATIKE E TRAILER-AVE NGA YOUTUBE
// ====================================================================
// Shtyp butonin dhe faqja kërkon në YouTube trailer-in e secilit film që
// ende nuk ka video të saktë, dhe e ruan linkun në databazë.
// Çdo klikim përpunon maksimumi 20 filma (kujdes me kuotën ditore të YouTube).
$page_title = 'Trailerat';
require_once __DIR__ . '/includes/header.php';

$batch = 20;
$hasKey = get_setting('youtube_api_key') !== '';

// Filmat aktivë që ende s'kanë video të saktë
$all = get_movies("m.status = 'aktiv'", [], 'm.id ASC', 500);
$pending = array_values(array_filter($all, 'movie_needs_trailer'));

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $hasKey) {
    $ok = 0; $fail = 0; $lastError = '';
    foreach (array_slice($pending, 0, $batch) as $m) {
        $err = '';
        if (resolve_trailer($m, $err)) { $ok++; }
        else {
            $fail++; $lastError = $err;
            if (stripos($err, 'quota') !== false) break;   // kuota mbaroi, ndalo
        }
    }
    $type = $fail ? 'error' : 'success';
    $msg = "U gjetën $ok trailera" . ($fail ? ", $fail dështuan. Gabimi i fundit: $lastError" : '.');
    set_flash($type, $msg);
    redirect('admin/trailers.php');
}
?>
<h1>Trailerat nga YouTube</h1>

<?php if (!$hasKey): ?>
    <div class="alert alert-danger">Fillimisht vendos YouTube API Key te <a href="settings.php">Konfigurimet</a>.</div>
<?php endif; ?>

<div class="stats">
    <div class="stat"><strong><?= count($all) - count($pending) ?></strong>Filma me video/trailer të saktë</div>
    <div class="stat"><strong><?= count($pending) ?></strong>Filma pa trailer të saktë</div>
</div>

<form method="post">
    <button class="btn btn-primary" type="submit" <?= (!$hasKey || !$pending) ? 'disabled' : '' ?>>
        Gjej trailerat (deri në <?= $batch ?> filma)
    </button>
</form>
<p class="muted">Çdo kërkim në YouTube përdor 100 njësi nga kuota falas prej 10 000 në ditë. Trailer-i gjendet automatikisht sipas titullit dhe vitit;
nëse del video e gabuar, ndrysho linkun te <a href="movies.php">Lista e Filmave → Ndrysho</a>.</p>

<?php if ($pending): ?>
<h2>Filmat që presin</h2>
<div class="table-wrap"><table class="table table-hover align-middle mb-0">
    <thead><tr><th>Titulli</th><th>Viti</th></tr></thead>
    <tbody>
    <?php foreach (array_slice($pending, 0, 30) as $m): ?>
        <tr><td><?= e($m['title']) ?></td><td><?= e($m['year']) ?></td></tr>
    <?php endforeach; ?>
    </tbody>
</table></div>
<?php if (count($pending) > 30): ?><p class="muted">… dhe <?= count($pending) - 30 ?> të tjerë.</p><?php endif; ?>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
