<?php
// ====================================================================
// login.php  —  FORMA E KYÇJES (Mirë se vjen përsëri!)
// ====================================================================
require_once __DIR__ . '/includes/functions.php';
if (is_logged_in()) redirect('index.php');
$page_title = 'Hyr';

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = clean($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    // 1) Gjejmë përdoruesin me këtë email
    $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    // 2) password_verify() krahason fjalëkalimin e shkruar me atë të koduar në DB
    if (!$user || !password_verify($password, $user['password'])) {
        $error = 'E-maili ose fjalëkalimi është i gabuar.';
    } elseif ($user['status'] !== 'aktiv') {
        $error = 'Llogaria jote është e bllokuar. Kontakto administratorin.';
    } else {
        // 3) Sukses! Ruajmë të dhënat në SESION — kështu faqja "të kujton" te çdo klikim
        session_regenerate_id(true);          // masë sigurie
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['name']    = $user['name'];
        $_SESSION['role']    = $user['role'];
        redirect($user['role'] === 'admin' ? 'admin/index.php' : 'index.php');
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-7 col-lg-5">
            <div class="auth-card">
                <h1 class="text-center mb-4">Mirë se vjen përsëri!</h1>

                <?php if ($error): ?><div class="alert alert-danger py-2"><?= e($error) ?></div><?php endif; ?>

                <form method="post">
                    <div class="mb-3">
                        <label class="form-label" for="email">E-mail</label>
                        <input type="email" class="form-control form-control-lg" id="email" name="email" value="<?= e($email) ?>" placeholder="shembull@email.com" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label" for="password">Fjalëkalimi</label>
                        <input type="password" class="form-control form-control-lg" id="password" name="password" placeholder="Shkruaj fjalëkalimin tënd..." required>
                    </div>
                    <div class="form-check mb-4">
                        <input class="form-check-input" type="checkbox" id="showpass" data-toggle-password="password">
                        <label class="form-check-label" for="showpass">Shfaq fjalëkalimin</label>
                    </div>
                    <button class="btn btn-primary btn-lg w-100" type="submit">Hyr</button>
                </form>
                <p class="text-center mt-3 mb-1">Nuk ke llogari? <a href="register.php">Regjistrohu këtu</a></p>
                <p class="muted text-center">Demo: admin@email.com / admin123 &bull; user@email.com / user123</p>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
