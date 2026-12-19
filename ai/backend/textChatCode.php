<?php
// Log session ID for debugging


// Helper function to calculate total characters in chat history
function calculateHistorySize($messages) {
    $totalChars = 0;
    foreach ($messages as $msg) {
        if (isset($msg['content'])) {
            $totalChars += strlen($msg['content']);
        }
    }
    return $totalChars;
}

// Debug endpoint to check session status


// Endpoint to get chat history
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action']) && $_GET['action'] === 'get_history' && isset($_GET['model'])) {
    $model = $_GET['model'];
    
    // Ensure session is active and log for debugging

    
    // Get chat history or empty array if not set
    $chatHistory = isset($_SESSION['chat_history'][$model]) ? $_SESSION['chat_history'][$model] : [];
    
    // Remove system messages for display
    $displayHistory = array_filter($chatHistory, function($msg) {
        return $msg['role'] !== 'system';
    });
    
    // Limit history to 5000 characters, keeping the most recent messages
    $maxCharacters = 5000;
    $limitedHistory = [];
    $totalChars = 0;
    
    // Reverse the array to process from the most recent message
    $reversedHistory = array_reverse($displayHistory);
    
    foreach ($reversedHistory as $msg) {
        $msgLength = strlen($msg['content']);
        if ($totalChars + $msgLength <= $maxCharacters) {
            // We can add this message
            array_unshift($limitedHistory, $msg); // Add to the beginning to restore original order
            $totalChars += $msgLength;
        } else {
            // We've reached the limit, stop adding messages
            break;
        }
    }

    
    // Force session write
    session_write_close();
    
    header('Content-Type: application/json');
    echo json_encode([
        'status' => 'success', 
        'history' => $limitedHistory,
        'truncated' => count($limitedHistory) < count($displayHistory),
        'originalCount' => count($displayHistory),
        'limitedCount' => count($limitedHistory),
        'charactersUsed' => $totalChars
    ]);
    exit;
}

// Endpoint to clear chat history
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'clear_history' && isset($_POST['model'])) {
    $model = $_POST['model'];
    
    // Log for debugging

    
    if (isset($_SESSION['chat_history'][$model])) {
        // Keep only the system message if it exists
        $systemMessage = null;
        foreach ($_SESSION['chat_history'][$model] as $msg) {
            if ($msg['role'] === 'system') {
                $systemMessage = $msg;
                break;
            }
        }
        
        $_SESSION['chat_history'][$model] = $systemMessage ? [$systemMessage] : [];
        
        // Explicitly save the session
        session_write_close();
        session_start();
    }
    
    header('Content-Type: application/json');
    echo json_encode(['status' => 'success', 'message' => 'History cleared']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['prompt']) && ($_POST['action'] ?? '') !== 'generate') {
    $isAjax = isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest';
    
    $prompt = trim($_POST['prompt']);
    if (empty($prompt)) {
        if ($isAjax) {
            echo json_encode(['status' => 'error', 'message' => 'Please enter a prompt.']);
            exit;
        } else {
            echo "<div class='alert alert-warning mt-4'>Please enter a prompt.</div>";
            exit;
        }
    }

    // API details
    $url = 'https://gen.pollinations.ai/v1/chat/completions';

    // Get selected model, default to openai
    $model = $_POST['model'] ?? '';
    header('Content-Type: application/json');
    if ($token === '') {
        echo json_encode(['status' => 'error', 'message' => 'AI service is not configured. Please contact the administrator.']);
        exit;
    }
    if (!is_string($model) || !in_array($model, array_column($models, 'name'), true)) {
        echo json_encode(['status' => 'error', 'message' => 'Model unavailable. Refresh the page and select an available model.']);
        exit;
    }

    $attachments=[];
    $uploads=$_FILES['chat_images']??null;
    if($uploads){
        $selected=array_values(array_filter($models,static fn($m)=>$m['name']===$model))[0]??[];
        if(!in_array('image',$selected['input_modalities']??[],true)){echo json_encode(['status'=>'error','message'=>'This model does not accept images.']);exit;}
        $names=$uploads['name']??[];
        if(!is_array($names)||count($names)>3){echo json_encode(['status'=>'error','message'=>'Maximum 3 images.']);exit;}
        $total=0;
        foreach($names as $i=>$name){
            $tmp=$uploads['tmp_name'][$i]??'';
            $size=$uploads['size'][$i]??0;$total+=$size;
            if(($uploads['error'][$i]??1)!==UPLOAD_ERR_OK||!is_uploaded_file($tmp)||$size>2097152||$total>4194304){echo json_encode(['status'=>'error','message'=>'Image upload failed or exceeds size limit (2 MB each, 4 MB total).']);exit;}
            $info=@getimagesize($tmp);
            if(!$info||!in_array($info['mime'],['image/jpeg','image/png','image/webp'],true)||$info[0]*$info[1]>20000000){echo json_encode(['status'=>'error','message'=>'Use JPEG, PNG or WebP images up to 20 megapixels.']);exit;}
            $attachments[]='data:'.$info['mime'].';base64,'.base64_encode(file_get_contents($tmp));
        }
    }
    // Get the current model's chat history
    $modelHistory = $_SESSION['chat_history'][$model] ?? [];

    // Trim history before adding new messages to stay within limits
    $maxHistoryCharsForApi = 4500; // A bit less than 5000 to be safe
    $currentChars = calculateHistorySize($modelHistory);

    if ($currentChars > $maxHistoryCharsForApi) {
        $systemMessages = [];
        $userAssistantMessages = [];
        
        foreach ($modelHistory as $msg) {
            if ($msg['role'] === 'system') {
                $systemMessages[] = $msg;
            } else {
                $userAssistantMessages[] = $msg;
            }
        }
        
        $trimmedMessages = $userAssistantMessages;
        while (calculateHistorySize(array_merge($systemMessages, $trimmedMessages)) > $maxHistoryCharsForApi && count($trimmedMessages) > 2) {
            array_shift($trimmedMessages);
        }
        
        $modelHistory = array_merge($systemMessages, $trimmedMessages);

    }
    
    // Add system message for context if this is a new conversation
    if (empty($modelHistory)) {
        $modelHistory[] = [
            'role' => 'system',
            'content' => 'You are a helpful assistant. Please provide informative and thoughtful responses.'
        ];
    }
    
    // Add the new user message to history
    $modelHistory[] = [
        'role' => 'user',
        'content' => $prompt,
        'timestamp' => time(),
        'images' => $attachments
    ];
    
    // Prepare the request data with conversation history
    $data = [
        'model' => $model,
        'messages' => array_map(static function($message){
            $images=$message['images']??[];unset($message['timestamp'],$message['images']);
            if($images){$parts=[['type'=>'text','text'=>$message['content']]];foreach($images as $image)$parts[]=['type'=>'image_url','image_url'=>['url'=>$image]];$message['content']=$parts;}
            return $message;
        }, $modelHistory),
        'stream' => false,
    ];

    // Initialize cURL
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
    curl_setopt($ch, CURLOPT_TIMEOUT, 120);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $token
    ]);

    // Execute the request
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    // Log the raw API response for debugging


    if ($httpCode === 200) {
        $result = json_decode($response, true);
        // Log the decoded response

        
        if (isset($result['choices'][0]['message']['content'])) {
            $generatedText = $result['choices'][0]['message']['content'];
            // Log the extracted content

            
            // Add the AI response to the chat history
            $modelHistory[] = [
                'role' => 'assistant',
                'content' => $generatedText,
                'timestamp' => time()
            ];
            
            // Check if we need to trim history (keeping max 10000 characters)
            $maxHistoryChars = 10000; // Twice the display limit to allow for some buffer
            $totalChars = calculateHistorySize($modelHistory);
            
            if ($totalChars > $maxHistoryChars) {
                // We need to trim the history, preserving system messages and most recent messages
                $systemMessages = [];
                $userAssistantMessages = [];
                
                // Separate system messages from user/assistant messages
                foreach ($modelHistory as $msg) {
                    if ($msg['role'] === 'system') {
                        $systemMessages[] = $msg;
                    } else {
                        $userAssistantMessages[] = $msg;
                    }
                }
                
                // Keep removing oldest messages until we're under the limit
                $trimmedMessages = $userAssistantMessages;
                while (calculateHistorySize(array_merge($systemMessages, $trimmedMessages)) > $maxHistoryChars && count($trimmedMessages) > 2) {
                    // Remove the oldest non-system message (at the beginning)
                    array_shift($trimmedMessages);
                }
                
                // Rebuild the history with system messages and trimmed user/assistant messages
                $modelHistory = array_merge($systemMessages, $trimmedMessages);

            }
            
            // Bound retained image payloads per model.
            $imageBytes=0;
            for($i=count($modelHistory)-1;$i>=0;$i--){
                $bytes=array_sum(array_map('strlen',$modelHistory[$i]['images']??[]));
                if($imageBytes+$bytes>6000000)unset($modelHistory[$i]['images']);else $imageBytes+=$bytes;
            }
            // Save updated history back to session
            $_SESSION['chat_history'][$model] = $modelHistory;
            
            // Force session write to disk
            session_write_close();
            
            // Restart the session to ensure changes are available for future requests
            session_start();
            
            // Get full chat history for this model to send to the client
            $chatHistory = isset($_SESSION['chat_history'][$model]) ? $_SESSION['chat_history'][$model] : [];
            
            // Log for debugging

            
            if ($isAjax) {
                echo json_encode([
                    'status' => 'success', 
                    'text' => $generatedText, 
                    'model' => $model, 
                    
                    'history' => $chatHistory
                ]);
            } else {
                echo "<div class='alert alert-success mt-4'><h2>Generated Text:</h2><p>" . htmlspecialchars($generatedText) . "</p></div>";
            }
        } else {
            if ($isAjax) {
                echo json_encode(['status' => 'error', 'message' => 'Unexpected response format.']);
            } else {
                echo "<div class='alert alert-warning mt-4'>Error: Unexpected response format.</div>";
            }
        }
    } else {
        if ($isAjax) {
            echo json_encode(['status' => 'error', 'message' => ($httpCode === 429 ? 'Rate limit reached. Try again later.' : ($httpCode === 402 ? 'Insufficient AI balance.' : 'AI request failed (HTTP ' . $httpCode . ').'))]);
        } else {
            echo "<div class='alert alert-danger mt-4'>Error: HTTP $httpCode - " . htmlspecialchars($response) . "</div>";
        }
    }
    
    if ($isAjax) exit;
}