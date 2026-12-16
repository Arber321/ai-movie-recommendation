<?php
// ====================================================================
// register.php  —  FORMA E REGJISTRIMIT (Krijo Llogari të Re)
// ====================================================================
require_once __DIR__ . '/includes/functions.php';
if (is_logged_in()) redirect('index.php');   // nëse je kyçur, s'ke pse regjistrohesh
$page_title = 'Regjistrohu';

$errors = [];
$old = ['name' => '', 'email' => '', 'genres' => []];   // për ta mbajtur atë që shkroi nëse ka gabim
$genres = get_all_genres();

// Kjo pjesë ekzekutohet VETËM kur shtypet butoni "Regjistrohu" (metoda POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = clean($_POST['name'] ?? '');
    $email    = clean($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm'] ?? '';
    $picked   = array_map('intval', $_POST['genres'] ?? []);
    $terms    = isset($_POST['terms']);
    $old = ['name' => $name, 'email' => $email, 'genres' => $picked];

    // --- VALIDIMI: kontrollojmë çdo fushë ---
    if ($name === '') $errors[] = 'Shkruaj emrin dhe mbiemrin.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'E-maili nuk është i vlefshëm.';
    if (strlen($password) < 6) $errors[] = 'Fjalëkalimi duhet të ketë të paktën 6 karaktere.';
    if ($password !== $confirm) $errors[] = 'Fjalëkalimet nuk përputhen.';
    if (count($picked) < 3) $errors[] = 'Zgjidh të paktën 3 zhanre të preferuara.';
    if (!$terms) $errors[] = 'Duhet të pranosh kushtet e përdorimit.';

    // Kontrollojmë nëse ky email ekziston tashmë
    if (!$errors) {
        $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');   // ? = vlera vendoset më poshtë (e sigurt)
        $stmt->execute([$email]);
        if ($stmt->fetch()) $errors[] = 'Ky e-mail është regjistruar tashmë.';
    }

    // Nëse s'ka gabime, ruajmë përdoruesin
    if (!$errors) {
        // password_hash() e kthen fjalëkalimin në një tekst të koduar që s'kthehet dot mbrapsht
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $pdo->prepare('INSERT INTO users (name, email, password) VALUES (?, ?, ?)')->execute([$name, $email, $hash]);
        $userId = $pdo->lastInsertId();   // ID e përdoruesit që sapo u krijua

        // Ruajmë zhanret e preferuara
        foreach ($picked as $gid) {
            $pdo->prepare('INSERT IGNORE INTO user_preferences (user_id, genre_id) VALUES (?, ?)')->execute([$userId, $gid]);
        }
        set_flash('success', 'Llogaria u krijua! Tani mund të hysh.');
        redirect('login.php');
    }
}

require_once __DIR__ . '/includes/header.php';
?>
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-6">
            <div class="auth-card">
                <h1 class="text-center mb-4">Krijo Llogari të Re</h1>

                <?php foreach ($errors as $err): ?>
                    <div class="alert alert-danger py-2"><?= e($err) ?></div>
                <?php endforeach; ?>

                <form method="post">
                    <div class="mb-3">
                        <label class="form-label" for="name">Emri &amp; Mbiemri</label>
                        <input type="text" class="form-control" id="name" name="name" value="<?= e($old['name']) ?>" placeholder="Shkruaj emrin tënd..." required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="email">E-mail</label>
                        <input type="email" class="form-control" id="email" name="email" value="<?= e($old['email']) ?>" placeholder="shembull@email.com" required>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label" for="password">Fjalëkalimi</label>
                            <input type="password" class="form-control" id="password" name="password" placeholder="Min. 6 karaktere" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="confirm">Konfirmo Fjalëkalimin</label>
                            <input type="password" class="form-control" id="confirm" name="confirm" placeholder="Rishkruaj fjalëkalimin..." required>
                        </div>
                    </div>

                    <label class="form-label">Zhanret e preferuara (Zgjidh të paktën 3)</label>
                    <?php genre_chips($genres, $old['genres']); ?>
                    <p class="muted mt-2 mb-3" id="genre-counter"></p>

                    <div class="form-check mb-4">
                        <input class="form-check-input" type="checkbox" name="terms" id="terms" required>
                        <label class="form-check-label" for="terms">Pajtohem me kushtet dhe rregullat e përdorimit.</label>
                    </div>

                    <button class="btn btn-primary btn-lg w-100" type="submit">Regjistrohu</button>
                </form>
                <p class="text-center mt-3 mb-0">Ke llogari? <a href="login.php">Kyçu këtu</a></p>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
