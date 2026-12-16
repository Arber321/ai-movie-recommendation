<?php
// ====================================================================
// index.php  —  FAQJA KRYESORE
// ====================================================================
// Përmban: HERO (karusel me 5 filmat e fundit të ngarkuar), kutinë e kërkimit
// (Kërko / Kërko me IA), "Në Trend", "Të rekomanduara për ty" dhe LISTËN
// E TË GJITHA FILMAVE me faqëzim.
require_once __DIR__ . '/includes/functions.php';   // lidhja me DB + funksionet
$page_title = 'Ballina';

define('HOME_PER_PAGE', 12);   // sa filma shfaqen në çdo faqe (ndryshoje sipas dëshirës)

// ---- Kërkimi dhe faqja aktuale (vijnë nga adresa: index.php?q=...&page=2) ----
$q    = clean($_GET['q'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$isFirstView = ($q === '' && $page === 1);   // hero/trend shfaqen vetëm në pamjen e parë pa kërkim

// ---- Kushti SQL i listës së të gjitha filmave ----
$where  = "m.status = 'aktiv'";
$params = [];
if ($q !== '') {
    // Kërkim i zakonshëm (pa IA): titull, regjisor, aktorë, zhanër ose tag
    $where .= " AND (m.title LIKE :a OR m.director LIKE :b OR m.actors LIKE :c
                  OR m.id IN (SELECT mg.movie_id FROM movie_genres mg JOIN genres g ON g.id = mg.genre_id WHERE g.name LIKE :d)
                  OR m.id IN (SELECT mt.movie_id FROM movie_ai_tags mt JOIN ai_tags t ON t.id = mt.tag_id WHERE t.tag_name LIKE :e))";
    $like = '%' . $q . '%';
    $params = [':a' => $like, ':b' => $like, ':c' => $like, ':d' => $like, ':e' => $like];
}

// Sa filma ka gjithsej? (për faqëzimin)
$count = $pdo->prepare("SELECT COUNT(*) FROM movies m WHERE $where");
$count->execute($params);
$total  = (int)$count->fetchColumn();
$offset = ($page - 1) * HOME_PER_PAGE;

// Marrim vetëm filmat e kësaj faqeje
$movies = get_movies($where, $params, 'm.title ASC', HOME_PER_PAGE, $offset);

// ---- Pjesët e tjera (vetëm në pamjen e parë) ----
$heroMovies = []; $trending = []; $recommended = [];
if ($isFirstView) {
    // HERO = 5 filmat e fundit të ngarkuar (ID më e madhe = shtuar më vonë)
    $heroMovies = get_movies("m.status = 'aktiv'", [], 'm.id DESC', 5);

    // "Në Trend" = filmat me më shumë "Më pëlqen" (pastaj më të rinjtë)
    $trending = get_movies(
        "m.status = 'aktiv'", [],
        "(SELECT COUNT(*) FROM user_lists ul WHERE ul.movie_id = m.id AND ul.type = 'liked') DESC, m.id DESC",
        6
    );
    // "Të rekomanduara për ty": nëse je kyçur -> sipas zhanreve të tua; përndryshe -> filmat më të rinj sipas vitit
    if (is_logged_in()) {
        $recommended = array_map(fn($item) => $item['movie'], recommend_by_genres(current_user_id(), 6));
    } else {
        $recommended = get_movies("m.status = 'aktiv'", [], 'm.year DESC, m.id DESC', 6);
    }
}

require_once __DIR__ . '/includes/header.php';   // fillon HTML-në
?>

<?php if ($heroMovies): ?>
<!-- HERO: karusel Bootstrap me 5 filmat e fundit. data-bs-ride="carousel" = ndërrohet vetë çdo 6 sekonda -->
<div id="heroCarousel" class="carousel slide carousel-fade hero-carousel" data-bs-ride="carousel" data-bs-interval="6000">
    <div class="carousel-indicators">
        <?php foreach ($heroMovies as $i => $h): ?>
            <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="<?= $i ?>" class="<?= $i === 0 ? 'active' : '' ?>" aria-label="Filmi <?= $i + 1 ?>"></button>
        <?php endforeach; ?>
    </div>
    <div class="carousel-inner">
        <?php foreach ($heroMovies as $i => $h): $bg = movie_img_tag($h, 'hero-bg'); ?>
        <div class="carousel-item <?= $i === 0 ? 'active' : '' ?>">
            <div class="hero-slide" <?= $bg ? '' : 'style="background:' . gradient_css($h['id']) . '"' ?>>
                <?= $bg ?>
                <div class="hero-overlay"></div>
                <div class="container hero-content">
                    <div class="row align-items-center">
                        <div class="col-lg-8">
                            <span class="badge hero-badge mb-3"><i class="bi bi-lightning-charge-fill"></i> Shtuar së fundmi</span>
                            <h1 class="hero-title"><?= e($h['title']) ?></h1>
                            <p class="text-secondary mb-2">
                                <?= e($h['year']) ?><?= $h['duration'] ? ' &middot; ' . (int)$h['duration'] . ' min' : '' ?>
                            </p>
                            <p class="mb-3">
                                <?php foreach (array_filter(explode(', ', (string)$h['genres'])) as $gname): ?>
                                    <span class="badge text-bg-dark border"><?= e($gname) ?></span>
                                <?php endforeach; ?>
                            </p>
                            <p class="hero-desc"><?= e(mb_substr((string)$h['description'], 0, 220)) ?><?= mb_strlen((string)$h['description']) > 220 ? '…' : '' ?></p>
                            <div class="d-flex flex-wrap gap-2 mt-4">
                                <a class="btn btn-primary btn-lg" href="<?= BASE_URL ?>movie.php?id=<?= (int)$h['id'] ?>"><i class="bi bi-play-fill"></i> Shiko filmin</a>
                                <?php if (!is_logged_in()): ?>
                                    <a class="btn btn-outline-light btn-lg" href="<?= BASE_URL ?>register.php">Krijo llogari</a>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php if (!empty($h['poster_url'])): ?>
                            <div class="col-lg-4 d-none d-lg-flex justify-content-end">
                                <img class="hero-poster" src="<?= e(poster_src($h['poster_url'])) ?>" alt="<?= e($h['title']) ?>" referrerpolicy="no-referrer">
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <button class="carousel-control-prev" type="button" data-bs-target="#heroCarousel" data-bs-slide="prev">
        <span class="carousel-control-prev-icon" aria-hidden="true"></span><span class="visually-hidden">Para</span>
    </button>
    <button class="carousel-control-next" type="button" data-bs-target="#heroCarousel" data-bs-slide="next">
        <span class="carousel-control-next-icon" aria-hidden="true"></span><span class="visually-hidden">Pas</span>
    </button>
</div>
<?php endif; ?>

<div class="container">

    <!-- KUTIA E KËRKIMIT: dy butona.
         "Kërko"       -> kërkim i zakonshëm këtu në ballinë (filtron listën poshtë)
         "Kërko me IA" -> e dërgon të njëjtin tekst te search.php (formaction ndryshon adresën e dërgimit) -->
    <form class="search-panel <?= $heroMovies ? '' : 'flat mt-4' ?>" method="get" action="index.php#filmat">
        <div class="row g-2">
            <div class="col-12 col-md">
                <div class="input-group input-group-lg">
                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                    <input type="text" class="form-control" name="q" value="<?= e($q) ?>" placeholder="Kërko filmin...">
                </div>
            </div>
            <div class="col-6 col-md-auto d-grid"><button class="btn btn-primary btn-lg" type="submit">Kërko</button></div>
            <div class="col-6 col-md-auto d-grid">
                <button class="btn btn-outline-primary btn-lg" type="submit" formaction="<?= BASE_URL ?>search.php"><i class="bi bi-stars"></i> Kërko me IA</button>
            </div>
        </div>
    </form>

    <?php if ($isFirstView): ?>
        <div class="section-head"><h2>Në Trend</h2></div>
        <div class="<?= movie_grid_class() ?>">
            <?php foreach ($trending as $movie) movie_card($movie); ?>
        </div>

        <div class="section-head"><h2>Të rekomanduara për ty</h2></div>
        <?php if (!is_logged_in()): ?>
            <p class="muted mb-3">Regjistrohu që të marrësh rekomandime të personalizuara me IA.</p>
        <?php endif; ?>
        <div class="<?= movie_grid_class() ?>">
            <?php foreach ($recommended as $movie) movie_card($movie); ?>
        </div>
    <?php endif; ?>

    <!-- LISTA E TË GJITHA FILMAVE ME FAQËZIM -->
    <div class="section-head" id="filmat">
        <h2><?= $q !== '' ? 'Rezultatet për "' . e($q) . '"' : 'Të gjithë filmat' ?></h2>
        <span class="muted"><?= $total ?> filma</span>
    </div>

    <?php if (!$movies): ?>
        <div class="alert alert-info">Nuk u gjet asnjë film. Provo me fjalë të tjera ose <a href="search.php?q=<?= urlencode($q) ?>">kërko me IA</a>.</div>
    <?php else: ?>
        <div class="<?= movie_grid_class() ?>">
            <?php foreach ($movies as $movie) movie_card($movie); ?>
        </div>
        <?php render_pagination($total, $page, HOME_PER_PAGE, ['q' => $q], 'filmat'); ?>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
