<?php
// ====================================================================
// admin/add_movie.php  —  SHTO FILM TË RI
// ====================================================================
$page_title = 'Regjistro Film';
require_once __DIR__ . '/includes/header.php';   // përfshin edhe kontrollin e adminit

// Vlerat fillestare (bosh)
$movie = ['title'=>'','year'=>'','duration'=>'','director'=>'','actors'=>'','description'=>'',
          'poster_url'=>'','trailer_url'=>'','video_url'=>'','tags'=>'','status'=>'aktiv'];
$selectedGenres = [];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    [$data, $errors] = read_movie_form();           // lexon + validon formën
    $movie = array_merge($movie, $data);            // e mbajmë në formë nëse ka gabim
    $selectedGenres = $data['genres'];

    // Ngarkojmë posterin (opsional)
    [$posterPath, $uploadError] = upload_poster($_FILES['poster'] ?? []);
    if ($uploadError) $errors[] = $uploadError;

    if (!$errors) {
        // Ruajmë filmin. Fushat boshe i bëjmë NULL (null në DB).
        $stmt = $pdo->prepare(
            'INSERT INTO movies (title, year, duration, director, actors, description, poster_url, trailer_url, video_url, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $data['title'], $data['year'] ?: null, $data['duration'] ?: null, $data['director'], $data['actors'],
            $data['description'], $posterPath, $data['trailer_url'], $data['video_url'], $data['status'],
        ]);
        $newId = $pdo->lastInsertId();
        save_movie_relations($newId, $data['genres'], $data['tags']);   // zhanret + tags

        set_flash('success', 'Filmi "' . $data['title'] . '" u regjistrua me sukses!');
        redirect('admin/movies.php');
    }
}
$submitLabel = 'Regjistro Filmin';
?>
<h1>Shto Film të Ri</h1>
<?php foreach ($errors as $err): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endforeach; ?>
<?php require __DIR__ . '/includes/movie_form.php'; ?>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
