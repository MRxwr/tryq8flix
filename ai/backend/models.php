<?php
require_once __DIR__ . '/modelPricing.php';
function fetchModels($token) {
    $ch = curl_init('https://gen.pollinations.ai/models?category=text');
    $headers = ['Accept: application/json'];
    if ($token !== '') $headers[] = 'Authorization: Bearer ' . $token;
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HTTPHEADER => $headers, CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_TIMEOUT => 15]);
    $response = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    $data = json_decode($response ?: '', true);
    if ($status !== 200 || !is_array($data)) return [];
    $rows = $data['data'] ?? $data;
    $models = [];
    $free = aiFreeNames('text');
    foreach ($rows as $row) {
        if (!is_array($row) || ($row['category'] ?? '') !== 'text' || !is_bool($row['paid_only'] ?? null)) continue;
        if (($row['health']['status'] ?? '') === 'down' || ($row['health']['listed'] ?? true) === false) continue;
        $id = $row['id'] ?? $row['name'] ?? '';
        if (!is_string($id) || $id === '') continue;
        if (isset($row['supported_endpoints']) && !in_array('/v1/chat/completions', array_map(static function ($endpoint) { return parse_url($endpoint, PHP_URL_PATH); }, $row['supported_endpoints']), true)) continue;
        $row['name'] = $id;
        $row['subtitle'] = $row['description'] ?? '';
        $row['description'] = ($row['title'] ?? $row['description'] ?? $id);
        $row['tier'] = aiTier($row,$free);
        $models[$id] = $row;
    }
    uasort($models, static function ($a, $b) { return $a['tier'] <=> $b['tier']; });
    return array_values($models);
}
