<?php require_once("backend/textChatBackend.php"); ?>
<?php require_once("backend/imageGenBackend.php"); ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>AI Hub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <?php include 'css/textChatStyles.php'; ?>
    <?php include 'css/imageGenStyles.php'; ?>
<style>
.ai-workspace { display:grid; grid-template-columns:minmax(260px, 320px) minmax(0,1fr); width:100%; height:100vh; height:100dvh; overflow:hidden; }
.ai-workspace > #modelsList, .ai-workspace > #imageModelsList { grid-column:1; grid-row:1; width:100%; height:100%; max-height:none; min-height:0; border-radius:0; border-right:1px solid #ddd; }
.ai-workspace > #chatContainer, .ai-workspace > #imageGeneratorContainer { grid-column:2; grid-row:1; width:100%; height:100%; max-width:none; max-height:none; min-width:0; min-height:0; margin:0; border-radius:0; box-shadow:none; position:relative; }
.ai-workspace .chat-header, .ai-workspace .image-generator-header { border-radius:0; flex-shrink:0; }
.ai-workspace .chat-info { min-width:0; }
.ai-workspace .chat-info h2 { overflow-wrap:anywhere; }
.ai-workspace .models-list, .ai-workspace .chat-messages, .ai-workspace .image-preview-area { min-height:0; flex:1 1 0; overflow:auto; }
.ai-workspace .chat-footer, .ai-workspace .image-generator-footer { flex-shrink:0; padding-bottom:max(10px,env(safe-area-inset-bottom)); }
.ai-workspace .image-result { max-width:min(100%, 760px); height:auto; flex-shrink:0; object-fit:contain; }
.ai-workspace .image-prompt-bubble { flex-shrink:0; }
.ai-workspace .ai-message, .ai-workspace .user-message { overflow-wrap:anywhere; }
.ai-workspace pre { max-width:100%; overflow:auto; }
.ai-workspace .message-input { max-height:30vh; min-width:0; }
.ai-workspace .image-model-avatar { flex-shrink:0; }
.room-placeholder { grid-column:2; grid-row:1; display:flex; flex-direction:column; align-items:center; justify-content:center; color:#667; text-align:center; padding:24px; }
.room-placeholder i { font-size:36px; margin-bottom:16px; }
.room-placeholder h2 { font-size:22px; }
@media(min-width:768px) {
 .ai-workspace:has(#chatContainer[style*="display: flex"]) > #modelsList { display:flex!important; }
 .ai-workspace:has(#imageGeneratorContainer[style*="display: flex"]) > #imageModelsList { display:flex!important; }
 .ai-workspace:has(#chatContainer[style*="display: flex"]) .room-placeholder,
 .ai-workspace:has(#imageGeneratorContainer[style*="display: flex"]) .room-placeholder { display:none; }
 .ai-workspace .back-button { display:none; }
}
@media(max-width:767px) {
 .ai-workspace { grid-template-columns:minmax(0,1fr); }
 .ai-workspace > #chatContainer, .ai-workspace > #imageGeneratorContainer { grid-column:1; }
 .room-placeholder { display:none; }
 .ai-workspace .back-button { display:flex; align-items:center; justify-content:center; min-width:36px; min-height:44px; cursor:pointer; }
 .ai-workspace .message-input { font-size:16px; }
}

/* Modern workspace theme */
:root { --chat-primary:#0f766e; --chat-secondary:#0d9488; --chat-header:#fff; --chat-sent:#e2f3ef; --chat-received:#fff; --chat-bg:#f8fafb; }
body { font-family: system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif; color:#17252e; background:#f8fafb; }
.ai-workspace { grid-template-columns:minmax(280px, 340px) minmax(0,1fr); }
.ai-workspace > #modelsList,.ai-workspace > #imageModelsList { background:#f3f6f7; border-color:#e1e7e9; }
.ai-workspace .models-header { background:transparent; color:#17252e; padding:24px 20px 14px; }
.ai-workspace .models-header h2 { font-size:19px; font-weight:750; letter-spacing:-.6px; }
.ai-workspace .models-header i { color:#0f766e; }
.ai-workspace .models-search { background:transparent; border:0; margin:0; padding:8px 16px 14px; }
.ai-workspace .models-search input { background:#fff; border:1px solid #e0e6e8; border-radius:11px; font-size:13px; padding:11px 14px; }
.ai-workspace .tab-navigation { background:#e5ebed; width:auto; margin:0 16px 12px; padding:4px; border-radius:12px; gap:4px; min-height:44px; flex-shrink:0; }
.ai-workspace .tab-button { background:transparent; color:#63747c; border:0; border-radius:8px; font-size:13px; padding:8px; font-weight:600; }
.ai-workspace .tab-button.active { background:#fff; color:#0f766e; box-shadow:0 1px 4px #17252e14; }
.ai-workspace .models-list { padding:0 10px 12px; }
.ai-workspace .model-item,.ai-workspace .image-model-item { align-items:center; border:1px solid transparent; border-radius:12px; padding:11px 10px; margin:2px 0; gap:11px; }
.ai-workspace .model-item:hover,.ai-workspace .image-model-item:hover { background:#e8eff0; }
.ai-workspace .model-item.is-selected,.ai-workspace .image-model-item.is-selected { background:#dcefeb; border-color:#c5e3dc; }
.ai-workspace .model-avatar,.ai-workspace .image-model-avatar,.ai-workspace .avatar { background:#dcefeb; color:#0f766e; width:40px; height:40px; border-radius:12px; font-size:15px; font-weight:700; margin:0; flex-shrink:0; }
.ai-workspace .model-name { font-size:13px; font-weight:650; margin-bottom:3px; }
.ai-workspace .model-description { font-size:11.5px; color:#697981; }
.ai-workspace .chat-header,.ai-workspace .image-generator-header { background:#fff; color:#17252e; padding:14px 24px; gap:12px; border-bottom:1px solid #e5eaec; min-height:72px; }
.ai-workspace .chat-info h2 { font-size:15px; font-weight:700; }
.ai-workspace .chat-info small { color:#74838b; font-size:12px; }
.ai-workspace .clear-chat-button,.ai-workspace .image-options-button { color:#60717a!important; opacity:1!important; padding:10px!important; border-radius:9px; }
.ai-workspace .clear-chat-button:hover,.ai-workspace .image-options-button:hover { background:#eef2f3; color:#0f766e!important; }
.ai-workspace .chat-messages,.ai-workspace .image-preview-area { background:#f8fafb; background-image:none; padding:24px max(24px,calc((100% - 900px)/2)); scrollbar-width:thin; }
.ai-workspace .user-message,.ai-workspace .ai-message,.ai-workspace .image-prompt-bubble { border-radius:16px; padding:12px 16px; box-shadow:none; line-height:1.6; font-size:14px; }
.ai-workspace .ai-message { border:1px solid #e5eaec; }
.ai-workspace .user-message::after,.ai-workspace .ai-message::after,.ai-workspace .image-prompt-bubble::after { display:none; }
.ai-workspace .image-result { border-radius:16px; box-shadow:0 3px 14px #17252e12; align-self:flex-start; max-width:min(100%,640px); }
.ai-workspace .image-prompt-bubble { margin:8px 0; }
.ai-workspace .chat-footer,.ai-workspace .image-generator-footer { background:#f8fafb; border:0; padding:12px max(24px,calc((100% - 900px)/2)) max(20px,env(safe-area-inset-bottom)); }
.ai-workspace .input-group { background:#fff; border:1px solid #dce4e7; border-radius:18px; padding:8px; gap:8px; align-items:flex-end; box-shadow:0 3px 12px #17252e08; }
.ai-workspace .message-input,.ai-workspace #imagePrompt { border:0; background:transparent; border-radius:10px!important; padding:10px; box-shadow:none; }
.ai-workspace .send-button,.ai-workspace #sendImageBtn { border-radius:12px!important; background:#0f766e; color:#fff; flex-shrink:0; }
.ai-workspace .send-button:hover,.ai-workspace #sendImageBtn:hover { background:#115e59; }
.room-placeholder { background:#f8fafb; color:#73838b; }
.room-placeholder i { background:#e2f3ef; color:#0f766e; padding:22px; border-radius:24px; }
.room-placeholder h2 { color:#17252e; font-weight:700; letter-spacing:-.5px; }
@media(max-width:767px) {
 .ai-workspace { grid-template-columns:minmax(0,1fr); }
 .ai-workspace .chat-header,.ai-workspace .image-generator-header { padding:10px 12px; gap:8px; min-height:64px; }
 .ai-workspace .chat-messages,.ai-workspace .image-preview-area { padding:16px; }
 .ai-workspace .chat-footer,.ai-workspace .image-generator-footer { padding:8px 12px max(12px,env(safe-area-inset-bottom)); }
 .ai-workspace .models-header { padding-top:max(24px,env(safe-area-inset-top)); }
 .ai-workspace .message-input { font-size:16px; }
}

#imageOptionsModal .modal-content { border:1px solid #e1e7e9; border-radius:22px; box-shadow:0 24px 80px #17252e30; overflow:hidden; color:#17252e; }
#imageOptionsModal .modal-header { background:#fff; color:#17252e; border-bottom:1px solid #e5eaec; padding:22px 24px; border-radius:0; }
#imageOptionsModal .modal-title { font-size:18px; font-weight:700; letter-spacing:-.4px; }
#imageOptionsModal .btn-close { filter:none; opacity:.65; }
#imageOptionsModal .modal-body { padding:24px; }
#imageOptionsModal .modal-body > .mb-3 { background:#f5f8f8; border:1px solid #e5eaec; border-radius:14px; padding:14px 16px; }
#imageOptionsModal .form-label { font-size:14px; font-weight:650; }
#imageOptionsModal small { color:#73838b; font-size:12px; }
#imageOptionsModal .modal-footer { padding:16px 24px 24px; gap:8px; }
#imageOptionsModal .modal-footer .btn { border-radius:10px; padding:10px 16px; font-size:14px; font-weight:600; }
#imageOptionsModal .btn-secondary { background:#f0f3f4; color:#42545d; border:1px solid #e1e7e9; }
#imageOptionsModal #saveImageOptions { background:#0f766e; color:white; border:0; }
.modal-backdrop.show { opacity:.38; }
@media(max-width:575px) { #imageOptionsModal .modal-dialog { margin:16px; } #imageOptionsModal .modal-body { padding:16px; } #imageOptionsModal .modal-header,#imageOptionsModal .modal-footer { padding:16px; } }

.ai-workspace .sender-row { display:flex; align-items:flex-start; gap:10px; width:100%; margin:0 0 18px; flex-shrink:0; }
.ai-workspace .sender-row.from-user { flex-direction:row-reverse; }
.ai-workspace .sender-avatar { width:34px; height:34px; flex:0 0 34px; display:grid; place-items:center; border-radius:11px; background:#dcefeb; color:#0f766e; font-size:14px; }
.ai-workspace .from-user .sender-avatar { background:#e4e9ef; color:#526475; }
.ai-workspace .sender-content { min-width:0; max-width:calc(100% - 44px); display:flex; flex-direction:column; align-items:flex-start; }
.ai-workspace .from-user .sender-content { align-items:flex-end; }
.ai-workspace .sender-name { font-size:12px; font-weight:650; color:#62747d; margin:0 3px 6px; overflow-wrap:anywhere; }
.ai-workspace .sender-content > .user-message,.ai-workspace .sender-content > .ai-message,.ai-workspace .sender-content > .image-prompt-bubble { margin:0; max-width:100%; width:fit-content; }
.ai-workspace .sender-content > .image-result { width:auto; max-width:100%; max-height: min(460px, 60dvh); height:auto; object-fit:contain; margin:0; border:8px solid white; border-radius:16px; background:white; }
.ai-workspace .sender-content { width:fit-content; }
@media(max-width:767px) { .ai-workspace .sender-row { gap:8px; } .ai-workspace .sender-avatar { width:30px; height:30px; flex-basis:30px; } .ai-workspace .sender-content { max-width:calc(100% - 38px); } .ai-workspace .sender-content > .image-result { max-height:50dvh; border-width:5px; } }

.ai-workspace .input-group > textarea.message-input,
.ai-workspace .input-group > #imagePrompt {
    box-sizing:border-box; height:64px!important; min-height:64px!important; max-height:64px!important;
    line-height:22px; padding:10px; overflow-y:auto!important; resize:none; field-sizing:fixed;
}

.ai-workspace .image-result { cursor:zoom-in; }
.image-actions { display:flex; flex-wrap:wrap; gap:8px; margin-top:8px; }
.image-actions button { border:1px solid #dce4e7; background:white; color:#42545d; border-radius:9px; padding:7px 12px; font-size:12px; }
.image-actions button:hover { color:#0f766e; background:#e2f3ef; }
.image-actions button:disabled { opacity:.5; }
.image-action-status { font-size:12px; color:#62747d; margin-top:5px; }
#fullImageViewer { border:0; border-radius:16px; padding:12px; background:#fff; max-width:96vw; max-height:96dvh; overflow:auto; }
#fullImageViewer::backdrop { background:#101820d9; }
#fullImageViewer img { display:block; max-width:none; height:auto; }
#fullImageViewer .viewer-toolbar { position:sticky; top:0; left:0; display:flex; justify-content:space-between; align-items:center; gap:12px; background:white; padding:8px; z-index:1; }

.ai-workspace .chat-footer .input-group,
.ai-workspace .image-generator-footer .input-group { align-items:center; }
.ai-workspace .chat-footer #sendBtn,
.ai-workspace .image-generator-footer #sendImageBtn {
    width:54px; height:54px; flex:0 0 54px; align-self:center;
    font-size:21px; border-radius:14px!important;
}

.ai-workspace .paid-model { background:#fff1f1; border-color:#f8dddd; }
.ai-workspace .paid-model:hover,.ai-workspace .paid-model.is-selected { background:#ffe0e0; border-color:#efb8b8; }
.ai-workspace .paid-model .model-avatar,.ai-workspace .paid-model .image-model-avatar { background:#fbdada; color:#a33c3c; }
.ai-workspace .paid-label { color:#a33c3c; font-size:10px; font-weight:650; }

.ai-workspace .tab-navigation { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); }
.ai-workspace .tab-button { padding:8px 2px; font-size:12px; }
#mediaSidebar { grid-column:1;grid-row:1; background:#f3f6f7; border-right:1px solid #e1e7e9; min-height:0; flex-direction:column; }
#mediaRoom { grid-column:2;grid-row:1;min-width:0;min-height:0;flex-direction:column;background:#f8fafb; }
#mediaRoom video { max-width:100%;max-height:55dvh;border-radius:12px; }
#mediaRoom audio { max-width:100%;width:320px; }
#mediaRoom .sender-content { max-width:calc(100% - 44px); }
#mediaRoom .chat-messages { display:flex;flex-direction:column; }
#mediaRoom .input-group textarea { flex:1;min-width:0; }
#aiWorkspace.media-mode > :not(#mediaSidebar):not(#mediaRoom) { display:none!important; }
#mediaSidebar .model-item:not(.paid-model) .model-avatar { background:#dcefeb; }
@media(max-width:767px){#mediaRoom{grid-column:1;} #aiWorkspace.media-mode.media-open #mediaSidebar{display:none!important;}}

.ai-workspace .model-item:not(.paid-model),.ai-workspace .image-model-item:not(.paid-model) { background:#edf7f3; border-color:#dcefeb; }
.ai-workspace .model-item:not(.paid-model).is-selected,.ai-workspace .image-model-item:not(.paid-model).is-selected { background:#dcefeb; border-color:#a9d6c9; }

.ai-workspace .tab-button {display:flex;align-items:center;justify-content:center;min-height:42px;}
.ai-workspace .tab-button i {font-size:18px;margin:0;}
.ai-workspace .chat-info {min-width:0;flex:1;}
.ai-workspace .room-subtitle {display:block;white-space:normal;overflow-wrap:anywhere;line-height:1.4;font-size:12px;}

.ai-workspace .quest-model,.ai-workspace .quest-model:not(.paid-model) {background:#fff5df;border-color:#f0dfb8;}
.ai-workspace .quest-model.is-selected,.ai-workspace .quest-model:not(.paid-model).is-selected,.ai-workspace .quest-model:hover {background:#ffebbf;border-color:#e4c785;}
.ai-workspace .quest-model .model-avatar,.ai-workspace .quest-model .image-model-avatar,#mediaSidebar .quest-model .model-avatar {background:#f8e4b7;color:#946200;}
.ai-workspace .tier-label {font-size:10px;font-weight:650;margin-left:4px;}
.ai-workspace .quest-model .tier-label {color:#946200;}
.ai-workspace .free-model .tier-label {color:#237943;}
.ai-workspace .paid-model .tier-label {color:#a33c3c;}
</style>
</head>
<body>
    <main class="ai-workspace" id="aiWorkspace">
        <!-- Models List View (WhatsApp contacts style) -->
        <div class="models-list-container" id="modelsList">
            <div class="models-header">
                <h2 class="m-0">AI Hub</h2>
            </div>
            <div class="models-search">
                <input type="text" id="modelSearch" placeholder="Search models..." class="form-control">
            </div>
            
            <!-- Tab Navigation -->
            <div class="tab-navigation">
                <div class="tab-button active" id="chatTabButton" title="Chat" aria-label="Chat" role="button" tabindex="0">
                    <i class="fas fa-comments" aria-hidden="true"></i>
                </div>
                <div class="tab-button" id="imageTabButton" title="Images" aria-label="Images" role="button" tabindex="0">
                    <i class="fas fa-image" aria-hidden="true"></i>
                </div>
            </div>
            <div class="models-list" id="modelsListItems">
                <?php 
                if (is_array($models) && isset($models[0]) && is_array($models[0])) {
                    // API returned objects
                    foreach ($models as $modelObj): 
                        $name = $modelObj['name'] ?? 'unknown';
                        $desc = $modelObj['description'] ?? $name;
                        $firstLetter = strtoupper(substr($name, 0, 1));
                ?>
                <div class="model-item<?php echo [' free-model',' quest-model',' paid-model'][$modelObj['tier'] ?? 2]; ?>" data-vision="<?php echo in_array('image', $modelObj['input_modalities'] ?? [], true) ? '1' : '0'; ?>" data-model="<?php echo htmlspecialchars($name); ?>" data-desc="<?php echo htmlspecialchars($desc); ?>" data-subtitle="<?php echo htmlspecialchars($modelObj['subtitle'] ?? $modelObj['type'] ?? '', ENT_QUOTES); ?>">
                    <div class="model-avatar"><?php echo htmlspecialchars($firstLetter); ?></div>
                    <div class="model-info">
                        <div class="model-name"><?php echo htmlspecialchars($desc); ?> <span class="tier-label"><?php echo ['Free','Quest','Paid'][$modelObj['tier'] ?? 2]; ?></span></div>
                        <div class="model-description"><?php echo htmlspecialchars($modelObj['subtitle'] ?? ''); ?></div>
                    </div>
                </div>
                <?php 
                    endforeach;
                } elseif (is_array($models)) {
                    // Fallback or simple array of strings
                    foreach ($models as $model): 
                        $firstLetter = strtoupper(substr($model, 0, 1));
                ?>
                <div class="model-item" data-model="<?php echo htmlspecialchars($model); ?>" data-desc="<?php echo htmlspecialchars($model); ?>">
                    <div class="model-avatar"><?php echo htmlspecialchars($firstLetter); ?></div>
                    <div class="model-info">
                        <div class="model-name"><?php echo htmlspecialchars($model); ?></div>
                        <div class="model-description">Start conversation...</div>
                    </div>
                </div>
                <?php 
                    endforeach;
                }
                ?>
            </div>
        </div>

        <!-- Image Models List View -->
        <div class="image-models-list-container" id="imageModelsList">
            <div class="models-header">
                <h2 class="m-0">AI Hub</h2>
            </div>
            <div class="models-search">
                <input type="text" id="imageModelSearch" placeholder="Search image models..." class="form-control">
            </div>
            
            <!-- Tab Navigation (duplicate for image view) -->
            <div class="tab-navigation">
                <div class="tab-button" id="chatTabButtonImg" title="Chat" aria-label="Chat" role="button" tabindex="0">
                    <i class="fas fa-comments" aria-hidden="true"></i>
                </div>
                <div class="tab-button active" id="imageTabButtonImg" title="Images" aria-label="Images" role="button" tabindex="0">
                    <i class="fas fa-image" aria-hidden="true"></i>
                </div>
            </div>
            <div class="models-list" id="imageModelsListItems">
                <?php 
                if (is_array($imageModels) && !empty($imageModels)) {
                    foreach ($imageModels as $modelObj): 
                        $name = $modelObj['name'] ?? 'unknown';
                        $desc = $modelObj['description'] ?? $name;
                        $firstLetter = strtoupper(substr($desc, 0, 1));
                ?>
                <div class="image-model-item<?php echo [' free-model',' quest-model',' paid-model'][$modelObj['tier'] ?? 2]; ?>" data-model="<?php echo htmlspecialchars($name); ?>" data-desc="<?php echo htmlspecialchars($desc); ?>" data-subtitle="<?php echo htmlspecialchars($modelObj['subtitle'] ?? $modelObj['type'] ?? '', ENT_QUOTES); ?>">
                    <div class="image-model-avatar"><?php echo htmlspecialchars($firstLetter); ?></div>
                    <div class="model-info">
                        <div class="model-name"><?php echo htmlspecialchars($desc); ?> <span class="tier-label"><?php echo ['Free','Quest','Paid'][$modelObj['tier'] ?? 2]; ?></span></div>
                        <div class="model-description"><?php echo htmlspecialchars($modelObj['type'] ?? 'Image generation'); ?></div>
                    </div>
                </div>
                <?php 
                    endforeach;
                }
                ?>
            </div>
        </div>

        <!-- Chat View -->
        <div class="chat-container" id="chatContainer" style="display: none;">
            <div class="chat-header">
                <div class="back-button me-2" id="backButton">
                    <i class="fas fa-arrow-left"></i>
                </div>
                <div class="avatar" id="modelAvatar">A</div>
                <div class="chat-info">
                    <h2 id="modelName">AI Model</h2>
                    <small class="room-subtitle"></small>
                </div>
                <div class="clear-chat-button" id="clearChatButton" style="color: white; cursor: pointer; opacity: 0.8;" title="Clear chat history">
                    <i class="fas fa-trash-alt"></i>
                </div>
            </div>
            <div class="chat-messages" id="chat">
                <div class="typing-indicator" id="typingIndicator">
                    <div class="typing-indicator-container">
                        <span></span>
                        <span></span>
                        <span></span>
                    </div>
                </div>
            </div>
            <div class="chat-footer">
                <form id="chatForm">
                    <input type="hidden" id="model" name="model" value="">
                    <div class="input-group">
                        <textarea id="prompt" name="prompt" class="form-control message-input" placeholder="Type a message..." rows="2" required></textarea>
                        <button type="submit" class="btn send-button" id="sendBtn">
                            <i class="fas fa-paper-plane"></i>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Image Generator View -->
        <div class="image-generator-container" id="imageGeneratorContainer" style="display: none;">
            <div class="image-generator-header">
                <div class="back-button me-2" id="imageBackButton">
                    <i class="fas fa-arrow-left"></i>
                </div>
                <div class="avatar" id="imageModelAvatar">A</div>
                <div class="chat-info">
                    <h2 id="imageModelName">AI Image Model</h2>
                    <small class="room-subtitle"></small>
                </div>
                <div class="image-header-actions">
                    <div class="image-options-button" id="imageOptionsButton" title="Image Generation Options">
                        <i class="fas fa-cog"></i>
                    </div>
                    <div class="clear-chat-button" id="clearImageHistoryButton" title="Clear Image History">
                        <i class="fas fa-trash-alt"></i>
                    </div>
                </div>
            </div>
            <div class="image-preview-area" id="imagePreviewArea">
                <!-- Image results will be displayed here -->
            </div>
            <div class="image-generator-footer">
                <form id="imageGenForm">
                    <input type="hidden" id="imageModel" name="model" value="">
                    <input type="hidden" id="imageWidth" name="width" value="512">
                    <input type="hidden" id="imageHeight" name="height" value="512">
                    <input type="hidden" id="imageSteps" name="steps" value="30">
                    <div class="input-group">
                        <textarea id="imagePrompt" name="prompt" class="form-control message-input" placeholder="Describe the image you want to create..." rows="2" required></textarea>
                        <button type="submit" class="btn send-button" id="sendImageBtn">
                            <i class="fas fa-magic"></i>
                        </button>
                    </div>
                </form>
            </div>
        </div>
        <section class="room-placeholder"><i class="fas fa-comments"></i><h2>Select a room</h2><p>Choose a text or image model to get started.</p></section>
    <aside id="mediaSidebar" style="display:none">
<div class="models-header"><h2>AI Hub</h2></div>
<div class="models-search"><input id="mediaSearch" placeholder="Search models..." aria-label="Search models"></div>
<div class="tab-navigation" id="mediaTabs"></div><div class="models-list" id="mediaModels"></div>
</aside>
<section id="mediaRoom" style="display:none">
<div class="chat-header"><button type="button" class="back-button btn" id="mediaBack" aria-label="Back">←</button><div class="chat-info"><h2 id="mediaTitle">Select a model</h2><small class="room-subtitle"></small></div></div>
<div class="chat-messages" id="mediaMessages"></div>
<div class="chat-footer"><form id="mediaForm" class="input-group"><textarea class="message-input" rows="2" placeholder="Describe what to generate..." required maxlength="2000"></textarea><button class="send-button btn" type="submit" aria-label="Generate"><i class="fas fa-paper-plane"></i></button></form></div>
</section>
</main>
    
    <!-- Image Options Modal -->
    <div class="modal fade" id="imageOptionsModal" tabindex="-1" aria-labelledby="imageOptionsModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="imageOptionsModalLabel">Image Generation Options</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="modalImageWidth" class="form-label">Width</label>
                        <input type="range" class="form-range" id="modalImageWidth" min="256" max="1024" step="64" value="512">
                        <div class="d-flex justify-content-between">
                            <small>256px</small>
                            <span id="modalImageWidthValue">512px</span>
                            <small>1024px</small>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="modalImageHeight" class="form-label">Height</label>
                        <input type="range" class="form-range" id="modalImageHeight" min="256" max="1024" step="64" value="512">
                        <div class="d-flex justify-content-between">
                            <small>256px</small>
                            <span id="modalImageHeightValue">512px</span>
                            <small>1024px</small>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="modalImageSteps" class="form-label">Steps</label>
                        <input type="range" class="form-range" id="modalImageSteps" min="10" max="100" step="5" value="30">
                        <div class="d-flex justify-content-between">
                            <small>10</small>
                            <span id="modalImageStepsValue">30</span>
                            <small>100</small>
                        </div>
                    </div>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" id="saveImageSettings" checked>
                        <label class="form-check-label" for="saveImageSettings">Save settings for future sessions</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" id="saveImageOptions">Apply Settings</button>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <dialog id="fullImageViewer" aria-label="Full size image">
        <div class="viewer-toolbar"><strong>Original image</strong><button type="button" class="btn btn-light" id="closeFullImage" aria-label="Close image"><i class="fas fa-times"></i></button></div>
        <img id="fullImage" alt="">
    </dialog>
    <script>
    document.getElementById('closeFullImage').addEventListener('click', () => document.getElementById('fullImageViewer').close());
    window.addImageActions = function(img, content) {
        const actions = document.createElement('div');
        actions.className = 'image-actions';
        const status = document.createElement('div');
        status.className = 'image-action-status';
        status.setAttribute('role','status');
        let file = null, pending = null;
        function prepare() {
            if (file) return Promise.resolve(file);
            if (!pending) pending = fetch(img.src, {credentials:'omit'}).then(response => {
                if (!response.ok) throw new Error('Image unavailable');
                return response.blob();
            }).then(blob => {
                const extensions = {'image/jpeg':'jpg','image/png':'png','image/webp':'webp','image/gif':'gif','image/avif':'avif'};
                const ext = extensions[blob.type];
                if (!ext) throw new Error('Unsupported image format');
                file = new File([blob], 'ai-hub-' + Date.now() + '.' + ext, {type:blob.type});
                return file;
            }).finally(() => { pending = null; });
            return pending;
        }
        function button(label, icon, handler) {
            const b = document.createElement('button');
            b.type = 'button';
            b.innerHTML = '<i class="fas fa-' + icon + ' me-1" aria-hidden="true"></i>' + label;
            b.addEventListener('click', handler);
            actions.appendChild(b);
            return b;
        }
        function view() {
            const viewer = document.getElementById('fullImageViewer');
            const full = document.getElementById('fullImage');
            full.src = img.src; full.alt = img.alt;
            if (!viewer.open) viewer.showModal();
        }
        img.tabIndex = 0;
        img.setAttribute('role','button');
        img.setAttribute('aria-label','View full size image');
        img.addEventListener('click', view);
        img.addEventListener('keydown', e => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); view(); } });
        button('View','expand',view);
        button('Download','download',async () => {
            try {
                const f = await prepare();
                const url = URL.createObjectURL(f);
                const a = document.createElement('a'); a.href = url; a.download = f.name;
                document.body.appendChild(a); a.click(); a.remove();
                setTimeout(() => URL.revokeObjectURL(url), 30000);
                status.textContent = '';
            } catch(e) { status.textContent = 'Could not download the image. Open full size and save it from your browser.'; }
        });
        button('Share file','share-nodes',async () => {
            if (!navigator.share || !navigator.canShare) { status.textContent = 'File sharing is not supported here. Download the image and share the file manually.'; return; }
            try {
                if (!file) { await prepare(); status.textContent = 'Image ready. Tap Share file again.'; return; }
                if (!navigator.canShare({files:[file]})) { status.textContent = 'File sharing is unavailable. Download the image instead.'; return; }
                await navigator.share({files:[file]}); status.textContent = '';
            } catch(e) { if (e.name !== 'AbortError') status.textContent = 'Unable to share the file. Try downloading it instead.'; }
        });
        content.append(actions,status);
    };
    window.setRoomMessageTime = function(row, value = Date.now()) {
        const d = value === null ? null : new Date(value);
        const valid = d && !Number.isNaN(d.getTime());
        row.dataset.messageDay = valid ? [d.getFullYear(),String(d.getMonth()+1).padStart(2,'0'),String(d.getDate()).padStart(2,'0')].join('-') : 'unknown';
        row.dataset.messageDate = valid ? d.toLocaleDateString(undefined,{day:'numeric',month:'long',year:'numeric'}) : 'Date unavailable';
        let time = row.querySelector('.room-message-time');
        if (!time) {time=document.createElement('div');time.className='room-message-time';row.querySelector('.room-bubble-body').append(time);}
        time.textContent=valid?d.toLocaleTimeString(undefined,{hour:'2-digit',minute:'2-digit'}):'Time unavailable';
        if(row.parentElement)window.groupRoomDates(row.parentElement);
    };
    window.groupRoomDates = function(container) {
        if(!container)return;
        container.querySelectorAll(':scope > .room-date-divider').forEach(n=>n.remove());
        let last='';
        for(const row of Array.from(container.children)){
            if(!row.dataset.messageDay)continue;
            if(row.dataset.messageDay!==last){
                const divider=document.createElement('div');divider.className='room-date-divider';
                const dayKey=d=>[d.getFullYear(),String(d.getMonth()+1).padStart(2,'0'),String(d.getDate()).padStart(2,'0')].join('-');const today=new Date(),yesterday=new Date();yesterday.setDate(today.getDate()-1);divider.textContent= row.dataset.messageDay===dayKey(today)?'Today':row.dataset.messageDay===dayKey(yesterday)?'Yesterday':row.dataset.messageDate;container.insertBefore(divider,row);last=row.dataset.messageDay;
            }
        }
    };
    window.wrapRoomMessage = function(node, isUser, sender, timestamp = Date.now()) {
        const row = document.createElement('div');
        row.className = 'sender-row' + (isUser ? ' from-user' : '');
        const avatar = document.createElement('span');
        avatar.className = 'sender-avatar';
        avatar.setAttribute('aria-hidden', 'true');
        const icon = document.createElement('i');
        icon.className = isUser ? 'fas fa-user' : 'fas fa-robot';
        avatar.appendChild(icon);
        const content = document.createElement('div');
        content.className = 'sender-content';
        const label = document.createElement('div');
        label.className = 'sender-name';
        label.textContent = isUser ? 'You' : (sender || 'AI assistant');
        const body=document.createElement('div');body.className='room-bubble-body';body.append(node);content.append(label,body);
        if (node.matches('img.image-result')) window.addImageActions(node, body);
        row.append(avatar, content);
        node.querySelectorAll('.message-time').forEach(n=>n.remove());
        window.setRoomMessageTime(row,timestamp);
        return row;
    };
    </script>
    <?php include 'js/textChatScript.php'; ?>
    <?php include 'js/imageGenScript.php'; ?>
    <script>
    document.addEventListener('click', function(event) {
        const item = event.target.closest('.model-item, .image-model-item');
        if (!item) return;
        const list = item.closest('.models-list');
        if (!list) return;
        list.querySelectorAll('.is-selected').forEach(el => el.classList.remove('is-selected'));
        item.classList.add('is-selected');
    });
    </script>
<script src="js/mediaRooms.js?v=10"></script>
<style>
.ai-workspace .room-bubble-body{background:#fff;border:1px solid rgba(127,127,127,.15);border-radius:0 15px 15px 15px;padding:9px 12px;max-width:100%;min-width:0;overflow-wrap:anywhere}.ai-workspace .from-user .room-bubble-body{background:#dcefe9;border-radius:15px 0 15px 15px}.ai-workspace .room-bubble-body > :is(.user-message,.ai-message,.image-prompt-bubble,.error-message){background:transparent!important;border:0!important;box-shadow:none!important;padding:0!important;margin:0!important;max-width:100%!important}.ai-workspace .room-bubble-body > img{max-width:100%;height:auto;max-height:460px;object-fit:contain}.room-message-time{font-size:10px;color:#667781;margin-top:4px;text-align:right;font-variant-numeric:tabular-nums}
.room-date-divider{align-self:center;text-align:center;margin:16px auto 12px;padding:6px 12px;border-radius:8px;background:#fff;color:#667781;box-shadow:0 1px 2px #00000014;font-size:12px;font-weight:500;width:fit-content;max-width:95%;flex-shrink:0}
</style>
<script>
for(const el of document.querySelectorAll('.chat-messages, #imagePreviewArea')){
 const observer=new MutationObserver(records=>{if(records.some(r=>[...r.addedNodes,...r.removedNodes].some(n=>n.nodeType===1&&n.classList.contains('sender-row'))))window.groupRoomDates(el);});
 observer.observe(el,{childList:true});
}
</script>
<script>
document.addEventListener('keydown', function(e){
 const input=e.target;
 if(!(input instanceof HTMLTextAreaElement)||!input.matches('#prompt,#imagePrompt,#mediaForm textarea')||e.key!=='Enter'||e.isComposing||e.keyCode===229)return;
 if(e.shiftKey||e.ctrlKey||e.metaKey){
  if(e.ctrlKey||e.metaKey){e.preventDefault();input.setRangeText('\n',input.selectionStart,input.selectionEnd,'end');input.dispatchEvent(new Event('input',{bubbles:true}));}
  return;
 }
 e.preventDefault();
 if(e.repeat||!input.value.trim()||!input.form)return;
 const submit=input.form.querySelector('button[type="submit"],input[type="submit"]');
 if(submit?.disabled)return;
 input.form.requestSubmit(submit||undefined);
});
</script>
<style>
#chatForm .btn[hidden],.vision-previews[hidden]{display:none!important}
.vision-previews{display:flex;gap:8px;flex-wrap:wrap;padding:6px 12px}.vision-previews>div{position:relative}.vision-previews img{width:72px;height:72px;object-fit:cover;border-radius:9px}.vision-previews button{position:absolute;top:0;right:0;border:0;border-radius:50%;background:#fff;color:#222;width:24px;height:24px}.vision-notice{font-size:12px;color:#a33;padding:0 12px}.vision-notice:empty{display:none}.vision-chat-image{display:block;max-width:min(100%,320px);max-height:300px;object-fit:contain;border-radius:9px;margin-bottom:8px}
</style>
<style>
:root{--wa-panel:#fff;--wa-head:#f0f2f5;--wa-chat:#efeae2;--wa-ink:#111b21;--wa-muted:#667781;--wa-line:#dfe5e7;--wa-hover:#f0f2f5;--wa-in:#fff;--wa-out:#d9fdd3;--wa-accent:#008069;--wa-pattern:#756b5a;--wa-free:#237943;--wa-quest:#946200;--wa-paid:#a33c3c}
:root[data-ai-theme="dark"]{color-scheme:dark;--wa-panel:#111b21;--wa-head:#202c33;--wa-chat:#0b141a;--wa-ink:#e9edef;--wa-muted:#8696a0;--wa-line:#2a3942;--wa-hover:#202c33;--wa-in:#202c33;--wa-out:#005c4b;--wa-accent:#00a884;--wa-pattern:#78909c;--wa-free:#72d6a0;--wa-quest:#eac16b;--wa-paid:#f19a9a}
body,.ai-workspace{background:var(--wa-panel);color:var(--wa-ink)}
.ai-workspace{grid-template-columns:minmax(290px,32%) minmax(0,1fr)}
.ai-workspace :is(#modelsList,#imageModelsList,#mediaSidebar){background:var(--wa-panel);border-color:var(--wa-line)}
.ai-workspace :is(.models-header,.chat-header,.image-generator-header){background:var(--wa-head);color:var(--wa-ink);border-color:var(--wa-line);padding:12px 16px;min-height:60px}
.ai-workspace .models-header{display:flex;align-items:center;justify-content:space-between}
.ai-theme-toggle{margin-left:auto;border:0;background:transparent;color:var(--wa-muted);border-radius:50%;width:38px;height:38px;cursor:pointer;font-size:17px}
.ai-theme-toggle:hover{background:var(--wa-hover)}
.ai-workspace .models-search input,.ai-workspace .tab-navigation{background:var(--wa-head);color:var(--wa-ink);border:0}
.ai-workspace .tab-button{color:var(--wa-muted)}
.ai-workspace .tab-button.active{background:var(--wa-panel);color:var(--wa-accent)}
.ai-workspace .models-list{padding:0 8px}
.ai-workspace :is(.model-item,.image-model-item){background:transparent!important;border:0!important;border-radius:8px;margin:0;padding:12px 10px;min-height:65px;color:var(--wa-ink)}
.ai-workspace :is(.model-item,.image-model-item):hover,.ai-workspace :is(.model-item,.image-model-item).is-selected{background:var(--wa-hover)!important}
.ai-workspace :is(.model-avatar,.image-model-avatar,.avatar,.sender-avatar){border-radius:50%}
.ai-workspace :is(.model-name,.chat-info h2){color:var(--wa-ink);font-size:15px}
.ai-workspace :is(.model-description,.room-subtitle,.sender-name,.room-message-time,.chat-info small){color:var(--wa-muted)}
.ai-workspace .free-model .tier-label{color:var(--wa-free)}.ai-workspace .quest-model .tier-label{color:var(--wa-quest)}.ai-workspace .paid-model .tier-label{color:var(--wa-paid)}
.ai-workspace :is(.chat-messages,.image-preview-area,.room-placeholder){background-color:var(--wa-chat);background-image:radial-gradient(circle at 12px 12px,color-mix(in srgb,var(--wa-pattern) 8%,transparent) 1px,transparent 1.5px),radial-gradient(circle at 36px 36px,color-mix(in srgb,var(--wa-pattern) 6%,transparent) 2px,transparent 2.5px);background-size:48px 48px;padding:18px 6%}
.ai-workspace .sender-row{gap:7px;margin-bottom:8px}
.ai-workspace .sender-content{max-width:85%}
.ai-workspace .sender-avatar{width:28px;height:28px;flex-basis:28px}
.ai-workspace .sender-name{font-size:11px;margin-bottom:3px}
.ai-workspace .room-bubble-body{background:var(--wa-in);color:var(--wa-ink);border:0;border-radius:0 8px 8px 8px;padding:7px 10px;box-shadow:0 1px 1px #00000014}
.ai-workspace .from-user .room-bubble-body{background:var(--wa-out);border-radius:8px 0 8px 8px}
.ai-workspace .room-bubble-body :is(.user-message,.ai-message,.image-prompt-bubble,.error-message){color:inherit;font-size:14px;line-height:1.5}
.ai-workspace .room-message-time{font-size:11px}
.ai-workspace .room-date-divider{background:var(--wa-head);color:var(--wa-muted)}
.ai-workspace :is(.chat-footer,.image-generator-footer){background:var(--wa-head);padding:8px 16px max(8px,env(safe-area-inset-bottom))}
.ai-workspace .input-group{background:var(--wa-panel);border:0;border-radius:24px;padding:4px 8px;box-shadow:none}
.ai-workspace :is(.message-input,#imagePrompt){color:var(--wa-ink);background:transparent}
.ai-workspace :is(.message-input,#imagePrompt)::placeholder{color:var(--wa-muted)}
.ai-workspace :is(.send-button,#sendImageBtn){background:var(--wa-accent);border-radius:50%!important}
[data-ai-theme="dark"] :is(dialog,.modal-content,.modal-header,.modal-footer){background:var(--wa-head)!important;color:var(--wa-ink)!important;border-color:var(--wa-line)!important}
[data-ai-theme="dark"] :is(dialog,.modal-content) :is(input,select,button){background:var(--wa-panel);color:var(--wa-ink);border-color:var(--wa-line)}
[data-ai-theme="dark"] .ai-workspace :is(.btn,.back-button,.clear-chat-button,.image-options-button){color:var(--wa-muted)}
[data-ai-theme="dark"] .ai-workspace :is(.send-button,#sendImageBtn){color:#fff}
[data-ai-theme="dark"] .ai-workspace a{color:#53bdeb}
@media(max-width:767px){.ai-workspace{grid-template-columns:minmax(0,1fr)}.ai-workspace :is(.chat-messages,.image-preview-area){padding:12px}.ai-workspace .sender-content{max-width:88%}}
</style>
<script>
(function(){
 const root=document.documentElement,system=matchMedia('(prefers-color-scheme: dark)');
 let preference='system';try{preference=localStorage.getItem('ai-hub-theme')||'system';}catch{}
 const buttons=[];
 function apply(){const dark=preference==='dark'||(preference==='system'&&system.matches);root.dataset.aiTheme=dark?'dark':'light';for(const b of buttons){b.innerHTML=dark?'<i class="fas fa-sun"></i>':'<i class="fas fa-moon"></i>';b.title=dark?'Switch to light mode':'Switch to dark mode';b.setAttribute('aria-label',b.title);}}
 for(const header of document.querySelectorAll('.models-header')){const b=document.createElement('button');b.type='button';b.className='ai-theme-toggle';b.onclick=()=>{preference=root.dataset.aiTheme==='dark'?'light':'dark';try{localStorage.setItem('ai-hub-theme',preference);}catch{}apply();};header.append(b);buttons.push(b);}
 system.addEventListener?.('change',apply);apply();
})();
</script>
<style>
.ai-workspace :is(.models-list,.chat-messages,.image-preview-area,textarea,pre){scrollbar-width:thin;scrollbar-color:transparent transparent}
.ai-workspace :is(.models-list,.chat-messages,.image-preview-area,textarea,pre):is(:hover,:focus-visible,.ai-scrolling){scrollbar-color:color-mix(in srgb,var(--wa-muted,#667781) 48%,transparent) transparent}
.ai-workspace ::-webkit-scrollbar{width:6px;height:6px}
.ai-workspace ::-webkit-scrollbar-track{background:transparent}
.ai-workspace ::-webkit-scrollbar-thumb{background:transparent;border-radius:8px}
.ai-workspace :is(:hover,:focus-visible,.ai-scrolling)::-webkit-scrollbar-thumb{background:color-mix(in srgb,var(--wa-muted,#667781) 48%,transparent)}
</style>
<script>
(()=>{const timers=new WeakMap();document.addEventListener('scroll',e=>{const el=e.target;if(!(el instanceof Element)||!el.closest('.ai-workspace'))return;el.classList.add('ai-scrolling');clearTimeout(timers.get(el));timers.set(el,setTimeout(()=>el.classList.remove('ai-scrolling'),800));},true);})();
</script>
<style>
.ai-workspace .dictation-button{flex:0 0 36px;width:36px;height:40px;border:0;background:transparent;color:var(--wa-muted);border-radius:50%;cursor:pointer;font-size:17px}
.ai-workspace .dictation-button[aria-pressed="true"]{color:#dc3545;background:#dc35451a}
.ai-workspace .dictation-language{width:48px;flex:0 0 48px;background:var(--wa-panel);color:var(--wa-muted);border:0;font-size:11px}
.dictation-status{font-size:12px;color:var(--wa-muted);padding:3px 12px}.dictation-status:empty{display:none}
</style>
<script>
(()=>{
 const Recognition=window.SpeechRecognition||window.webkitSpeechRecognition;
 let active=null;
 for(const input of document.querySelectorAll('#prompt,#imagePrompt,#mediaForm textarea')){
  const group=input.closest('.input-group');if(!group)continue;
  const mic=document.createElement('button');mic.type='button';mic.className='dictation-button';mic.innerHTML='<i class="fas fa-microphone"></i>';mic.title='Dictate text';mic.setAttribute('aria-label','Dictate text');mic.setAttribute('aria-pressed','false');
  const status=document.createElement('div');status.className='dictation-status';status.setAttribute('role','status');group.after(status);
  input.after(mic);
  if(!Recognition){mic.disabled=true;mic.title='Speech recognition unavailable in this browser';continue;}
  mic.onclick=()=>{
   if(active?.mic===mic){active.rec.stop();return;}
   if(active){active.rec.abort();active=null;}
   const rec=new Recognition();rec.lang=navigator.language||document.documentElement.lang||'ar-KW';rec.continuous=true;rec.interimResults=false;
   const state={rec,mic};active=state;let failed=false;
   rec.onstart=()=>{mic.setAttribute('aria-pressed','true');status.textContent='Listening… tap microphone to stop.';};
   rec.onresult=e=>{if(active!==state)return;for(let i=e.resultIndex;i<e.results.length;i++){if(!e.results[i].isFinal)continue;const t=e.results[i][0].transcript.trim();if(!t)continue;const start=input.selectionStart??input.value.length,end=input.selectionEnd??start;const prefix=start&&!/\s$/.test(input.value.slice(0,start))?' ':'';input.setRangeText(prefix+t,start,end,'end');input.dispatchEvent(new Event('input',{bubbles:true}));}};
   rec.onerror=e=>{failed=true;status.textContent='Dictation: '+e.error;};
   rec.onend=()=>{mic.setAttribute('aria-pressed','false');if(active===state){active=null;if(!failed)status.textContent='';if(input.getClientRects().length)input.focus({preventScroll:true});}};
   try{rec.start();}catch(e){active=null;status.textContent='Could not start microphone.';}
  };
  input.form?.addEventListener('submit',()=>{if(active?.mic===mic){active.rec.abort();active=null;mic.setAttribute('aria-pressed','false');status.textContent='';}},true);
 }
 document.addEventListener('visibilitychange',()=>{if(document.hidden&&active){active.rec.abort();active=null;}});
})();
</script>
<style>@media (pointer:coarse){.ai-workspace .dictation-button,.ai-workspace .dictation-status{display:none!important}}</style><style>
.ai-workspace .room-menu-wrap{position:relative;flex:0 0 auto;margin-left:auto}
.ai-workspace .room-menu-toggle{border:0;background:transparent;color:var(--wa-ink);width:44px;height:44px;border-radius:50%;font-size:20px;cursor:pointer}
.ai-workspace .room-menu-toggle:hover{background:var(--wa-hover)}
.ai-workspace .room-menu-panel{position:absolute;right:0;top:calc(100% + 4px);z-index:1000;min-width:190px;background:var(--wa-panel);color:var(--wa-ink);border:1px solid var(--wa-line);border-radius:12px;box-shadow:0 6px 24px #0003;padding:5px}
.ai-workspace .room-menu-panel[hidden]{display:none!important}
.ai-workspace .room-menu-panel button{display:flex;align-items:center;gap:12px;width:100%;padding:12px;border:0;border-radius:7px;background:transparent;color:inherit;text-align:left;cursor:pointer;font-size:14px;white-space:nowrap}
.ai-workspace .room-menu-panel button:hover{background:var(--wa-hover)}
.ai-workspace .room-menu-source{display:none!important}
.ai-workspace :is(.chat-header,.image-generator-header){position:relative;z-index:5;overflow:visible}
@media(max-width:767px){.ai-workspace .room-subtitle{display:-webkit-box;-webkit-line-clamp:1;-webkit-box-orient:vertical;overflow:hidden}.ai-workspace :is(.chat-header,.image-generator-header){min-height:60px;padding:8px 10px}}
</style>
<script>
(()=>{
 const specs=[['#chatContainer .chat-header',[['#clearChatButton','Clear chat history','trash-alt']]],['#imageGeneratorContainer .image-generator-header',[['#imageOptionsButton','Image settings','cog'],['#clearImageHistoryButton','Clear image history','trash-alt']]],['#mediaRoom .chat-header',[['button[aria-label="Audio settings"]','Audio settings','cog']]]];
 const menus=[];
 for(const [selector,actions] of specs){
  const header=document.querySelector(selector);if(!header)continue;
  const wrap=document.createElement('div');wrap.className='room-menu-wrap';
  const toggle=document.createElement('button');toggle.type='button';toggle.className='room-menu-toggle';toggle.innerHTML='<i class="fas fa-ellipsis-v"></i>';toggle.setAttribute('aria-label','More options');toggle.setAttribute('aria-expanded','false');
  const panel=document.createElement('div');panel.className='room-menu-panel';panel.hidden=true;
  const close=()=>{panel.hidden=true;toggle.setAttribute('aria-expanded','false');};
  function refresh(){panel.replaceChildren();for(const [sel,label,icon] of actions){const source=header.querySelector(sel);if(!source)continue;source.classList.add('room-menu-source');if(source.hidden||source.style.display==='none')continue;const b=document.createElement('button');b.type='button';b.innerHTML='<i class="fas fa-'+icon+'"></i>';b.append(document.createTextNode(label));b.onclick=()=>{close();source.click();};panel.append(b);}wrap.hidden=!panel.children.length;if(wrap.hidden)close();}
  toggle.onclick=()=>{const wasOpen=!panel.hidden;menus.forEach(fn=>fn());refresh();if(!wasOpen&&!wrap.hidden){panel.hidden=false;toggle.setAttribute('aria-expanded','true');}};
  wrap.append(toggle,panel);header.append(wrap);menus.push(close);refresh();
  const observer=new MutationObserver(records=>{if(records.some(r=>!wrap.contains(r.target)))refresh();});observer.observe(header,{childList:true,subtree:true,attributes:true,attributeFilter:['hidden','style']});
  document.addEventListener('pointerdown',e=>{if(!wrap.contains(e.target))close();});
  document.addEventListener('keydown',e=>{if(e.key==='Escape'&&!panel.hidden){close();toggle.focus();}});
 }
})();
</script>
<style>
@media(max-width:767px){
.ai-workspace :is(.chat-footer,.image-generator-footer){padding:6px 10px max(6px,env(safe-area-inset-bottom));}
.ai-workspace :is(.chat-footer,.image-generator-footer) .input-group{padding:3px 4px;gap:6px;border-radius:24px;min-height:44px;align-items:flex-end}
.ai-workspace :is(.chat-footer,.image-generator-footer) .input-group > textarea{height:38px!important;min-height:38px!important;max-height:112px!important;padding:8px 10px!important;line-height:22px!important;font-size:16px!important;resize:none;flex:1;min-width:0;box-sizing:border-box}
.ai-workspace :is(.chat-footer,.image-generator-footer) :is(.send-button,#sendBtn,#sendImageBtn){width:38px!important;height:38px!important;min-width:38px!important;min-height:38px!important;flex:0 0 38px!important;padding:0!important;border-radius:50%!important;display:grid;place-items:center;font-size:16px}
}
</style>
<script>
(()=>{const mobile=matchMedia('(max-width:767px)');for(const el of document.querySelectorAll('#prompt,#imagePrompt,#mediaForm textarea')){const resize=()=>{if(!mobile.matches){el.style.removeProperty('height');return;}el.style.setProperty('height','38px','important');el.style.setProperty('height',Math.min(112,Math.max(38,el.scrollHeight))+'px','important');};el.addEventListener('input',resize);el.form?.addEventListener('submit',()=>requestAnimationFrame(resize));mobile.addEventListener?.('change',resize);resize();}})();
</script>
<style>
/* Floating glass chrome: the room scrolls beneath the controls, not between them. */
:root{
 --glass-fill:rgba(255,255,255,.53);
 --glass-glint:rgba(255,255,255,.40);
 --glass-rim:rgba(255,255,255,.86);
 --glass-edge:rgba(46,63,68,.20);
 --glass-shadow:rgba(33,45,48,.15);
 --glass-solid:#f7f8f6;
}
:root[data-ai-theme="dark"]{
 --glass-fill:rgba(20,30,36,.57);
 --glass-glint:rgba(255,255,255,.10);
 --glass-rim:rgba(220,240,248,.24);
 --glass-edge:rgba(0,0,0,.36);
 --glass-shadow:rgba(0,0,0,.36);
 --glass-solid:#202c33;
}
.ai-workspace > :is(#chatContainer,#imageGeneratorContainer,#mediaRoom){
 position:relative;overflow:hidden;background:var(--wa-chat);
 --glass-head-space:88px;--glass-foot-space:78px;
}
.ai-workspace > :is(#chatContainer,#imageGeneratorContainer,#mediaRoom) > :is(.chat-messages,.image-preview-area){
 position:absolute;inset:0;width:100%;height:100%;z-index:0;box-sizing:border-box;
 padding-top:var(--glass-head-space);padding-bottom:var(--glass-foot-space);
 scroll-padding-top:var(--glass-head-space);scroll-padding-bottom:var(--glass-foot-space);
}
.ai-workspace > :is(#chatContainer,#imageGeneratorContainer,#mediaRoom) > :is(.chat-header,.image-generator-header){
 position:absolute;top:12px;left:14px;right:14px;width:auto;z-index:6;
 min-height:60px;padding:9px 12px;gap:10px;border:0;border-radius:25px;
 background:transparent;overflow:visible;
}
.ai-workspace :is(.chat-header,.image-generator-header)::before{
 content:"";position:absolute;inset:0;z-index:-1;border-radius:inherit;pointer-events:none;
}
.ai-workspace > :is(#chatContainer,#imageGeneratorContainer,#mediaRoom) > :is(.chat-footer,.image-generator-footer){
 position:absolute;bottom:0;left:0;right:0;z-index:5;
 padding:0 max(14px,calc((100% - 900px)/2)) max(12px,env(safe-area-inset-bottom));
 border:0;background:transparent;pointer-events:none;
}
.ai-workspace :is(.chat-footer,.image-generator-footer) form{pointer-events:auto}
.ai-workspace :is(.chat-footer,.image-generator-footer) .input-group{
 border-radius:27px;position:relative;overflow:hidden;
}
.ai-workspace :is(.chat-footer,.image-generator-footer) :is(.message-input,#imagePrompt){
 background:transparent!important;border:0;box-shadow:none;outline-offset:-2px;
}
.ai-workspace :is(.chat-header,.image-generator-header)::before,
.ai-workspace :is(.chat-footer,.image-generator-footer) .input-group,
.ai-workspace .room-menu-panel{
 background:var(--glass-solid);
 border:1px solid var(--glass-edge);
 box-shadow:inset 0 1px 0 var(--glass-rim),0 4px 18px var(--glass-shadow);
}
.ai-workspace .room-menu-panel{border-radius:19px}
.ai-workspace .room-menu-toggle{
 width:42px;height:42px;background:transparent;border:1px solid var(--glass-rim);
 box-shadow:inset 0 1px 0 var(--glass-glint);
}
.ai-workspace .room-menu-toggle:hover{background:var(--glass-glint)}
.ai-workspace .vision-previews:not([hidden]),
.ai-workspace :is(.vision-notice,.dictation-status):not(:empty){
 background:var(--glass-solid);border-radius:14px;margin:0 0 5px;padding:6px 10px;
}
@supports ((-webkit-backdrop-filter:blur(1px)) or (backdrop-filter:blur(1px))){
 .ai-workspace :is(.chat-header,.image-generator-header)::before,
 .ai-workspace :is(.chat-footer,.image-generator-footer) .input-group,
 .ai-workspace .room-menu-panel,
 .ai-workspace .vision-previews:not([hidden]),
 .ai-workspace :is(.vision-notice,.dictation-status):not(:empty){
  background:linear-gradient(155deg,var(--glass-glint),transparent 48%),var(--glass-fill);
  -webkit-backdrop-filter:blur(18px) saturate(175%);
  backdrop-filter:blur(18px) saturate(175%);
  box-shadow:inset 0 1px 1px var(--glass-rim),inset 0 -1px 1px var(--glass-edge),0 3px 14px var(--glass-shadow);
 }
}
@media(max-width:767px){
 .ai-workspace > :is(#chatContainer,#imageGeneratorContainer,#mediaRoom) > :is(.chat-header,.image-generator-header){
  top:max(8px,env(safe-area-inset-top));left:max(10px,env(safe-area-inset-left));right:max(10px,env(safe-area-inset-right));
  min-height:58px;padding:7px 9px;gap:8px;border-radius:25px;
 }
 .ai-workspace > :is(#chatContainer,#imageGeneratorContainer,#mediaRoom) > :is(.chat-footer,.image-generator-footer){
  padding:0 max(10px,env(safe-area-inset-right)) max(10px,env(safe-area-inset-bottom)) max(10px,env(safe-area-inset-left));
 }
}
@media(prefers-reduced-transparency:reduce){
 .ai-workspace :is(.chat-header,.image-generator-header)::before,
 .ai-workspace :is(.chat-footer,.image-generator-footer) .input-group,
 .ai-workspace .room-menu-panel,
 .ai-workspace .vision-previews:not([hidden]),
 .ai-workspace :is(.vision-notice,.dictation-status):not(:empty){
  background:var(--glass-solid);-webkit-backdrop-filter:none;backdrop-filter:none;
 }
}
</style>
<script>
/* Reserve only the actual overlay heights inside the scroller. Keep the latest
   message visible when the composer grows, while leaving earlier history alone. */
(()=>{
 for(const room of document.querySelectorAll('.ai-workspace > :is(#chatContainer,#imageGeneratorContainer,#mediaRoom)')){
  const header=room.querySelector(':scope > :is(.chat-header,.image-generator-header)');
  const footer=room.querySelector(':scope > :is(.chat-footer,.image-generator-footer)');
  const messages=room.querySelector(':scope > :is(.chat-messages,.image-preview-area)');
  if(!header||!footer||!messages)continue;
  let lastTop=0,lastBottom=0;
  const measure=()=>{
   if(!room.clientHeight||!header.offsetHeight||!footer.offsetHeight)return;
   const top=Math.ceil(header.offsetTop+header.offsetHeight+12);
   const bottom=Math.ceil(room.clientHeight-footer.offsetTop+12);
   if(top===lastTop&&bottom===lastBottom)return;
   const pinned=messages.scrollHeight-messages.clientHeight-messages.scrollTop<=40;
   room.style.setProperty('--glass-head-space',top+'px');
   room.style.setProperty('--glass-foot-space',bottom+'px');
   lastTop=top;lastBottom=bottom;
   if(pinned)messages.scrollTop=messages.scrollHeight;
  };
  if('ResizeObserver' in window){
   const observer=new ResizeObserver(measure);
   for(const el of [room,header,footer])observer.observe(el);
  }
  window.addEventListener('resize',measure,{passive:true});
  measure();
 }
})();
</script>
<style>
/* Model picker uses the same floating glass as room headers and composers. */
:root{--glass-tab-fill:rgba(255,255,255,.72);--glass-list-tint:rgba(67,159,143,.08)}
:root[data-ai-theme="dark"]{--glass-tab-fill:rgba(140,185,184,.19);--glass-list-tint:rgba(64,143,139,.10)}
.ai-workspace > :is(#modelsList,#imageModelsList,#mediaSidebar).glass-model-sidebar{
 position:relative;width:100%;height:100%;overflow:hidden;min-height:0;
 --glass-model-top:182px;
 background:radial-gradient(ellipse at 4% 0%,var(--glass-list-tint),transparent 58%),var(--wa-panel);
}
.ai-workspace .glass-model-sidebar > .models-list{
 position:absolute;inset:0;width:100%;height:100%;box-sizing:border-box;
 padding-top:var(--glass-model-top);padding-bottom:max(12px,env(safe-area-inset-bottom));
 scroll-padding-top:var(--glass-model-top);z-index:0;
}
.ai-workspace .glass-model-chrome{
 position:absolute;top:max(10px,env(safe-area-inset-top));left:10px;right:10px;z-index:4;
 display:flex;flex-direction:column;gap:9px;pointer-events:none;
}
.ai-workspace .glass-model-chrome > :is(.models-header,.models-search,.tab-navigation){
 box-sizing:border-box;width:100%;margin:0;border-radius:22px;pointer-events:auto;
 background:var(--glass-solid);border:1px solid var(--glass-edge);
 box-shadow:inset 0 1px 0 var(--glass-rim),0 3px 14px var(--glass-shadow);
}
.ai-workspace .glass-model-chrome > .models-header{
 min-height:54px;padding:6px 10px 6px 15px;color:var(--wa-ink);
}
.ai-workspace .glass-model-chrome .models-header h2{margin:0;font-size:19px}
.ai-workspace .glass-model-chrome .ai-theme-toggle{
 color:var(--wa-accent);border:1px solid var(--glass-rim);flex:0 0 38px;
}
.ai-workspace .glass-model-chrome > .models-search{padding:0;min-height:42px}
.ai-workspace .glass-model-chrome .models-search input{
 width:100%;height:42px;padding:9px 14px;border:0;background:transparent;
 color:var(--wa-ink);border-radius:inherit;font-size:14px;box-shadow:none;
}
.ai-workspace .glass-model-chrome .models-search input::placeholder{color:var(--wa-muted);opacity:1}
.ai-workspace .glass-model-chrome .models-search:focus-within{
 outline:2px solid var(--wa-accent);outline-offset:1px;
}
.ai-workspace .glass-model-chrome > .tab-navigation{
 position:relative;display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:0;
 min-height:49px;padding:4px;overflow:hidden;border-radius:26px;
}
.ai-workspace .glass-model-chrome .glass-tab-indicator{
 position:absolute;top:4px;bottom:4px;left:4px;width:calc((100% - 8px)/4);
 border-radius:21px;pointer-events:none;z-index:0;transform:translateX(var(--glass-tab-x,0%));
 background:linear-gradient(145deg,var(--glass-glint),transparent 70%),var(--glass-tab-fill);
 border:1px solid var(--glass-rim);
 box-shadow:inset 0 1px 1px var(--glass-rim),0 2px 8px var(--glass-shadow);
}
.ai-workspace .glass-model-chrome .tab-navigation .tab-button{
 position:relative;z-index:1;min-height:40px;padding:6px 0;margin:0;
 background:transparent;border:0;box-shadow:none;border-radius:21px;transition:color 160ms ease;
}
.ai-workspace .glass-model-chrome .tab-navigation .tab-button.active{
 background:transparent;box-shadow:none;color:var(--wa-accent);
}
.ai-workspace .glass-model-chrome .tab-navigation .tab-button:focus-visible{
 outline:2px solid var(--wa-accent);outline-offset:-3px;
}
@supports ((-webkit-backdrop-filter:blur(1px)) or (backdrop-filter:blur(1px))){
 .ai-workspace .glass-model-chrome > :is(.models-header,.models-search,.tab-navigation){
  background:linear-gradient(155deg,var(--glass-glint),transparent 48%),var(--glass-fill);
  -webkit-backdrop-filter:blur(18px) saturate(175%);backdrop-filter:blur(18px) saturate(175%);
  box-shadow:inset 0 1px 1px var(--glass-rim),inset 0 -1px 1px var(--glass-edge),0 3px 14px var(--glass-shadow);
 }
}
@media(max-width:767px){
 .ai-workspace .glass-model-chrome{
  left:max(10px,env(safe-area-inset-left));right:max(10px,env(safe-area-inset-right));
 }
 .ai-workspace .glass-model-chrome .models-search input{font-size:16px}
}
@media(prefers-reduced-transparency:reduce){
 .ai-workspace .glass-model-chrome > :is(.models-header,.models-search,.tab-navigation){
  background:var(--glass-solid);-webkit-backdrop-filter:none;backdrop-filter:none;
 }
}
@media(prefers-reduced-motion:reduce){
 .ai-workspace .glass-model-chrome .tab-navigation .tab-button{transition:none}
}
</style>
<script>
(()=>{
 const workspace=document.getElementById('aiWorkspace');
 const reduced=matchMedia('(prefers-reduced-motion: reduce)');
 const records=[];
 for(const sidebar of workspace.querySelectorAll(':scope > :is(#modelsList,#imageModelsList,#mediaSidebar)')){
  const header=sidebar.querySelector(':scope > .models-header');
  const search=sidebar.querySelector(':scope > .models-search');
  const nav=sidebar.querySelector(':scope > .tab-navigation');
  const list=sidebar.querySelector(':scope > .models-list');
  if(!header||!search||!nav||!list)continue;
  const chrome=document.createElement('div');chrome.className='glass-model-chrome';
  sidebar.insertBefore(chrome,header);chrome.append(header,search,nav);
  sidebar.classList.add('glass-model-sidebar');
  const indicator=document.createElement('span');indicator.className='glass-tab-indicator';indicator.setAttribute('aria-hidden','true');
  nav.prepend(indicator);nav.setAttribute('role','group');nav.setAttribute('aria-label','Model categories');
  const buttons=Array.from(nav.querySelectorAll('.tab-button'));
  const record={sidebar,nav,indicator,buttons,animation:null};records.push(record);
  for(const button of buttons){if(button.tagName!=='BUTTON'){button.addEventListener('keydown',e=>{
   if(e.key==='Enter'||e.key===' '){e.preventDefault();button.click();}
  });}}
  const measure=()=>{
   if(!sidebar.clientHeight||!chrome.offsetHeight)return;
   sidebar.style.setProperty('--glass-model-top',Math.ceil(chrome.offsetTop+chrome.offsetHeight+12)+'px');
  };
  if('ResizeObserver' in window){const observer=new ResizeObserver(measure);observer.observe(chrome);observer.observe(sidebar);}
  window.addEventListener('resize',measure,{passive:true});measure();
 }
 const activeIndex=r=>Math.max(0,r.buttons.findIndex(b=>b.classList.contains('active')));
 const visible=()=>records.find(r=>r.nav.getClientRects().length>0);
 function sync(){
  for(const r of records){
   const idx=activeIndex(r);
   r.indicator.style.setProperty('--glass-tab-x',idx*100+'%');
   r.buttons.forEach((b,i)=>b.setAttribute('aria-pressed',String(i===idx)));
  }
 }
 function actualIndex(r){
  if(!r)return 0;
  const width=r.indicator.offsetWidth;
  if(width&&typeof DOMMatrixReadOnly!=='undefined'){
   try{return new DOMMatrixReadOnly(getComputedStyle(r.indicator).transform).m41/width;}catch{}
  }
  return activeIndex(r);
 }
 sync();
 let pending=false,from=0;
 /* Capture the old indicator before existing tab handlers swap sidebars. The
    media sidebar can call an existing Chat/Images tab programmatically; batch
    that nested event into the same animation. */
 workspace.addEventListener('click',e=>{
  if(!(e.target instanceof Element)||!e.target.closest('.glass-model-chrome .tab-button'))return;
  if(pending)return;
  from=actualIndex(visible());pending=true;
  requestAnimationFrame(()=>{
   pending=false;
   const target=visible();
   for(const r of records){r.animation?.cancel();r.animation=null;}
   sync();
   if(!target||reduced.matches||typeof target.indicator.animate!=='function')return;
   const to=activeIndex(target);
   if(Math.abs(from-to)<.01)return;
   target.animation=target.indicator.animate([
    {transform:'translateX('+from*100+'%) scale(1)'},
    {transform:'translateX('+((from+to)/2)*100+'%) scale(1.035,.96)',offset:.48},
    {transform:'translateX('+to*100+'%) scale(1)'}
   ],{duration:340,easing:'cubic-bezier(.22,.8,.2,1)'});
  });
 },true);
})();
</script>
</body>
</html>
