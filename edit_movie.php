<?php
// ====================================================================
// admin/edit_movie.php  —  NDRYSHO NJË FILM EKZISTUES
// ====================================================================
// Adresa: edit_movie.php?id=3
$page_title = 'Ndrysho Film';
require_once __DIR__ . '/includes/header.php';

$id = (int)($_GET['id'] ?? 0);
$found = get_movies('m.id = :id', [':id' => $id], 'm.id', 1);
if (!$found) { set_flash('error', 'Filmi nuk u gjet.'); redirect('admin/movies.php'); }

$movie = $found[0];
$movie['tags'] = get_movie_tags_text($id);           // tags si tekst për fushën e formës
$selectedGenres = get_movie_genre_ids($id);
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    [$data, $errors] = read_movie_form();
    [$posterPath, $uploadError] = upload_poster($_FILES['poster'] ?? []);
    if ($uploadError) $errors[] = $uploadError;

    if (!$errors) {
        // Nëse u ngarkua poster i ri, fshijmë të vjetrin nga disku
        $newPoster = $movie['poster_url'];
        if ($posterPath) { delete_poster_file($movie['poster_url']); $newPoster = $posterPath; }

        $stmt = $pdo->prepare(
            'UPDATE movies SET title=?, year=?, duration=?, director=?, actors=?, description=?,
                    poster_url=?, trailer_url=?, video_url=?, status=? WHERE id=?'
        );
        $stmt->execute([
            $data['title'], $data['year'] ?: null, $data['duration'] ?: null, $data['director'], $data['actors'],
            $data['description'], $newPoster, $data['trailer_url'], $data['video_url'], $data['status'], $id,
        ]);
        save_movie_relations($id, $data['genres'], $data['tags']);

        set_flash('success', 'Ndryshimet u ruajtën.');
        redirect('admin/movies.php');
    }
    // Ka gabime: shfaq përsëri atë që shkroi admini
    $movie = array_merge($movie, $data);
    $selectedGenres = $data['genres'];
}
$submitLabel = 'Ruaj Ndryshimet';
?>
<h1>Ndrysho Filmin</h1>
<?php foreach ($errors as $err): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endforeach; ?>
<?php require __DIR__ . '/includes/movie_form.php'; ?>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
