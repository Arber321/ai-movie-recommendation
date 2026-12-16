<?php
// ====================================================================
// config/constants.php  —  VARIABLA GLOBALE TË FAQES
// ====================================================================
// "define" krijon një konstante: një vlerë që e përdorim kudo në projekt
// dhe që nuk ndryshon kurrë gjatë ekzekutimit.

// Emri i faqes (del në titull dhe në menu)
define('SITE_NAME', 'Rekomanduesi i Filmave me IA');

// Adresa e faqes në localhost. DUHET të përfundojë me "/".
// Nëse e ke emërtuar dosjen ndryshe nga "movie-ai-app", ndryshoje këtu.
// Lëre bosh ('') që të zbulohet AUTOMATIKISHT (punon në localhost dhe në hosting).
// Nëse zbulimi gabon, shkruaje dorazi, p.sh. 'https://filma.albcrm.com/'
define('BASE_URL_MANUAL', '');

if (BASE_URL_MANUAL !== '') {
    define('BASE_URL', BASE_URL_MANUAL);
} else {
    $scheme  = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $docRoot = str_replace('\\', '/', (string)realpath($_SERVER['DOCUMENT_ROOT'] ?? ''));
    $root    = str_replace('\\', '/', (string)realpath(dirname(__DIR__)));
    $folder  = ($docRoot !== '' && strpos($root, $docRoot) === 0) ? substr($root, strlen($docRoot)) : '/movie-ai-app';
    define('BASE_URL', $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . rtrim($folder, '/') . '/');
}

// Rruga fizike e projektit në kompjuter (p.sh. C:/xampp/htdocs/movie-ai-app/)
define('ROOT_PATH', dirname(__DIR__) . '/');

// Ku ruhen posterat (rruga në disk) dhe si i lidhim në HTML (rruga relative)
define('UPLOAD_DIR', ROOT_PATH . 'uploads/posters/');
define('UPLOAD_URL', 'uploads/posters/');

// Sa rreshta shfaqen në çdo faqe të tabelave të adminit (faqëzimi)
define('PER_PAGE', 5);

// Kontrolli i certifikatës SSL kur lidhemi me Google.
// Nëse në XAMPP të del gabimi "SSL certificate problem",
// ndryshoje në false VETËM për testim në localhost.
define('SSL_VERIFY', true);

// Adresa e YouTube Data API (për gjetjen automatike të trailer-ave). Mos e ndrysho.
define('YT_API_URL', 'https://www.googleapis.com/youtube/v3/search');
