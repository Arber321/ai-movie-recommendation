<?php
// ====================================================================
// movie.php  —  PAMJA E NJË FILMI & LUAJTJA
// ====================================================================
// Adresa duket kështu: movie.php?id=3   (id = numri i filmit në DB)
require_once __DIR__ . '/includes/functions.php';

$id = (int)($_GET['id'] ?? 0);

// Merr filmin nga DB (nëse s'je admin, shfaqen vetëm filmat aktivë)
$found = get_movies('m.id = :id' . (is_admin() ? '' : " AND m.status = 'aktiv'"), [':id' => $id], 'm.id', 1);
if (!$found) {
    http_response_code(404);
    $page_title = 'Filmi nuk u gjet';
    require_once __DIR__ . '/includes/header.php';
    echo '<div class="container py-5 text-center"><h1 class="display-5">Filmi nuk u gjet</h1><p><a class="btn btn-primary" href="index.php">Kthehu te ballina</a></p></div>';
    require_once __DIR__ . '/includes/footer.php';
    exit;
}
$movie = $found[0];

// ---- Kur shtypet një buton (Shto në listë / Më pëlqen / S'më pëlqen) ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_login();
    $action = $_POST['action'] ?? '';
    $uid = current_user_id();

    // Funksion i vogël brenda: shton ose heq një rresht në user_lists
    $has = function ($type) use ($pdo, $uid, $id) {
        $s = $pdo->prepare('SELECT COUNT(*) FROM user_lists WHERE user_id=? AND movie_id=? AND type=?');
        $s->execute([$uid, $id, $type]);
        return $s->fetchColumn() > 0;
    };
    $add = fn($type) => $pdo->prepare('INSERT IGNORE INTO user_lists (user_id, movie_id, type) VALUES (?,?,?)')->execute([$uid, $id, $type]);
    $remove = fn($type) => $pdo->prepare('DELETE FROM user_lists WHERE user_id=? AND movie_id=? AND type=?')->execute([$uid, $id, $type]);

    if ($action === 'watchlist') {
        $has('watchlist') ? $remove('watchlist') : $add('watchlist');   // klikim = shton, klikim përsëri = heq
    } elseif ($action === 'like' || $action === 'dislike') {
        $type  = $action === 'like' ? 'liked' : 'disliked';
        $other = $action === 'like' ? 'disliked' : 'liked';
        if ($has($type)) { $remove($type); }                 // klikim i dytë e anulon
        else { $remove($other); $add($type); }               // s'mund të pëlqehet dhe mos-pëlqehet njëkohësisht
    }
    redirect('movie.php?id=' . $id);   // rifreskon faqen (që F5 të mos e dërgojë formën sërish)
}

// ---- Gjendja e përdoruesit për këtë film (për ngjyrosjen e butonave) ----
$state = ['watchlist' => false, 'liked' => false, 'disliked' => false];
if (is_logged_in()) {
    $s = $pdo->prepare('SELECT type FROM user_lists WHERE user_id=? AND movie_id=?');
    $s->execute([current_user_id(), $id]);
    foreach ($s->fetchAll(PDO::FETCH_COLUMN) as $t) $state[$t] = true;
}

// ---- Nota (yjet) = përqindja e "Më pëlqen" nga të gjithë, shkallë 0..5 ----
$s = $pdo->prepare("SELECT SUM(type='liked'), SUM(type='disliked') FROM user_lists WHERE movie_id = ?");
$s->execute([$id]);
[$likes, $dislikes] = array_map('intval', $s->fetch(PDO::FETCH_NUM));
$rating = ($likes + $dislikes) > 0 ? ($likes / ($likes + $dislikes)) * 5 : 0;

// ---- "Sepse të pëlqeu kjo..." = filma që kanë të paktën një zhanër të përbashkët ----
$related = get_movies(
    "m.status = 'aktiv' AND m.id <> :id1 AND m.id IN
       (SELECT movie_id FROM movie_genres WHERE genre_id IN (SELECT genre_id FROM movie_genres WHERE movie_id = :id2))",
    [':id1' => $id, ':id2' => $id], 'm.year DESC', 4
);

// ---- Trailer automatik: nëse filmi s'ka ende video të saktë dhe ekziston YouTube API Key,
// e kërkojmë një herë në YouTube dhe e ruajmë në databazë (më pas s'kërkohet më).
if (movie_needs_trailer($movie) && get_setting('youtube_api_key') !== '' && empty($_SESSION['yt_tried'][$id])) {
    $_SESSION['yt_tried'][$id] = 1;   // mos e provo përsëri në këtë sesion nëse dështon
    $ytError = '';
    $newLink = resolve_trailer($movie, $ytError);
    if ($newLink) $movie['trailer_url'] = $newLink;
}

$page_title = $movie['title'];
require_once __DIR__ . '/includes/header.php';

// Cili video luhet? video_url, ose (nëse s'ka) trailer-i
$videoHtml = video_embed_html($movie['video_url'] ?: $movie['trailer_url']);
?>

<div class="container py-4">
    <div class="row g-4">
        <!-- MAJTAS: luajtësi i videos + butonat -->
        <div class="col-lg-8">
            <div class="ratio ratio-16x9 player" id="player">
                <?= $videoHtml ?: '<div class="d-flex align-items-center justify-content-center text-secondary">Ky film nuk ka video të ngarkuar ende.</div>' ?>
            </div>
            <?php if (empty($movie['video_url']) && strpos((string)$movie['trailer_url'], 'watch?v=') !== false): ?>
                <p class="muted mt-2"><i class="bi bi-info-circle"></i> Po shfaqet trailer-i i filmit.</p>
            <?php endif; ?>

            <div class="d-flex flex-wrap gap-2 my-3">
                <!-- Çdo buton është një formë e vogël që dërgon "action" te kjo faqe -->
                <form method="post">
                    <input type="hidden" name="action" value="watchlist">
                    <button class="btn <?= $state['watchlist'] ? 'btn-primary' : 'btn-outline-light' ?>" type="submit">
                        <?= $state['watchlist'] ? '<i class="bi bi-check-lg"></i> Në listën tënde' : '<i class="bi bi-plus-lg"></i> Shto në listë' ?>
                    </button>
                </form>
                <form method="post">
                    <input type="hidden" name="action" value="like">
                    <button class="btn <?= $state['liked'] ? 'btn-primary' : 'btn-outline-light' ?>" type="submit"><i class="bi bi-hand-thumbs-up"></i> Më pëlqen</button>
                </form>
                <form method="post">
                    <input type="hidden" name="action" value="dislike">
                    <button class="btn <?= $state['disliked'] ? 'btn-primary' : 'btn-outline-light' ?>" type="submit"><i class="bi bi-hand-thumbs-down"></i> S'më pëlqen</button>
                </form>
            </div>
            <?php if (!is_logged_in()): ?>
                <p class="muted">Duhet të <a href="login.php">hysh</a> për të përdorur këto butona.</p>
            <?php endif; ?>
        </div>

        <!-- DJATHTAS: titulli, yjet, përshkrimi -->
        <div class="col-lg-4">
            <div class="detail-card">
                <h1 class="display-6 mb-1"><?= e($movie['title']) ?></h1>
                <div class="stars mb-2" title="<?= $likes ?> pëlqime, <?= $dislikes ?> mospëlqime"><?= stars_html($rating) ?></div>
                <p class="muted mb-2"><?= e($movie['year']) ?><?= $movie['duration'] ? ' &middot; ' . e($movie['duration']) . ' min' : '' ?></p>
                <p class="mb-3">
                    <?php foreach (array_filter(explode(', ', (string)$movie['genres'])) as $gname): ?>
                        <span class="badge text-bg-dark border"><?= e($gname) ?></span>
                    <?php endforeach; ?>
                </p>
                <?php if ($movie['director']): ?><p class="mb-1"><strong>Regjisori:</strong> <?= e($movie['director']) ?></p><?php endif; ?>
                <?php if ($movie['actors']): ?><p><strong>Aktorët:</strong> <?= e($movie['actors']) ?></p><?php endif; ?>
                <h2 class="h5 mt-3">Përshkrimi</h2>
                <p><?= nl2br(e($movie['description'])) ?></p>
                <a class="btn btn-primary w-100" href="#player"><i class="bi bi-play-fill"></i> Luaj</a>
            </div>
        </div>
    </div>

    <div class="section-head"><h2>Sepse të pëlqeu kjo...</h2></div>
    <?php if ($related): ?>
        <div class="<?= movie_grid_class() ?>">
            <?php foreach ($related as $r) movie_card($r); ?>
        </div>
    <?php else: ?>
        <p class="muted">Nuk ka filma të ngjashëm ende.</p>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
