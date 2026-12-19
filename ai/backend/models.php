<?php
function fetchModels($token) {
    $ch = curl_init('https://gen.pollinations.ai/text/models?source=official');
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
    foreach ($rows as $row) {
        if (!is_array($row)) continue;
        $id = $row['id'] ?? $row['name'] ?? '';
        if (!is_string($id) || $id === '') continue;
        if (isset($row['supported_endpoints']) && !in_array('/v1/chat/completions', $row['supported_endpoints'], true)) continue;
        $row['name'] = $id;
        $row['description'] = $row['description'] ?? $id;
        $models[$id] = $row;
    }
    return array_values($models);
}
