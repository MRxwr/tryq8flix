<?php
require_once __DIR__ . '/modelPricing.php';
// Refresh the image catalog on each request; fail closed if unavailable.
$imageModels = [];
$free = aiFreeNames('image');
$ch = curl_init('https://gen.pollinations.ai/models?category=image');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_CONNECTTIMEOUT => 5,
    CURLOPT_TIMEOUT => 15,
    CURLOPT_HTTPHEADER => ['Accept: application/json']
]);
$response = curl_exec($ch);
$status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);
$catalog = json_decode($response ?: '', true);
if ($status === 200 && is_array($catalog)) {
    foreach (($catalog['data'] ?? $catalog) as $row) {
        if (!is_array($row) || ($row['category'] ?? '') !== 'image' || !is_bool($row['paid_only'] ?? null)) continue;
        if (($row['health']['listed'] ?? true) === false || ($row['health']['status'] ?? '') === 'down') continue;
        $name = $row['name'] ?? $row['id'] ?? '';
        if (!is_string($name) || $name === '') continue;
        $imageModels[$name] = [
            'name' => $name,
            'paid_only' => $row['paid_only'],
            'tier' => aiTier($row,$free),
            'description' => $row['title'] ?? $name,
            'type' => $row['description'] ?? 'Image generation',
            'apiEndpoint' => 'https://gen.pollinations.ai/image/'
        ];
    }
}
uasort($imageModels, static function ($a, $b) { return $a['tier'] <=> $b['tier']; });
$imageModels = array_values($imageModels);

// Function to generate image from the Pollinations API
function generateImage($model, $prompt, $params = []) {
    global $imageModels;
    if (!is_string($model) || !in_array($model, array_column($imageModels, 'name'), true)) {
        return ['success' => false, 'message' => 'Image model unavailable. Refresh and select a current model.'];
    }
    if (!is_string($prompt) || trim($prompt) === '') {
        return ['success' => false, 'message' => 'Image prompt is required.'];
    }
    $prompt = trim($prompt);
    $query = ['model' => $model, 'nologo' => 'true'];
    foreach (['width' => 1024, 'height' => 1024, 'steps' => 30] as $field => $default) {
        $value = filter_var($params[$field] ?? $default, FILTER_VALIDATE_INT);
        $min = $field === 'steps' ? 10 : 256;
        $max = $field === 'steps' ? 100 : 1024;
        if ($value === false || $value < $min || $value > $max) {
            return ['success' => false, 'message' => 'Invalid image ' . $field];
        }
        $query[$field] = $value;
    }
    if (isset($params['guidance_scale']) && is_numeric($params['guidance_scale'])) {
        $query['guidance_scale'] = (float)$params['guidance_scale'];
    }
    $imageUrl = 'https://gen.pollinations.ai/image/' . rawurlencode($prompt)
        . '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);

    $key = trim((string)getenv('POLLINATIONS_API_KEY'));
    if (!$key) {
        $env = @parse_ini_file(dirname(__DIR__) . '/.env', false, INI_SCANNER_RAW);
        $key = trim((string)($env['POLLINATIONS_API_KEY'] ?? ''));
    }
    if (!$key) return ['success'=>false,'message'=>'API key missing.'];
    $ch = curl_init($imageUrl);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER=>true, CURLOPT_CONNECTTIMEOUT=>10, CURLOPT_TIMEOUT=>180,
        CURLOPT_HTTPHEADER=>['Authorization: Bearer '.$key, 'Accept: image/*']
    ]);
    $body = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($status !== 200 || !is_string($body)) {
        return ['success'=>false,'message'=>$status === 402 ? 'Insufficient balance or key budget.' : 'Image generation failed (HTTP '.$status.').'];
    }
    $info = @getimagesizefromstring($body);
    $types = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp','image/gif'=>'gif'];
    if (!$info || !isset($types[$info['mime']])) {
        return ['success'=>false,'message'=>'Unsupported or invalid image response.'];
    }
    $dir = dirname(__DIR__) . '/generated-images';
    if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
        return ['success'=>false,'message'=>'Image storage unavailable.'];
    }
    $name = bin2hex(random_bytes(24)) . '.' . $types[$info['mime']];
    if (@file_put_contents($dir.'/'.$name, $body, LOCK_EX) !== strlen($body)) {
        @unlink($dir.'/'.$name);
        return ['success'=>false,'message'=>'Could not save generated image.'];
    }
    return ['success'=>true,'image_url'=>'/ai/generated-images/'.$name,
        'prompt'=>$prompt,'model'=>$model,'width'=>$info[0],'height'=>$info[1]];

}

// Function to store image history in session
function storeImageHistory($model, $prompt, $imageUrl, $params = []) {
    // Start session if not already started
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    // Initialize image history array if not exists
    if (!isset($_SESSION['image_history'])) {
        $_SESSION['image_history'] = [];
    }
    
    // Initialize model history array if not exists
    if (!isset($_SESSION['image_history'][$model])) {
        $_SESSION['image_history'][$model] = [];
    }
    
    // Create image entry
    $imageEntry = [
        'prompt' => $prompt,
        'imageUrl' => $imageUrl,
        'params' => $params,
        'timestamp' => time()
    ];
    
    // Add to model's history
    $_SESSION['image_history'][$model][] = $imageEntry;
    
    // Limit history size to prevent session bloat (keep last 20 images)
    $maxHistorySize = 20;
    if (count($_SESSION['image_history'][$model]) > $maxHistorySize) {
        $_SESSION['image_history'][$model] = array_slice($_SESSION['image_history'][$model], -$maxHistorySize);
    }
}

// Function to get image history for a model
function getImageHistory($model) {
    // Start session if not already started
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    if (isset($_SESSION['image_history'][$model])) {
        return $_SESSION['image_history'][$model];
    }
    
    return [];
}

// Function to clear image history for a model
function clearImageHistory($model) {
    // Start session if not already started
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    if (isset($_SESSION['image_history'][$model])) {
        $_SESSION['image_history'][$model] = [];
        return true;
    }
    
    return false;
}

// Handle API requests
$isGet = $_SERVER['REQUEST_METHOD'] === 'GET';
$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';

// Handle debug session requests
if ($isGet && isset($_GET['debug_image_session'])) {
    header('Content-Type: application/json');
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    // Return session info for debugging
    echo json_encode([
        'session_id' => session_id(),
        'has_image_history' => isset($_SESSION['image_history']),
        'models' => isset($_SESSION['image_history']) ? array_keys($_SESSION['image_history']) : [],
        'history_counts' => isset($_SESSION['image_history']) ? array_map('count', $_SESSION['image_history']) : []
    ]);
    exit;
}

// Handle image generation and history API requests
if ($isPost) {
    header('Content-Type: application/json');
    
    // Handle different actions
    $action = $_POST['action'] ?? '';
    
    // Generate new image
    if ($action === 'generate') {
        // Get POST parameters
        $model = $_POST['model'] ?? '';
        $prompt = $_POST['prompt'] ?? '';
        
        // Additional parameters
        $params = [];
        if (isset($_POST['width'])) $params['width'] = $_POST['width'];
        if (isset($_POST['height'])) $params['height'] = $_POST['height'];
        if (isset($_POST['steps'])) $params['steps'] = $_POST['steps'];
        if (isset($_POST['guidance_scale'])) $params['guidance_scale'] = $_POST['guidance_scale'];
        
        // Generate the image
        $result = generateImage($model, $prompt, $params);
        
        // Store in session history
        if ($result['success']) {
            storeImageHistory($model, $prompt, $result['image_url'], $params);
        }
        
        // Return the result as JSON
        echo json_encode($result);
        exit;
    }
    // Get history for a model
    else if ($action === 'get_history') {
        $model = $_POST['model'] ?? '';
        if (empty($model)) {
            echo json_encode(['status' => 'error', 'message' => 'Model name is required']);
            exit;
        }
        
        $history = getImageHistory($model);
        echo json_encode([
            'status' => 'success',
            'model' => $model,
            'history' => $history
        ]);
        exit;
    }
    // Clear history for a model
    else if ($action === 'clear_history') {
        $model = $_POST['model'] ?? '';
        if (empty($model)) {
            echo json_encode(['status' => 'error', 'message' => 'Model name is required']);
            exit;
        }
        
        $success = clearImageHistory($model);
        echo json_encode([
            'status' => $success ? 'success' : 'error',
            'message' => $success ? 'History cleared successfully' : 'Failed to clear history'
        ]);
        exit;
    }
}
?>
