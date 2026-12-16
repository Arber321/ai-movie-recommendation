<?php
// ====================================================================
// admin/edit_user.php  —  NDRYSHO NJË PËRDORUES
// ====================================================================
$page_title = 'Ndrysho Përdorues';
require_once __DIR__ . '/includes/header.php';

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
$stmt->execute([$id]);
$user = $stmt->fetch();
if (!$user) { set_flash('error', 'Përdoruesi nuk u gjet.'); redirect('admin/users.php'); }

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name  = clean($_POST['name'] ?? '');
    $email = clean($_POST['email'] ?? '');
    $role  = ($_POST['role'] ?? 'user') === 'admin' ? 'admin' : 'user';
    $newPass = $_POST['password'] ?? '';

    if ($name === '') $errors[] = 'Emri është i detyrueshëm.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'E-maili nuk është i vlefshëm.';
    if ($newPass !== '' && strlen($newPass) < 6) $errors[] = 'Fjalëkalimi i ri duhet të ketë min. 6 karaktere.';
    if ($id === current_user_id() && $role !== 'admin') $errors[] = 'Nuk mund ta heqësh vetes rolin e administratorit.';

    // Emaili s'duhet të jetë i një përdoruesi tjetër
    $chk = $pdo->prepare('SELECT id FROM users WHERE email = ? AND id <> ?');
    $chk->execute([$email, $id]);
    if ($chk->fetch()) $errors[] = 'Ky e-mail përdoret nga dikush tjetër.';

    if (!$errors) {
        $pdo->prepare('UPDATE users SET name=?, email=?, role=? WHERE id=?')->execute([$name, $email, $role, $id]);
        if ($newPass !== '') {   // ndryshojmë fjalëkalimin vetëm nëse admini shkroi një të ri
            $pdo->prepare('UPDATE users SET password=? WHERE id=?')->execute([password_hash($newPass, PASSWORD_DEFAULT), $id]);
        }
        set_flash('success', 'Përdoruesi u përditësua.');
        redirect('admin/users.php');
    }
    $user = array_merge($user, ['name' => $name, 'email' => $email, 'role' => $role]);
}
?>
<h1>Ndrysho Përdoruesin</h1>
<?php foreach ($errors as $err): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endforeach; ?>

<form method="post" style="max-width:460px">
    <label class="form-label">Emri &amp; Mbiemri</label>
    <input class="form-control" type="text" name="name" value="<?= e($user['name']) ?>" required>
    <label class="form-label">E-mail</label>
    <input class="form-control" type="email" name="email" value="<?= e($user['email']) ?>" required>
    <label class="form-label">Roli</label>
    <select class="form-select" name="role">
        <option value="user" <?= $user['role'] === 'user' ? 'selected' : '' ?>>Përdorues</option>
        <option value="admin" <?= $user['role'] === 'admin' ? 'selected' : '' ?>>Administrator</option>
    </select>
    <label class="form-label">Fjalëkalim i ri (lëre bosh që të mbetet i njëjti)</label>
    <input class="form-control" type="password" name="password">
    <div class="form-buttons">
        <a class="btn btn-secondary" href="users.php">Anulo</a>
        <button class="btn btn-primary" type="submit">Ruaj Ndryshimet</button>
    </div>
</form>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
