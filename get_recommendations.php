<?php
// ====================================================================
// api/get_recommendations.php  —  API PËR REKOMANDIMET (JSON)
// ====================================================================
// Përdoruesi duhet të jetë kyçur: rekomandimet bazohen te historiku i tij.
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json; charset=utf-8');

if (!is_logged_in()) {
    http_response_code(401);   // 401 = s'je i kyçur
    echo json_encode(['error' => 'Duhet të kyçesh.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$result = ai_recommend(current_user_id());

$items = array_map(fn($i) => [
    'id' => (int)$i['movie']['id'], 'title' => $i['movie']['title'],
    'match' => $i['match'], 'reason' => $i['reason'],
    'link' => BASE_URL . 'movie.php?id=' . $i['movie']['id'],
], $result['items']);

echo json_encode(['used_ai' => $result['used_ai'], 'note' => $result['note'], 'recommendations' => $items], JSON_UNESCAPED_UNICODE);
