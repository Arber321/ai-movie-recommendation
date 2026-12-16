<?php
// ====================================================================
// admin/includes/movie_form.php  —  FORMA E FILMIT (përbashkët)
// ====================================================================
// E përdorin add_movie.php dhe edit_movie.php, që të mos e shkruajmë dy herë.
// Pret këto variabla nga faqja që e përfshin:
//   $movie  = array me vlerat e fushave (bosh kur shtojmë film të ri)
//   $selectedGenres = ID-të e zhanreve të zgjedhura
//   $submitLabel    = teksti i butonit ("Regjistro Filmin" / "Ruaj Ndryshimet")
$allGenres = get_all_genres();
?>
<!-- enctype="multipart/form-data" është i DETYRUESHËM kur ngarkojmë skedarë (posterin) -->
<form method="post" enctype="multipart/form-data">
    <label class="form-label" for="title">Titulli i Filmit</label>
    <input class="form-control" type="text" id="title" name="title" value="<?= e($movie['title']) ?>" placeholder="Shkruaj titullin e filmit..." required>

    <label class="form-label">Zhanri</label>
    <?php genre_chips($allGenres, $selectedGenres); ?>

    <div class="form-row">
        <div>
            <label class="form-label" for="year">Viti i Publikimit</label>
            <input class="form-control" type="number" id="year" name="year" value="<?= e($movie['year']) ?>" placeholder="p.sh. 2024">
        </div>
        <div>
            <label class="form-label" for="duration">Kohëzgjatja (minuta)</label>
            <input class="form-control" type="number" id="duration" name="duration" value="<?= e($movie['duration']) ?>" placeholder="p.sh. 120">
        </div>
    </div>

    <div class="form-row">
        <div>
            <label class="form-label" for="director">Regjisori</label>
            <input class="form-control" type="text" id="director" name="director" value="<?= e($movie['director']) ?>">
        </div>
        <div>
            <label class="form-label" for="actors">Aktorët Kryesorë</label>
            <input class="form-control" type="text" id="actors" name="actors" value="<?= e($movie['actors']) ?>" placeholder="ndaj me presje">
        </div>
    </div>

    <label class="form-label" for="description">Përshkrimi / Sinopsi</label>
    <textarea class="form-control" id="description" name="description"><?= e($movie['description']) ?></textarea>

    <label class="form-label" for="poster">Ngarko Posterin e Filmit</label>
    <?php if (!empty($movie['poster_url'])): ?>
        <div style="width:90px;aspect-ratio:2/3;margin-bottom:.5rem"><?= poster_html($movie) ?></div>
        <p class="muted">Poster aktual. Zgjidh një foto të re vetëm nëse do ta zëvendësosh.</p>
    <?php endif; ?>
    <input class="form-control" type="file" id="poster" name="poster" accept="image/png, image/jpeg, image/webp">

    <label class="form-label" for="trailer_url">Linku i Trailer-it (YouTube/Vimeo)</label>
    <input class="form-control" type="url" id="trailer_url" name="trailer_url" value="<?= e($movie['trailer_url']) ?>" placeholder="https://www.youtube.com/watch?v=...">

    <label class="form-label" for="video_url">Linku i Videos (për luajtje)</label>
    <input class="form-control" type="text" id="video_url" name="video_url" value="<?= e($movie['video_url']) ?>" placeholder="YouTube, Vimeo ose skedar .mp4">

    <label class="form-label" for="tags">Tags / Fjalëkyç për IA (ndihmon në rekomandim)</label>
    <input class="form-control" type="text" id="tags" name="tags" value="<?= e($movie['tags']) ?>" placeholder="ndaj me presje: udhëtim në kohë, mister, aksion intensiv">

    <label class="form-label" for="status">Statusi</label>
    <select class="form-select" id="status" name="status">
        <option value="aktiv" <?= $movie['status'] === 'aktiv' ? 'selected' : '' ?>>Aktiv (shfaqet në faqe)</option>
        <option value="joaktiv" <?= $movie['status'] === 'joaktiv' ? 'selected' : '' ?>>Jo Aktiv (i fshehur)</option>
    </select>

    <div class="form-buttons">
        <a class="btn btn-secondary" href="<?= BASE_URL ?>admin/movies.php">Anulo</a>
        <button class="btn btn-primary" type="submit"><?= e($submitLabel) ?></button>
    </div>
</form>
