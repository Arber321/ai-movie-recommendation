<?php
// ====================================================================
// api/ai_search.php  —  API PËR KËRKIMIN ME IA (kthen JSON, jo faqe HTML)
// ====================================================================
// Përdorimi:  http://localhost/movie-ai-app/api/ai_search.php?q=film me mister
// Një "API" është adresë që kthen të dhëna (JSON) në vend të faqes së plotë.
// Faqet mund ta thërrasin me JavaScript (fetch) p.sh. për kërkim live.
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json; charset=utf-8');   // i themi shfletuesit se kthejmë JSON

$q = clean($_GET['q'] ?? '');
if ($q === '') {
    http_response_code(400);   // 400 = kërkesë e gabuar
    echo json_encode(['error' => 'Mungon parametri q.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$result = ai_search($q);   // njëlloj si search.php, por këtu e kthejmë si JSON

// Kthejmë vetëm fushat që duhen (jo të gjitha kolonat)
$movies = array_map(fn($m) => [
    'id' => (int)$m['id'], 'title' => $m['title'], 'year' => $m['year'], 'genres' => $m['genres'],
    'poster_url' => $m['poster_url'] ? poster_src($m['poster_url']) : null,
    'link' => BASE_URL . 'movie.php?id=' . $m['id'],
], $result['movies']);

echo json_encode(['used_ai' => $result['used_ai'], 'note' => $result['note'], 'movies' => $movies, 'external' => $result['external']], JSON_UNESCAPED_UNICODE);
