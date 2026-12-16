<?php
// ====================================================================
// admin/users.php  —  LISTA E PËRDORUESVE
// ====================================================================
// Kërkim, filtër sipas rolit, shtim manual, Ndrysho / Fshij / Blloko / Aktivizo.
$page_title = 'Përdoruesit';
require_once __DIR__ . '/includes/header.php';

$me = current_user_id();
$errors = [];

// ---- VEPRIMET (vijnë nga butonat si formë POST) ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $uid = (int)($_POST['id'] ?? 0);

    if ($action === 'add') {
        // Shto përdorues manualisht
        $name = clean($_POST['name'] ?? ''); $email = clean($_POST['email'] ?? '');
        $pass = $_POST['password'] ?? ''; $role = ($_POST['role'] ?? 'user') === 'admin' ? 'admin' : 'user';
        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pass) < 6) {
            $errors[] = 'Plotëso emrin, një e-mail të vlefshëm dhe fjalëkalim me min. 6 karaktere.';
        } else {
            $chk = $pdo->prepare('SELECT id FROM users WHERE email = ?'); $chk->execute([$email]);
            if ($chk->fetch()) { $errors[] = 'Ky e-mail ekziston tashmë.'; }
            else {
                $pdo->prepare('INSERT INTO users (name, email, password, role) VALUES (?,?,?,?)')
                    ->execute([$name, $email, password_hash($pass, PASSWORD_DEFAULT), $role]);
                set_flash('success', 'Përdoruesi u shtua.');
                redirect('admin/users.php');
            }
        }
    } elseif ($uid === $me) {
        // Mbrojtje: admini s'mund ta bllokojë ose fshijë veten
        set_flash('error', 'Nuk mund ta bllokosh ose fshish llogarinë tënde.');
        redirect('admin/users.php');
    } elseif ($action === 'block') {
        $pdo->prepare("UPDATE users SET status = 'joaktiv' WHERE id = ?")->execute([$uid]);
        set_flash('success', 'Përdoruesi u bllokua.'); redirect('admin/users.php');
    } elseif ($action === 'activate') {
        $pdo->prepare("UPDATE users SET status = 'aktiv' WHERE id = ?")->execute([$uid]);
        set_flash('success', 'Përdoruesi u aktivizua.'); redirect('admin/users.php');
    } elseif ($action === 'delete') {
        $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$uid]);
        set_flash('success', 'Përdoruesi u fshi.'); redirect('admin/users.php');
    }
}

// ---- FILTRAT + FAQËZIMI (njësoj si te movies.php) ----
$q = clean($_GET['q'] ?? '');
$role = $_GET['role'] ?? '';
$page = max(1, (int)($_GET['page'] ?? 1));

$where = ['1']; $params = [];
if ($q !== '') { $where[] = '(name LIKE :q1 OR email LIKE :q2)'; $params[':q1'] = $params[':q2'] = "%$q%"; }
if (in_array($role, ['admin', 'user'])) { $where[] = 'role = :r'; $params[':r'] = $role; }
$whereSql = implode(' AND ', $where);

$count = $pdo->prepare("SELECT COUNT(*) FROM users WHERE $whereSql");
$count->execute($params);
$total = (int)$count->fetchColumn();

$offset = ($page - 1) * PER_PAGE;
$stmt = $pdo->prepare("SELECT * FROM users WHERE $whereSql ORDER BY id DESC LIMIT " . PER_PAGE . " OFFSET $offset");
$stmt->execute($params);
$users = $stmt->fetchAll();
?>
<h1>Lista e Përdoruesve</h1>
<?php foreach ($errors as $err): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endforeach; ?>

<form class="toolbar" method="get">
    <input class="form-control" type="text" name="q" value="<?= e($q) ?>" placeholder="Kërko përdorues...">
    <select class="form-select" name="role">
        <option value="">Roli (Të gjitha)</option>
        <option value="user" <?= $role === 'user' ? 'selected' : '' ?>>Përdorues</option>
        <option value="admin" <?= $role === 'admin' ? 'selected' : '' ?>>Administrator</option>
    </select>
    <button class="btn btn-primary" type="submit">Filtro</button>
</form>

<!-- <details> = kuti që hapet/mbyllet me klikim, pa JavaScript -->
<details style="margin-bottom:1rem">
    <summary class="btn btn-primary" style="display:inline-block">+ Shto Përdorues</summary>
    <form method="post" style="margin-top:1rem;max-width:420px">
        <input type="hidden" name="action" value="add">
        <label class="form-label">Emri &amp; Mbiemri</label><input class="form-control" type="text" name="name" required>
        <label class="form-label">E-mail</label><input class="form-control" type="email" name="email" required>
        <label class="form-label">Fjalëkalimi</label><input class="form-control" type="password" name="password" required>
        <label class="form-label">Roli</label>
        <select class="form-select" name="role"><option value="user">Përdorues</option><option value="admin">Administrator</option></select>
        <br><button class="btn btn-primary" type="submit">Ruaj përdoruesin</button>
    </form>
</details>

<div class="table-wrap">
<table class="table table-hover align-middle mb-0">
    <thead><tr><th>Foto</th><th>Emri / Email</th><th>Roli</th><th>Data e Regjistrimit</th><th>Statusi</th><th>Veprimet</th></tr></thead>
    <tbody>
    <?php foreach ($users as $u): ?>
        <tr>
            <td><div class="poster poster-placeholder" style="width:45px;height:45px;font-size:1.4rem">👤</div></td>
            <td><strong><?= e($u['name']) ?></strong><br><span class="muted"><?= e($u['email']) ?></span></td>
            <td><?= $u['role'] === 'admin' ? 'Administrator' : 'Përdorues' ?></td>
            <td><?= date('d.m.Y', strtotime($u['created_at'])) ?></td>
            <td><span class="dot <?= $u['status'] === 'aktiv' ? 'dot-on' : 'dot-off' ?>"></span><?= $u['status'] === 'aktiv' ? 'Aktiv' : 'Jo Aktiv' ?></td>
            <td class="actions">
                <a class="btn btn-sm btn-outline-secondary" href="edit_user.php?id=<?= $u['id'] ?>">Ndrysho</a>
                <form method="post" data-confirm="Të fshihet përdoruesi &quot;<?= e($u['name']) ?>&quot;?">
                    <input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $u['id'] ?>">
                    <button class="btn btn-sm btn-outline-secondary" type="submit">Fshij</button>
                </form>
                <form method="post">
                    <input type="hidden" name="id" value="<?= $u['id'] ?>">
                    <?php if ($u['status'] === 'aktiv'): ?>
                        <input type="hidden" name="action" value="block"><button class="btn btn-sm btn-primary" type="submit">Blloko</button>
                    <?php else: ?>
                        <input type="hidden" name="action" value="activate"><button class="btn btn-sm btn-primary" type="submit">Aktivizo</button>
                    <?php endif; ?>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$users): ?><tr><td colspan="6">Nuk u gjet asnjë përdorues.</td></tr><?php endif; ?>
    </tbody>
</table>
</div>

<div class="toolbar" style="justify-content:space-between;margin-top:1rem">
    <span>Duke shfaqur <?= $total ? $offset + 1 : 0 ?>-<?= min($offset + PER_PAGE, $total) ?> nga <?= $total ?> përdorues</span>
    <?php render_pagination($total, $page, PER_PAGE, ['q' => $q, 'role' => $role]); ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
