<?php
// ====================================================================
// includes/functions.php  —  FUNKSIONET NDIHMËSE (përdoren kudo)
// ====================================================================
// Një funksion = një copë kodi me emër, që e thërrasim sa herë na duhet.
// Çdo faqe PHP e fillon me:  require_once 'includes/functions.php';
// dhe automatikisht merr: lidhjen me DB ($pdo), sesionin dhe këto funksione.

require_once __DIR__ . '/../config/db.php';   // na jep $pdo dhe konstantet

// Sesioni = "kujtesa" e serverit për çdo vizitor. Aty ruajmë kush është kyçur.
if (session_status() === PHP_SESSION_NONE) {
    // Disa hostingje nuk e kanë dosjen e sesioneve të serverit (gabimi "session_start(): open(...) failed").
    // Prandaj i ruajmë sesionet në dosjen "sessions/" brenda projektit.
    $sessionDir = ROOT_PATH . 'sessions';
    if (!is_dir($sessionDir)) { @mkdir($sessionDir, 0755, true); }
    // Nëse dosja s'është e shkrueshme, përdorim dosjen e përkohshme të serverit
    session_save_path(is_writable($sessionDir) ? $sessionDir : sys_get_temp_dir());
    session_start();
}

// --------------------------------------------------------------------
// A) FUNKSIONE TË PËRGJITHSHME
// --------------------------------------------------------------------

// e() = "escape". Kthen tekstin e sigurt për ta shfaqur në HTML.
// E përdorim PËRHERË kur shfaqim diçka që e ka shkruar përdoruesi,
// që të mos mund të injektojë kod të keq (sulmi XSS).
function e($text) {
    return htmlspecialchars((string)$text, ENT_QUOTES, 'UTF-8');
}

// Ridrejton përdoruesin në një faqe tjetër, p.sh. redirect('login.php')
function redirect($path) {
    header('Location: ' . BASE_URL . $path);
    exit; // ndalon ekzekutimin e kodit pas ridrejtimit
}

// Mesazhe "flash": shfaqen vetëm një herë (p.sh. "Filmi u ruajt!")
function set_flash($type, $message) {          // $type: 'success' ose 'error'
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}
// Kthen klasën Bootstrap sipas llojit të mesazhit (error -> danger)
function flash_class($type) { return $type === 'error' ? 'danger' : ($type === 'success' ? 'success' : 'info'); }
function get_flash() {
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);                  // e fshijmë që të mos dalë përsëri
    return $flash;
}

// Pastron një tekst nga inputet (heq hapësirat në fillim/fund)
function clean($value) {
    return trim((string)$value);
}

// --------------------------------------------------------------------
// B) KONTROLLI I PËRDORUESIT (kyçur? admin?)
// --------------------------------------------------------------------
function is_logged_in() { return isset($_SESSION['user_id']); }
function is_admin()     { return ($_SESSION['role'] ?? '') === 'admin'; }
function current_user_id() { return $_SESSION['user_id'] ?? 0; }

// Thirre në krye të faqeve që kërkojnë llogari
function require_login() {
    if (!is_logged_in()) {
        set_flash('error', 'Duhet të kyçesh për ta parë këtë faqe.');
        redirect('login.php');
    }
}
// Thirre në krye të çdo faqeje të panelit të adminit
function require_admin() {
    if (!is_logged_in() || !is_admin()) {
        set_flash('error', 'Kjo faqe është vetëm për administratorët.');
        redirect('login.php');
    }
}

// --------------------------------------------------------------------
// C) KONFIGURIMET (tabela settings)
// --------------------------------------------------------------------
function get_setting($key, $default = '') {
    global $pdo;   // "global" = përdor $pdo që e krijuam te config/db.php
    $stmt = $pdo->prepare('SELECT setting_value FROM settings WHERE setting_key = ?');
    $stmt->execute([$key]);
    $value = $stmt->fetchColumn();
    return $value === false ? $default : $value;
}
function set_setting($key, $value) {
    global $pdo;
    // Nëse çelësi ekziston e përditëson, përndryshe e shton
    $stmt = $pdo->prepare(
        'INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
    );
    $stmt->execute([$key, $value]);
}

// --------------------------------------------------------------------
// D) FILMAT: marrja nga baza e të dhënave
// --------------------------------------------------------------------
function get_all_genres() {
    global $pdo;
    return $pdo->query('SELECT * FROM genres ORDER BY id')->fetchAll();
}

// Merr filma nga DB. Çdo film vjen me dy kolona shtesë:
//   genres = "Aksion, Sci-Fi"      tags = "mister, ëndrra"
// $where  = kushti SQL (p.sh. "m.status='aktiv'")
// $params = vlerat për shenjat ? / :emri në kushtin $where
function get_movies($where = '1', $params = [], $order = 'm.created_at DESC', $limit = 20, $offset = 0) {
    global $pdo;
    $limit = (int)$limit;   // e kthejmë në numër për siguri
    $offset = max(0, (int)$offset);   // sa filma anashkalojmë (për faqëzimin)
    $sql = "SELECT m.*,
              (SELECT GROUP_CONCAT(g.name SEPARATOR ', ')
                 FROM genres g JOIN movie_genres mg ON mg.genre_id = g.id
                WHERE mg.movie_id = m.id) AS genres,
              (SELECT GROUP_CONCAT(t.tag_name SEPARATOR ', ')
                 FROM ai_tags t JOIN movie_ai_tags mt ON mt.tag_id = t.id
                WHERE mt.movie_id = m.id) AS tags
            FROM movies m
            WHERE $where
            ORDER BY $order
            LIMIT $limit OFFSET $offset";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

// ID-të e zhanreve të një filmi, p.sh. [1, 4, 5]
function get_movie_genre_ids($movieId) {
    global $pdo;
    $stmt = $pdo->prepare('SELECT genre_id FROM movie_genres WHERE movie_id = ?');
    $stmt->execute([$movieId]);
    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}

// Tags e një filmi si tekst "mister, ëndrra" (për ta vënë në formë)
function get_movie_tags_text($movieId) {
    global $pdo;
    $stmt = $pdo->prepare('SELECT t.tag_name FROM ai_tags t
                           JOIN movie_ai_tags mt ON mt.tag_id = t.id WHERE mt.movie_id = ?');
    $stmt->execute([$movieId]);
    return implode(', ', $stmt->fetchAll(PDO::FETCH_COLUMN));
}

// Ruan zhanret dhe tags të një filmi (përdoret kur shtojmë ose ndryshojmë film)
function save_movie_relations($movieId, $genreIds, $tagsText) {
    global $pdo;
    // 1) Fshijmë lidhjet e vjetra, pastaj shtojmë të rejat
    $pdo->prepare('DELETE FROM movie_genres WHERE movie_id = ?')->execute([$movieId]);
    $pdo->prepare('DELETE FROM movie_ai_tags WHERE movie_id = ?')->execute([$movieId]);

    foreach ($genreIds as $gid) {
        $pdo->prepare('INSERT IGNORE INTO movie_genres (movie_id, genre_id) VALUES (?, ?)')
            ->execute([$movieId, (int)$gid]);
    }
    // 2) Tags vijnë si tekst i ndarë me presje: "mister, aksion intensiv"
    foreach (explode(',', $tagsText) as $tag) {
        $tag = mb_strtolower(trim($tag));
        if ($tag === '') continue;
        // Nëse tag-u nuk ekziston, e krijojmë (INSERT IGNORE = mos bëj gabim nëse ekziston)
        $pdo->prepare('INSERT IGNORE INTO ai_tags (tag_name) VALUES (?)')->execute([$tag]);
        $stmt = $pdo->prepare('SELECT id FROM ai_tags WHERE tag_name = ?');
        $stmt->execute([$tag]);
        $tagId = $stmt->fetchColumn();
        $pdo->prepare('INSERT IGNORE INTO movie_ai_tags (movie_id, tag_id) VALUES (?, ?)')
            ->execute([$movieId, $tagId]);
    }
}

// --------------------------------------------------------------------
// E) FORMA E FILMIT (përbashkët për "Shto film" dhe "Ndrysho film")
// --------------------------------------------------------------------
// Lexon ato që shkroi admini në formë, i pastron dhe kontrollon.
// Kthen: [ të dhënat, lista e gabimeve ]
function read_movie_form() {
    $data = [
        'title'       => clean($_POST['title'] ?? ''),
        'year'        => clean($_POST['year'] ?? ''),
        'duration'    => clean($_POST['duration'] ?? ''),
        'director'    => clean($_POST['director'] ?? ''),
        'actors'      => clean($_POST['actors'] ?? ''),
        'description' => clean($_POST['description'] ?? ''),
        'trailer_url' => clean($_POST['trailer_url'] ?? ''),
        'video_url'   => clean($_POST['video_url'] ?? ''),
        'status'      => ($_POST['status'] ?? 'aktiv') === 'joaktiv' ? 'joaktiv' : 'aktiv',
        'tags'        => clean($_POST['tags'] ?? ''),
        'genres'      => array_map('intval', $_POST['genres'] ?? []),
    ];
    $errors = [];
    if ($data['title'] === '') $errors[] = 'Titulli i filmit është i detyrueshëm.';
    if ($data['year'] !== '' && (!ctype_digit($data['year']) || $data['year'] < 1880 || $data['year'] > 2100))
        $errors[] = 'Viti i publikimit nuk është i vlefshëm.';
    if ($data['duration'] !== '' && !ctype_digit($data['duration']))
        $errors[] = 'Kohëzgjatja duhet të jetë numër (minuta).';
    if (count($data['genres']) === 0) $errors[] = 'Zgjidh të paktën një zhanër.';
    return [$data, $errors];
}

// Ngarkon posterin. Kthen [rruga_e_re ose null, gabimi ose null]
function upload_poster($file) {
    if (empty($file['name'])) return [null, null];            // s'ka zgjedhur foto: në rregull
    if ($file['error'] !== UPLOAD_ERR_OK) return [null, 'Ngarkimi i fotos dështoi.'];

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) return [null, 'Lejohen vetëm foto JPG, PNG ose WEBP.'];
    if ($file['size'] > 2 * 1024 * 1024) return [null, 'Fotoja është shumë e madhe (maksimumi 2MB).'];
    if (@getimagesize($file['tmp_name']) === false) return [null, 'Skedari nuk është imazh i vlefshëm.'];

    // Emër i rastësishëm që dy foto të mos e mbishkruajnë njëra-tjetrën
    $newName = 'poster_' . bin2hex(random_bytes(8)) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], UPLOAD_DIR . $newName)) {
        return [null, 'Nuk u ruajt dot fotoja (kontrollo dosjen uploads/posters).'];
    }
    return [UPLOAD_URL . $newName, null];
}

// Fshin një poster nga disku (kur fshihet filmi ose ndërrohet foto)
function delete_poster_file($posterUrl) {
    if ($posterUrl && strpos($posterUrl, UPLOAD_URL) === 0) {
        $path = ROOT_PATH . $posterUrl;
        if (is_file($path)) unlink($path);
    }
}

// --------------------------------------------------------------------
// F) PAMJA (HTML): poster, karta e filmit, video, faqëzim
// --------------------------------------------------------------------

// Shfaq posterin; nëse filmi s'ka poster, shfaq një kuti gri me 🎬
// ---- Fotoja e filmit ------------------------------------------------
// ID-ja e videos YouTube nga një link (watch?v=..., youtu.be/..., embed/...), ose null
function youtube_id($url) {
    if (preg_match('~(?:youtu\.be/|youtube\.com/(?:watch\?v=|embed/|shorts/))([\w-]{11})~', (string)$url, $m)) return $m[1];
    return null;
}

// Adresa e plotë e një posteri: nëse poster_url është URL nga interneti (https://...) përdoret ashtu;
// nëse është rrugë lokale (uploads/posters/...) i shtohet adresa e faqes.
function poster_src($posterUrl) {
    return preg_match('~^https?://~i', (string)$posterUrl) ? $posterUrl : BASE_URL . $posterUrl;
}

// Adresa e fotos së filmit: posteri i ngarkuar, ose miniatura e trailer-it në YouTube (falas, pa API), ose null
function movie_image_url($movie) {
    if (!empty($movie['poster_url'])) return poster_src($movie['poster_url']);
    $vid = youtube_id(!empty($movie['video_url']) ? $movie['video_url'] : ($movie['trailer_url'] ?? ''));
    return $vid ? 'https://img.youtube.com/vi/' . $vid . '/maxresdefault.jpg' : null;
}

// Etiketa <img> e filmit (ose '' nëse s'ka foto). Nëse miniatura e madhe s'ekziston, kalon në një më të vogël.
function movie_img_tag($movie, $class = '') {
    $url = movie_image_url($movie);
    if (!$url) return '';
    $fallback = strpos($url, 'maxresdefault') !== false
        ? ' onerror="this.onerror=null;this.src=this.src.replace(\'maxresdefault\',\'hqdefault\')"' : '';
    // Foto nga interneti: referrerpolicy="no-referrer" (disa faqe e bllokojnë ndryshe); nëse linku s'punon, fshihet fotoja
    if (!$fallback && preg_match('~^https?://~i', $url)) {
        $fallback = ' referrerpolicy="no-referrer" onerror="this.style.display=\'none\'"';
    }
    return '<img class="' . e($class) . '" src="' . e($url) . '" alt="' . e($movie['title']) . '" loading="lazy"' . $fallback . '>';
}

// Gradient i bukur (ngjyra e ndryshme për çdo film) kur filmi s'ka foto
function gradient_css($id) {
    $h = ((int)$id * 47) % 360;
    return 'linear-gradient(135deg, hsl(' . $h . ' 55% 24%), hsl(' . (($h + 50) % 360) . ' 60% 10%))';
}

// Shfaq posterin; nëse filmi s'ka foto, shfaq një kuti me gradient dhe ikonë filmi
function poster_html($movie, $class = 'poster') {
    $img = movie_img_tag($movie, $class);
    if ($img) return $img;
    return '<div class="' . e($class) . ' poster-placeholder" style="background:' . gradient_css($movie['id'] ?? 0) . '"><i class="bi bi-film"></i></div>';
}

// Karta e vogël e një filmi (përdoret në ballina, kërkim, etj.)
// Karta e një filmi (Bootstrap). Vendoset brenda një <div class="row row-cols-..."> — shih movie_grid_class().
function movie_card($movie) {
    $url = BASE_URL . 'movie.php?id=' . (int)$movie['id'];
    echo '<div class="col"><a class="movie-card" href="' . $url . '">';
    echo '<div class="movie-card-img">' . poster_html($movie, 'poster');
    if (!empty($movie['year'])) echo '<span class="badge year-badge">' . e($movie['year']) . '</span>';
    echo '</div><div class="movie-card-body"><h3>' . e($movie['title']) . '</h3>';
    echo '<p>' . e($movie['genres'] ?? '') . '</p></div></a></div>';
}
// Klasat e rrjetës së kartave (sa kolona në çdo madhësi ekrani)
function movie_grid_class() { return 'row row-cols-2 row-cols-sm-3 row-cols-lg-4 row-cols-xl-6 g-3'; }

// Kthen HTML-në e videos sipas linkut: YouTube, Vimeo ose skedar .mp4
function video_embed_html($url) {
    if ($url === '' || $url === null) return '';
    // Link KËRKIMI në YouTube (youtube.com/results?...): nuk mund të futet si video,
    // prandaj shfaqim një buton që e hap kërkimin në YouTube.
    if (strpos($url, 'youtube.com/results') !== false) {
        return '<div class="d-flex flex-column align-items-center justify-content-center text-center p-3 bg-body-tertiary">'
             . '<i class="bi bi-youtube display-3 text-danger"></i><p class="mb-3">Ky film gjendet në YouTube.</p>'
             . '<a class="btn btn-primary" target="_blank" rel="noopener" href="' . e($url) . '"><i class="bi bi-search"></i> Kërko filmin në YouTube</a></div>';
    }
    if (preg_match('~(?:youtu\.be/|youtube\.com/(?:watch\?v=|embed/|shorts/))([\w-]{11})~', $url, $m)) {
        return '<iframe src="https://www.youtube.com/embed/' . e($m[1]) . '" allowfullscreen></iframe>';
    }
    if (preg_match('~vimeo\.com/(\d+)~', $url, $m)) {
        return '<iframe src="https://player.vimeo.com/video/' . e($m[1]) . '" allowfullscreen></iframe>';
    }
    return '<video controls src="' . e($url) . '"></video>';
}

// Yjet: kthen p.sh. "★★★★☆" nga një notë 0..5
function stars_html($rating) {
    $full = (int)round($rating);
    return str_repeat('★', $full) . str_repeat('☆', 5 - $full);
}

// Faqëzimi: "‹ Para  1 2 3 ... 10  Mbrapa ›"
// $params = filtrat aktualë (që t'i mbajmë kur ndërrojmë faqe)
// $anchor = pjesa e faqes ku të shkojë shfletuesi pas klikimit (p.sh. 'filmat' -> #filmat)
function render_pagination($total, $page, $perPage, $params = [], $anchor = '') {
    $pages = max(1, (int)ceil($total / $perPage));
    if ($pages <= 1) return;
    $link = function ($p) use ($params, $anchor) {
        return '?' . http_build_query(array_merge($params, ['page' => $p])) . ($anchor ? '#' . $anchor : '');
    };
    // Bootstrap pagination: <ul class="pagination"> me <li class="page-item"> për çdo faqe
    echo '<nav aria-label="Faqëzimi"><ul class="pagination justify-content-center flex-wrap mt-4">';
    echo '<li class="page-item' . ($page > 1 ? '' : ' disabled') . '"><a class="page-link" href="' . ($page > 1 ? $link($page - 1) : '#') . '">‹ Para</a></li>';
    $last = 0;
    for ($p = 1; $p <= $pages; $p++) {
        // shfaq faqen 1, të fundit dhe 2 para/pas faqes aktuale
        if ($p == 1 || $p == $pages || abs($p - $page) <= 2) {
            if ($last && $p - $last > 1) echo '<li class="page-item disabled"><span class="page-link">…</span></li>';
            echo '<li class="page-item' . ($p == $page ? ' active' : '') . '"><a class="page-link" href="' . $link($p) . '">' . $p . '</a></li>';
            $last = $p;
        }
    }
    echo '<li class="page-item' . ($page < $pages ? '' : ' disabled') . '"><a class="page-link" href="' . ($page < $pages ? $link($page + 1) : '#') . '">Mbrapa ›</a></li>';
    echo '</ul></nav>';
}

// --------------------------------------------------------------------
// G) INTELIGJENCA ARTIFICIALE (Google Gemini)
// --------------------------------------------------------------------

// Kontrollon nëse kemi lejë të bëjmë kërkesë (limitet nga Konfigurimet)
function ai_limit_ok(&$message) {
    global $pdo;
    $perMin = (int)get_setting('limit_per_minute', 15);
    $perDay = (int)get_setting('limit_per_day', 1500);

    $n = $pdo->query('SELECT COUNT(*) FROM ai_requests WHERE created_at > (NOW() - INTERVAL 1 MINUTE)')->fetchColumn();
    if ($n >= $perMin) { $message = "U arrit limiti i $perMin kërkesave në minutë. Provo pas pak."; return false; }

    $n = $pdo->query('SELECT COUNT(*) FROM ai_requests WHERE created_at > (NOW() - INTERVAL 1 DAY)')->fetchColumn();
    if ($n >= $perDay) { $message = "U arrit limiti i $perDay kërkesave në ditë."; return false; }
    return true;
}

// Dërgon një tekst (prompt) te Gemini dhe kthen përgjigjen.
// Kthen: [true, "teksti i përgjigjes"]  ose  [false, "mesazh gabimi"]
function call_gemini($prompt) {
    global $pdo;
    $apiKey = get_setting('api_key');
    if ($apiKey === '') return [false, 'API Key nuk është vendosur (Admin → Konfigurimet).'];

    $msg = '';
    if (!ai_limit_ok($msg)) return [false, $msg];

    $model = get_setting('ai_model', 'gemini-3.8-flash');
    $url = 'https://generativelanguage.googleapis.com/v1beta/models/' . urlencode($model) . ':generateContent';

    // Modelet Gemini 3.x "mendojnë" para se të përgjigjen; me nivel "low" përgjigjen shpejt.
    $useThinking = strpos($model, 'gemini-3') === 0 || $model === 'gemini-flash-latest';

    // Funksion i vogël që bën kërkesën; e thërrasim edhe një herë nëse Google nuk e pranon "thinkingConfig"
    $send = function ($withThinking) use ($url, $prompt, $apiKey) {
        $config = ['temperature' => 0.4, 'responseMimeType' => 'application/json']; // kërkojmë përgjigje JSON
        if ($withThinking) $config['thinkingConfig'] = ['thinkingLevel' => 'low'];
        $body = json_encode([
            'contents' => [['parts' => [['text' => $prompt]]]],
            'generationConfig' => $config,
        ]);
        // cURL = mjeti i PHP për të bërë kërkesa në internet
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $body,
            // Çelësi dërgohet në header (jo në adresë), që të mos shfaqet në log-e
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json', 'x-goog-api-key: ' . $apiKey],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 15,                 // sa pret për t'u lidhur
            CURLOPT_TIMEOUT        => 60,                 // sa pret gjithsej për përgjigjen
            CURLOPT_IPRESOLVE      => CURL_IPRESOLVE_V4,  // disa hostingje kanë probleme me IPv6
            CURLOPT_SSL_VERIFYPEER => SSL_VERIFY,
        ]);
        $response = curl_exec($ch);
        $error = curl_error($ch);
        $info = curl_getinfo($ch);   // kohët e lidhjes, për diagnostikim
        curl_close($ch);
        return [$response, $error, $info];
    };

    [$response, $curlError, $info] = $send($useThinking);
    // Nëse Google ankohet për "thinking", provojmë përsëri pa atë
    if ($response !== false && $useThinking && stripos($response, 'thinking') !== false && stripos($response, '"error"') !== false) {
        [$response, $curlError, $info] = $send(false);
    }

    // E regjistrojmë kërkesën për limitet
    $pdo->query('INSERT INTO ai_requests () VALUES ()');

    if ($response === false) {
        // Mesazh me detaje: ku ngeci lidhja?
        $detail = sprintf(
            ' [DNS: %.1fs, lidhja: %.1fs, SSL: %.1fs, gjithsej: %.1fs, IP: %s]',
            $info['namelookup_time'] ?? 0, $info['connect_time'] ?? 0,
            $info['appconnect_time'] ?? 0, $info['total_time'] ?? 0, $info['primary_ip'] ?? '-'
        );
        $hint = '';
        if (($info['connect_time'] ?? 0) == 0) {
            $hint = ' Serveri yt duket se nuk arrin dot te Google (hostingu mund ta bllokojë daljen drejt internetit). Pyet mbështetjen e hostingut.';
        } else {
            $hint = ' Lidhja u hap por Google nuk u përgjigj; provo përsëri ose zgjidh modelin "Gemini 3.1 Flash-Lite".';
        }
        return [false, 'Nuk u lidh dot me Google: ' . $curlError . $detail . $hint];
    }

    $data = json_decode($response, true);
    if (isset($data['error'])) return [false, 'Gabim nga Google: ' . ($data['error']['message'] ?? 'i panjohur')];

    $text = $data['candidates'][0]['content']['parts'][0]['text'] ?? '';
    if ($text === '') return [false, 'IA nuk ktheu përgjigje.'];
    return [true, $text];
}

// Përgjigjen e IA-së e kthen nga tekst JSON në array të PHP
function parse_ai_json($text) {
    $text = trim($text);
    $text = preg_replace('/^```(?:json)?\s*|\s*```$/', '', $text); // heq ```json nëse ka
    return json_decode($text, true);
}

// ---- KËRKIMI ME IA -------------------------------------------------
// Ideja: i japim IA-së listën e filmave tanë + kërkesën e përdoruesit.
// IA kthen dy gjëra:
//   1) "catalog"  = ID-të e filmave TANË që përputhen (nga databaza)
//   2) "external" = sugjerime filmash JASHTË katalogut tonë (nga njohuritë e IA-së),
//                   me arsyen dhe platformat ku zakonisht mund të gjenden.
// Kthen: ['movies'=>[...], 'external'=>[...], 'note'=>'mesazh', 'used_ai'=>true/false]
function ai_search($query) {
    $all = get_movies("m.status = 'aktiv'", [], 'm.id ASC', 200);

    // Lista e thjeshtuar që ia dërgojmë IA-së
    $list = [];
    foreach ($all as $m) {
        $list[] = [
            'id' => (int)$m['id'], 'title' => $m['title'], 'year' => $m['year'],
            'genres' => $m['genres'], 'tags' => $m['tags'],
            'description' => mb_substr((string)$m['description'], 0, 150),
        ];
    }
    $prompt = "Ti je ndihmës i një platforme filmash. Këtu është katalogu ynë (JSON):\n"
        . json_encode($list, JSON_UNESCAPED_UNICODE)
        . "\n\nKërkesa e përdoruesit (mund të ketë gabime shkrimi, kupto qëllimin): \"" . $query . "\"\n\n"
        . "Kthe VETËM një JSON objekt me dy fusha:\n"
        . "1) \"catalog\": array me ID-të numerike të filmave nga katalogu ynë që i përshtaten kërkesës (deri në 8, më i përshtatshmi i pari; array bosh nëse asnjë nuk i përshtatet).\n"
        . "2) \"external\": array me deri në 6 filma REALË që NUK janë në katalog dhe i përshtaten kërkesës (p.sh. sipas gjuhës, vendit, temës). "
        . "Çdo element: {\"title\": \"titulli\", \"year\": viti ose null, \"country\": \"vendi\", "
        . "\"why\": \"1-2 fjali në shqip pse i përshtatet kërkesës\", "
        . "\"where\": [\"platforma ku zakonisht gjendet, p.sh. YouTube, Netflix, Prime Video\"]}.\n"
        . "RREGULL: përfshi vetëm filma që je i sigurt se ekzistojnë; mos shpik tituj. "
        . "Nëse nuk je i sigurt për platformën, lëre \"where\" si array bosh.";

    [$ok, $text] = call_gemini($prompt);
    if ($ok) {
        $data = parse_ai_json($text);
        if (is_array($data)) {
            // Pranojmë edhe formatin e vjetër (vetëm listë ID-sh) për siguri
            $ids = isset($data['catalog']) ? $data['catalog'] : (array_values($data) === $data ? $data : []);
            $byId = [];
            foreach ($all as $m) $byId[$m['id']] = $m;
            $movies = [];
            foreach ((array)$ids as $id) if (is_numeric($id) && isset($byId[(int)$id])) $movies[] = $byId[(int)$id];

            // Pastrojmë sugjerimet e jashtme (nuk i besojmë verbërisht tekstit që vjen nga IA)
            $external = [];
            foreach ((array)($data['external'] ?? []) as $x) {
                if (!is_array($x) || empty($x['title'])) continue;
                $external[] = [
                    'title'   => mb_substr((string)$x['title'], 0, 120),
                    'year'    => (isset($x['year']) && is_numeric($x['year'])) ? (int)$x['year'] : null,
                    'country' => mb_substr((string)($x['country'] ?? ''), 0, 60),
                    'why'     => mb_substr((string)($x['why'] ?? ''), 0, 300),
                    'where'   => array_slice(array_map(fn($w) => mb_substr((string)$w, 0, 40), (array)($x['where'] ?? [])), 0, 5),
                ];
            }
            return ['movies' => $movies, 'external' => array_slice($external, 0, 6), 'note' => '', 'used_ai' => true];
        }
    }

    // PLAN B: nëse IA nuk punon (s'ka API Key, s'ka internet...), bëjmë kërkim të thjeshtë në DB
    $like = '%' . $query . '%';
    $movies = get_movies(
        "m.status = 'aktiv' AND (m.title LIKE :a OR m.description LIKE :b OR m.actors LIKE :c OR m.director LIKE :d
          OR m.id IN (SELECT mt.movie_id FROM movie_ai_tags mt JOIN ai_tags t ON t.id = mt.tag_id WHERE t.tag_name LIKE :e)
          OR m.id IN (SELECT mg.movie_id FROM movie_genres mg JOIN genres g ON g.id = mg.genre_id WHERE g.name LIKE :f))",
        [':a' => $like, ':b' => $like, ':c' => $like, ':d' => $like, ':e' => $like, ':f' => $like],
        'm.title ASC', 12
    );
    $note = 'IA nuk u përdor (' . ($ok ? 'përgjigje e papritur' : $text) . '). U bë kërkim i zakonshëm.';
    return ['movies' => $movies, 'external' => [], 'note' => $note, 'used_ai' => false];
}

// Linqet e kërkimit për një film jashtë katalogut (i krijojmë NE, nuk i marrim nga IA)
function external_search_links($title, $year) {
    $q = trim($title . ' ' . ($year ?: ''));
    return [
        'YouTube' => 'https://www.youtube.com/results?search_query=' . urlencode($q . ' full movie'),
        'Google'  => 'https://www.google.com/search?q=' . urlencode($q . ' ku mund ta shikoj'),
    ];
}

// ---- REKOMANDIMET ME IA -------------------------------------------
// Emrat e zhanreve që i pëlqejnë përdoruesit (zgjedhur në regjistrim + zhanret e filmave që ka pëlqyer)
function get_user_genre_names($userId) {
    global $pdo;
    $stmt = $pdo->prepare(
        "SELECT g.name FROM genres g JOIN user_preferences up ON up.genre_id = g.id WHERE up.user_id = ?
         UNION
         SELECT g.name FROM genres g JOIN movie_genres mg ON mg.genre_id = g.id
           JOIN user_lists ul ON ul.movie_id = mg.movie_id AND ul.type = 'liked' WHERE ul.user_id = ?"
    );
    $stmt->execute([$userId, $userId]);
    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}

// Filmat që përdoruesi s'i ka vlerësuar ende (kandidatët për rekomandim)
function get_candidate_movies($userId) {
    return get_movies(
        "m.status = 'aktiv' AND m.id NOT IN (SELECT movie_id FROM user_lists WHERE user_id = :u AND type IN ('liked','disliked'))",
        [':u' => $userId], 'm.id ASC', 200
    );
}

// REKOMANDIM PA IA (i shpejtë, falas): rendit filmat sipas zhanreve të përbashkëta.
// Përdoret në ballina dhe si "plan B" kur IA nuk punon.
// Kthen listë: [ ['movie'=>..., 'match'=>85, 'reason'=>'...'], ... ]
function recommend_by_genres($userId, $limit = 8) {
    $prefs = get_user_genre_names($userId);
    $items = [];
    foreach (get_candidate_movies($userId) as $m) {
        $movieGenres = $m['genres'] ? explode(', ', $m['genres']) : [];
        $common = array_values(array_intersect($movieGenres, $prefs));
        $match = count($common) > 0 ? min(95, 45 + count($common) * 25) : 30;
        $reason = count($common) > 0
            ? 'Përputhet me zhanret që preferon: ' . implode(', ', $common) . '.'
            : 'Film popullor në platformë që mund ta zbulosh.';
        $items[] = ['movie' => $m, 'match' => $match, 'reason' => $reason];
    }
    usort($items, fn($a, $b) => $b['match'] <=> $a['match']);  // më i larti i pari
    return array_slice($items, 0, $limit);
}

// REKOMANDIM ME IA. Kthen: ['items' => [...], 'note' => '...', 'used_ai' => bool]
function ai_recommend($userId) {
    global $pdo;
    $candidates = get_candidate_movies($userId);
    $prefs = get_user_genre_names($userId);

    // Titujt që ka pëlqyer / nuk ka pëlqyer
    $liked = []; $disliked = [];
    $stmt = $pdo->prepare('SELECT m.title, ul.type FROM user_lists ul JOIN movies m ON m.id = ul.movie_id
                           WHERE ul.user_id = ? AND ul.type IN (\'liked\',\'disliked\')');
    $stmt->execute([$userId]);
    foreach ($stmt->fetchAll() as $r) { if ($r['type'] === 'liked') $liked[] = $r['title']; else $disliked[] = $r['title']; }

    $list = [];
    foreach ($candidates as $m) {
        $list[] = ['id' => (int)$m['id'], 'title' => $m['title'], 'year' => $m['year'],
                   'genres' => $m['genres'], 'tags' => $m['tags'],
                   'description' => mb_substr((string)$m['description'], 0, 120)];
    }
    $prompt = "Ti je sistem rekomandimi filmash. Profili i përdoruesit:\n"
        . "- Zhanre të preferuara: " . implode(', ', $prefs) . "\n"
        . "- Filma që i ka pëlqyer: " . implode(', ', $liked) . "\n"
        . "- Filma që nuk i ka pëlqyer: " . implode(', ', $disliked) . "\n\n"
        . "Filmat e disponueshëm (JSON):\n" . json_encode($list, JSON_UNESCAPED_UNICODE) . "\n\n"
        . "Zgjidh deri në 6 filma më të përshtatshëm për këtë përdorues. Kthe VETËM një JSON array me objekte: "
        . "{\"id\": numri, \"match\": përqindja 0-100, \"reason\": \"1-2 fjali në shqip që shpjegojnë pse e rekomandon\"}.";

    [$ok, $text] = call_gemini($prompt);
    if ($ok) {
        $rows = parse_ai_json($text);
        if (is_array($rows)) {
            $byId = [];
            foreach ($candidates as $m) $byId[$m['id']] = $m;
            $items = [];
            foreach ($rows as $r) {
                if (isset($r['id'], $byId[$r['id']])) {
                    $items[] = ['movie' => $byId[$r['id']],
                                'match' => max(0, min(100, (int)($r['match'] ?? 70))),
                                'reason' => (string)($r['reason'] ?? '')];
                }
            }
            if ($items) return ['items' => $items, 'note' => '', 'used_ai' => true];
        }
    }
    // Plan B pa IA
    return ['items' => recommend_by_genres($userId, 6),
            'note' => 'IA nuk u përdor (' . ($ok ? 'përgjigje e papritur' : $text) . '). Rekomandimet bazohen në zhanret e tua.',
            'used_ai' => false];
}


// --------------------------------------------------------------------
// H) TRAILERAT NGA YOUTUBE (YouTube Data API)
// --------------------------------------------------------------------
// Ideja: për çdo film e kërkojmë trailer-in në YouTube vetëm NJË HERË,
// e ruajmë linkun e saktë në databazë (kolona trailer_url) dhe pastaj
// faqja e filmit e luan video-n brenda katrorit.
// Kërkon "YouTube API Key" (Admin -> Konfigurimet). Është falas (10 000 njësi/ditë;
// çdo kërkim kushton 100 njësi, pra rreth 100 filma në ditë).

// Teksti i kërkimit: nëse trailer_url është link kërkimi YouTube, marrim tekstin nga ai;
// përndryshe e ndërtojmë nga titulli dhe viti.
function youtube_query($movie) {
    $url = (string)($movie['trailer_url'] ?? '');
    if (strpos($url, 'youtube.com/results') !== false) {
        parse_str((string)parse_url($url, PHP_URL_QUERY), $p);
        if (!empty($p['search_query'])) return $p['search_query'];
    }
    return trim($movie['title'] . ' ' . ($movie['year'] ?? '') . ' official trailer');
}

// A është ky film pa video/trailer të saktë? (bosh ose vetëm link kërkimi)
function movie_needs_trailer($movie) {
    if (!empty($movie['video_url'])) return false;
    $t = (string)($movie['trailer_url'] ?? '');
    return $t === '' || strpos($t, 'youtube.com/results') !== false;
}

// Kërkon në YouTube dhe kthen ID-në e videos së parë që lejon embed (ose null + gabimin)
function youtube_find_video($query, &$error) {
    $key = get_setting('youtube_api_key');
    if ($key === '') { $error = 'YouTube API Key nuk është vendosur (Admin → Konfigurimet).'; return null; }

    $url = YT_API_URL . '?' . http_build_query([
        'part' => 'snippet', 'type' => 'video', 'maxResults' => 1,
        'videoEmbeddable' => 'true', 'q' => $query, 'key' => $key,
    ]);
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 15, CURLOPT_TIMEOUT => 30,
        CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4, CURLOPT_SSL_VERIFYPEER => SSL_VERIFY,
    ]);
    $response = curl_exec($ch);
    $curlError = curl_error($ch);
    curl_close($ch);

    if ($response === false) { $error = 'Nuk u lidh dot me YouTube: ' . $curlError; return null; }
    $data = json_decode($response, true);
    if (isset($data['error'])) { $error = 'Gabim nga YouTube: ' . ($data['error']['message'] ?? 'i panjohur'); return null; }
    $id = $data['items'][0]['id']['videoId'] ?? null;
    if (!$id) { $error = 'Nuk u gjet asnjë video për: ' . $query; return null; }
    return $id;
}

// Gjen trailer-in e një filmi dhe e ruan në databazë. Kthen linkun e ri ose null.
function resolve_trailer($movie, &$error) {
    global $pdo;
    $id = youtube_find_video(youtube_query($movie), $error);
    if (!$id) return null;
    $link = 'https://www.youtube.com/watch?v=' . $id;
    $pdo->prepare('UPDATE movies SET trailer_url = ? WHERE id = ?')->execute([$link, $movie['id']]);
    return $link;
}


// --------------------------------------------------------------------
// I) ZHANRET SI BUTONA TË ZGJEDHSHËM (Bootstrap "btn-check")
// --------------------------------------------------------------------
// $genres = lista nga get_all_genres(); $selected = ID-të e zgjedhura.
// Çdo zhanër është një checkbox i fshehur (btn-check) + një label që duket si buton kapsulë.
function genre_chips($genres, $selected = []) {
    echo '<div class="d-flex flex-wrap gap-2">';
    foreach ($genres as $g) {
        $id = 'genre' . (int)$g['id'];
        echo '<input type="checkbox" class="btn-check genre-check" name="genres[]" id="' . $id . '" value="' . (int)$g['id'] . '" autocomplete="off"'
           . (in_array($g['id'], $selected) ? ' checked' : '') . '>';
        echo '<label class="btn btn-outline-primary btn-sm rounded-pill" for="' . $id . '">' . e($g['name']) . '</label>';
    }
    echo '</div>';
}
