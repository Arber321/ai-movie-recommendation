<?php
// ====================================================================
// admin/movies.php  —  LISTA E FILMAVE TË REGJISTRUARA
// ====================================================================
// Kërkim + filtra (zhanër, vit) + tabelë + Ndrysho/Fshij + faqëzim.
$page_title = 'Lista e Filmave';
require_once __DIR__ . '/includes/header.php';

// ---- FSHIRJA e një filmi (vjen nga butoni "Fshij") ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    $delId = (int)$_POST['id'];
    $row = $pdo->prepare('SELECT poster_url FROM movies WHERE id = ?');
    $row->execute([$delId]);
    delete_poster_file($row->fetchColumn());                      // fshin foton nga disku
    $pdo->prepare('DELETE FROM movies WHERE id = ?')->execute([$delId]);   // lidhjet fshihen vetë (CASCADE)
    set_flash('success', 'Filmi u fshi.');
    redirect('admin/movies.php');
}

// ---- FILTRAT (vijnë nga adresa: ?q=...&genre=...&year=...) ----
$q     = clean($_GET['q'] ?? '');
$genre = (int)($_GET['genre'] ?? 0);
$year  = (int)($_GET['year'] ?? 0);
$page  = max(1, (int)($_GET['page'] ?? 1));

// Ndërtojmë kushtin SQL pjesë-pjesë, vetëm për filtrat e plotësuar
$where = ['1']; $params = [];
if ($q !== '')   { $where[] = 'm.title LIKE :q'; $params[':q'] = "%$q%"; }
if ($genre > 0)  { $where[] = 'm.id IN (SELECT movie_id FROM movie_genres WHERE genre_id = :g)'; $params[':g'] = $genre; }
if ($year > 0)   { $where[] = 'm.year = :y'; $params[':y'] = $year; }
$whereSql = implode(' AND ', $where);

// Sa filma ka gjithsej (për faqëzimin)?
$count = $pdo->prepare("SELECT COUNT(*) FROM movies m WHERE $whereSql");
$count->execute($params);
$total = (int)$count->fetchColumn();

// Marrim vetëm filmat e faqes aktuale (LIMIT dhe OFFSET)
$offset = ($page - 1) * PER_PAGE;
$sql = "SELECT m.*, (SELECT GROUP_CONCAT(g.name SEPARATOR ', ') FROM genres g
                      JOIN movie_genres mg ON mg.genre_id = g.id WHERE mg.movie_id = m.id) AS genres
        FROM movies m WHERE $whereSql ORDER BY m.id DESC LIMIT " . PER_PAGE . " OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$movies = $stmt->fetchAll();

$years = $pdo->query('SELECT DISTINCT year FROM movies WHERE year IS NOT NULL ORDER BY year DESC')->fetchAll(PDO::FETCH_COLUMN);
$allGenres = get_all_genres();
?>
<h1>Lista e Filmave të Regjistruar</h1>

<!-- Forma e filtrimit (metoda GET: vendos filtrat në adresë) -->
<form class="toolbar" method="get">
    <input class="form-control" type="text" name="q" value="<?= e($q) ?>" placeholder="Kërko film...">
    <select class="form-select" name="genre">
        <option value="0">Zhanri (Të gjitha)</option>
        <?php foreach ($allGenres as $g): ?>
            <option value="<?= $g['id'] ?>" <?= $genre == $g['id'] ? 'selected' : '' ?>><?= e($g['name']) ?></option>
        <?php endforeach; ?>
    </select>
    <select class="form-select" name="year">
        <option value="0">Viti (Të gjitha)</option>
        <?php foreach ($years as $y): ?>
            <option value="<?= $y ?>" <?= $year == $y ? 'selected' : '' ?>><?= $y ?></option>
        <?php endforeach; ?>
    </select>
    <button class="btn btn-primary" type="submit">Filtro</button>
    <a class="btn btn-primary" href="add_movie.php">+ Shto Film të Ri</a>
</form>

<div class="table-wrap">
<table class="table table-hover align-middle mb-0">
    <thead><tr><th>Poster</th><th>Titulli i Filmit</th><th>Zhanri</th><th>Viti</th><th>Kohëzgjatja</th><th>Statusi</th><th>Veprimet</th></tr></thead>
    <tbody>
    <?php foreach ($movies as $m): ?>
        <tr>
            <td><?= poster_html($m) ?></td>
            <td><strong><?= e($m['title']) ?></strong><br><span class="muted">Regjisori: <?= e($m['director']) ?></span></td>
            <td><?= e($m['genres']) ?></td>
            <td><?= e($m['year']) ?></td>
            <td><?= $m['duration'] ? e($m['duration']) . ' min' : '' ?></td>
            <td><span class="dot <?= $m['status'] === 'aktiv' ? 'dot-on' : 'dot-off' ?>"></span><?= $m['status'] === 'aktiv' ? 'Aktiv' : 'Jo Aktiv' ?></td>
            <td class="actions">
                <a class="btn btn-sm btn-outline-secondary" href="edit_movie.php?id=<?= $m['id'] ?>">Ndrysho</a>
                <!-- data-confirm: main.js pyet "Je i sigurt?" para se të fshijë -->
                <form method="post" data-confirm="Je i sigurt që do ta fshish filmin &quot;<?= e($m['title']) ?>&quot;?">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= $m['id'] ?>">
                    <button class="btn btn-sm btn-outline-secondary" type="submit">Fshij</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$movies): ?><tr><td colspan="7">Nuk u gjet asnjë film.</td></tr><?php endif; ?>
    </tbody>
</table>
</div>

<div class="toolbar" style="justify-content:space-between;margin-top:1rem">
    <span>Duke shfaqur <?= $total ? $offset + 1 : 0 ?>-<?= min($offset + PER_PAGE, $total) ?> nga <?= $total ?> filma</span>
    <?php render_pagination($total, $page, PER_PAGE, ['q' => $q, 'genre' => $genre, 'year' => $year]); ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
