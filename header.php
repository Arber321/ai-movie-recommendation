<?php
// ====================================================================
// includes/header.php  —  KRYET E ÇDO FAQEJE PUBLIKE (Bootstrap 5)
// ====================================================================
// Përmban: <head> (Bootstrap nga CDN), menunë e sipërme (navbar) dhe hapjen e <main>.
// Çdo faqe e përfshin me:  require_once 'includes/header.php';
// Para se ta përfshish, vendos $page_title = 'Titulli i faqes';
// SHËNIM: nuk lejohet të dalë asnjë tekst para header() / redirect(),
// prandaj logjikën (formën, ridrejtimet) e shkruajmë PARA këtij skedari.

$flash = get_flash();                          // mesazhi i radhës (success/error), nëse ka
$currentPage = basename($_SERVER['PHP_SELF']); // faqja aktuale (për ta nënvizuar në menu)
function nav_active($file) { global $currentPage; return $currentPage === $file ? ' active' : ''; }
?>
<!DOCTYPE html>
<html lang="sq" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($page_title ?? SITE_NAME) ?> | <?= SITE_NAME ?></title>
    <!-- Bootstrap 5 dhe ikonat e tij (nga CDN — duhet internet) -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@500;600;700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <!-- Stili ynë (mbi Bootstrap) -->
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/style.css">
</head>
<body>

<!-- MENUJA E SIPËRME: në ekran të vogël kthehet në buton "hamburger" -->
<nav class="navbar navbar-expand-lg sticky-top site-nav">
    <div class="container">
        <a class="navbar-brand" href="<?= BASE_URL ?>index.php"><i class="bi bi-film"></i> Rekomanduesi i Filmave me IA</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainMenu" aria-controls="mainMenu" aria-expanded="false" aria-label="Hap menunë">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainMenu">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <li class="nav-item"><a class="nav-link<?= nav_active('index.php') ?>" href="<?= BASE_URL ?>index.php">Ballina</a></li>
                <li class="nav-item"><a class="nav-link<?= nav_active('search.php') ?>" href="<?= BASE_URL ?>search.php"><i class="bi bi-stars"></i> Kërko me IA</a></li>
                <?php if (is_logged_in()): ?>
                    <li class="nav-item"><a class="nav-link<?= nav_active('recommendations.php') ?>" href="<?= BASE_URL ?>recommendations.php">Rekomandime</a></li>
                <?php endif; ?>
            </ul>
            <div class="d-flex align-items-center gap-2">
                <?php if (is_logged_in()): ?>
                    <div class="dropdown">
                        <button class="btn btn-outline-secondary btn-sm dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-person-circle"></i> <?= e($_SESSION['name']) ?>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="<?= BASE_URL ?>recommendations.php">Rekomandimet e mia</a></li>
                            <?php if (is_admin()): ?>
                                <li><a class="dropdown-item" href="<?= BASE_URL ?>admin/index.php">Paneli i Adminit</a></li>
                            <?php endif; ?>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="<?= BASE_URL ?>logout.php">Dil</a></li>
                        </ul>
                    </div>
                <?php else: ?>
                    <a class="btn btn-outline-light btn-sm" href="<?= BASE_URL ?>login.php">Hyr</a>
                    <a class="btn btn-primary btn-sm" href="<?= BASE_URL ?>register.php">Regjistrohu</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>

<?php if ($flash): ?>
    <div class="container pt-3">
        <div class="alert alert-<?= flash_class($flash['type']) ?> alert-dismissible fade show" role="alert">
            <?= e($flash['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Mbyll"></button>
        </div>
    </div>
<?php endif; ?>

<main>
