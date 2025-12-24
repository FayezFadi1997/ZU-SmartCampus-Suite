<?php
session_start();
require_once __DIR__ . '/i18n.php';
require_once __DIR__ . '/models/Chat.php';
require_once __DIR__ . '/models/Student.php';
require_once __DIR__ . '/models/Doctor.php';

if (!isset($_GET['request_id'])) { header('Location: index.php'); exit(); }
$requestId = intval($_GET['request_id']);

$chat = new Chat();
?>
<!DOCTYPE html>
<html lang="<?php echo $_SESSION['lang'] ?? 'en'; ?>"<?php echo ($_SESSION['lang'] ?? 'en') === 'ar' ? ' dir="rtl"' : ''; ?>>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo t('app.name'); ?> - <?php echo t('chat.title'); ?></title>
    <link rel="icon" type="image/jpeg" href="assets/website icon/light mode.jpeg">
    <link rel="apple-touch-icon" href="assets/website icon/light mode.jpeg">
    <?php include __DIR__ . '/ui_toggles.php'; ?>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@300;400;500;600;700&family=Cairo:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="assets/theme-manager.js"></script>
    <style>
        /* === THEME: Blue & White (Light) / Black & Blue (Dark) === */
        :root {
            --accent-blue: #0d6efd;
            --transition-fast: 180ms;
            --radius: 12px;

            /* Light mode - Soft and comfortable */
            --bg: #f8f9fa;
            --surface: #ffffff;
            --text: #1a202c;
            --muted: #64748b;
            --card-shadow: 0 4px 12px rgba(0,0,0,0.08);
            --button-text: #ffffff;
            --border-color: rgba(0,0,0,0.1);
        }

        [data-theme="dark"] {
            --bg: #1a1d23;
            --surface: #252932;
            --text: #e2e8f0;
            --muted: #94a3b8;
            --card-shadow: 0 4px 12px rgba(0,0,0,0.3);
            --button-text: #ffffff;
            --border-color: rgba(255,255,255,0.12);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Cairo', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: var(--bg);
            color: var(--text);
            min-height: 100vh;
            position: relative;
            overflow: hidden;
            -webkit-font-smoothing: antialiased;
            transition: background var(--transition-fast) ease, color var(--transition-fast) ease;
            padding: 0;
        }

        .header {
            background: var(--surface);
            border-bottom: 1px solid var(--border-color);
            padding: 1rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 100;
            box-shadow: var(--card-shadow);
            transition: all var(--transition-fast) ease;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            text-decoration: none;
            transition: all var(--transition-fast) ease;
        }

        .logo-text {
            color: var(--text);
            font-size: 1.2rem;
            font-weight: 700;
            transition: color var(--transition-fast) ease;
        }

        /* Theme-based logo visibility */
        .logo-light {
            display: block;
        }

        .logo-dark {
            display: none;
        }

        [data-theme="dark"] .logo-light {
            display: none;
        }

        [data-theme="dark"] .logo-dark {
            display: block;
        }

        .back-btn {
            background: var(--accent-blue);
            color: var(--button-text);
            padding: 0.5rem 1rem;
            border-radius: var(--radius);
            text-decoration: none;
            font-weight: 600;
            transition: all var(--transition-fast) ease;
            border: none;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            box-shadow: 0 4px 12px rgba(13,110,253,0.15);
        }

        .back-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(13,110,253,0.22);
        }

        .chat-container {
            height: calc(100vh - 80px);
            max-width: 1000px;
            margin: 0 auto;
            padding: 1rem;
            display: flex;
            flex-direction: column;
        }

        .chat-card {
            background: var(--surface);
            border: 1px solid var(--border-color);
            border-radius: var(--radius);
            box-shadow: var(--card-shadow);
            overflow: hidden;
            flex: 1;
            display: flex;
            flex-direction: column;
            transition: all var(--transition-fast) ease;
        }

        .chat-header {
            background: var(--accent-blue);
            color: var(--button-text);
            padding: 1.5rem 2rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            transition: all var(--transition-fast) ease;
        }

        .chat-header h2 {
            font-size: 1.5rem;
            font-weight: 700;
        }

        .chat-status {
            background: rgba(255,255,255,0.2);
            color: var(--button-text);
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
            font-size: 0.8rem;
            display: flex;
            align-items: center;
            gap: 0.3rem;
            opacity: 0.9;
            transition: all var(--transition-fast) ease;
        }

        .status-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #5ee6b9;
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0% { opacity: 1; }
            50% { opacity: 0.5; }
            100% { opacity: 1; }
        }

        .chat-body {
            flex: 1;
            padding: 1.5rem;
            overflow-y: auto;
            background: var(--bg);
            scrollbar-width: thin;
            scrollbar-color: var(--accent-blue) transparent;
            transition: all var(--transition-fast) ease;
        }

        .chat-body::-webkit-scrollbar {
            width: 6px;
        }

        .chat-body::-webkit-scrollbar-track {
            background: transparent;
        }

        .chat-body::-webkit-scrollbar-thumb {
            background: var(--accent-blue);
            border-radius: 3px;
        }

        .message {
            margin-bottom: 1.5rem;
            display: flex;
            align-items: flex-end;
            gap: 0.8rem;
            animation: messageSlide 0.3s ease-out;
        }

        @keyframes messageSlide {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .message.me {
            justify-content: flex-end;
        }

        .message-bubble {
            max-width: 70%;
            padding: 1rem 1.3rem;
            border-radius: 20px;
            position: relative;
            word-wrap: break-word;
            box-shadow: var(--card-shadow);
            transition: all var(--transition-fast) ease;
        }

        .message.me .message-bubble {
            background: var(--accent-blue);
            color: var(--button-text);
            border-bottom-right-radius: 6px;
        }

        .message.other .message-bubble {
            background: var(--surface);
            color: var(--text);
            border: 1px solid var(--border-color);
            border-bottom-left-radius: 6px;
        }

        .message-text {
            font-size: 0.95rem;
            line-height: 1.5;
            margin-bottom: 0.5rem;
        }

        .message-meta {
            font-size: 0.75rem;
            opacity: 0.7;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .message.me .message-meta {
            color: var(--button-text);
            opacity: 0.8;
        }

        .chat-input-area {
            padding: 1.5rem 2rem;
            background: var(--surface);
            border-top: 1px solid var(--border-color);
            transition: all var(--transition-fast) ease;
        }

        .input-container {
            display: flex;
            gap: 1rem;
            align-items: flex-end;
        }

        .message-input {
            flex: 1;
            padding: 1rem 1.5rem;
            border: 1px solid var(--border-color);
            border-radius: 25px;
            background: var(--bg);
            color: var(--text);
            font-size: 0.95rem;
            font-family: inherit;
            resize: none;
            min-height: 50px;
            max-height: 120px;
            transition: all var(--transition-fast) ease;
        }

        .message-input:focus {
            outline: none;
            border-color: var(--accent-blue);
            box-shadow: 0 0 0 3px rgba(13, 110, 253, 0.1);
        }

        .message-input::placeholder {
            color: var(--muted);
            opacity: 0.7;
        }

        .send-button {
            background: var(--accent-blue);
            color: var(--button-text);
            border: none;
            border-radius: 8px;
            padding: 0.75rem 1.25rem;
            cursor: pointer;
            transition: all var(--transition-fast) ease;
            font-size: 1.1rem;
            display: flex;
            align-items: center;
            justify-content: center;
            min-width: 50px;
            height: 50px;
            box-shadow: 0 4px 12px rgba(13,110,253,0.15);
        }

        .send-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(13,110,253,0.22);
        }

        .send-button:active {
            transform: translateY(0);
        }

        .empty-state {
            text-align: center;
            padding: 3rem 2rem;
            color: var(--muted);
            transition: color var(--transition-fast) ease;
        }

        .empty-state i {
            font-size: 3rem;
            margin-bottom: 1rem;
            opacity: 0.5;
            color: var(--accent-blue);
        }

        .empty-state h3 {
            font-size: 1.2rem;
            margin-bottom: 0.5rem;
            color: var(--text);
        }

        .empty-state p {
            opacity: 0.8;
            color: var(--muted);
        }

        /* RTL Support for Arabic */
        [dir="rtl"] {
            font-family: 'Tajawal', 'Cairo', 'Amiri', 'Noto Sans Arabic', Arial, sans-serif;
        }

        [dir="rtl"] .header {
            flex-direction: row-reverse;
        }

        [dir="rtl"] .back-btn {
            order: 1;
        }

        [dir="rtl"] .logo {
            order: 2;
        }

        [dir="rtl"] .chat-header {
            flex-direction: row-reverse;
        }

        [dir="rtl"] .message.me {
            justify-content: flex-start;
        }

        [dir="rtl"] .message.other {
            justify-content: flex-end;
        }

        [dir="rtl"] .message.me .message-bubble {
            border-bottom-right-radius: 20px;
            border-bottom-left-radius: 6px;
        }

        [dir="rtl"] .message.other .message-bubble {
            border-bottom-left-radius: 20px;
            border-bottom-right-radius: 6px;
        }

        [dir="rtl"] .input-container {
            flex-direction: row-reverse;
        }

        [dir="rtl"] .back-btn i {
            transform: rotate(180deg);
        }

        /* Arabic Font Improvements */
        [lang="ar"] {
            font-family: 'Tajawal', 'Cairo', 'Amiri', 'Noto Sans Arabic', Arial, sans-serif;
        }

        [lang="ar"] .chat-header h2 {
            font-weight: 600;
        }

        [lang="ar"] .message-text {
            font-weight: 400;
            line-height: 1.6;
        }

        [lang="ar"] .empty-state h3 {
            font-weight: 600;
        }

        [lang="ar"] .message-input {
            font-family: 'Tajawal', 'Cairo', 'Amiri', 'Noto Sans Arabic', Arial, sans-serif;
        }

        /* Mobile Responsive Styles */
        @media (max-width: 768px) {
            .header {
                padding: 0.8rem 1rem;
            }
            
            .logo {
                font-size: 1rem;
            }
            
            .back-btn {
                padding: 0.4rem 0.8rem;
                font-size: 0.9rem;
            }
            
            .chat-container {
                padding: 0.5rem;
                height: calc(100vh - 70px);
            }
            
            .chat-card {
                border-radius: 16px;
            }
            
            .chat-header {
                padding: 1rem 1.5rem;
            }
            
            .chat-header h2 {
                font-size: 1.2rem;
            }
            
            .chat-body {
                padding: 1rem;
            }
            
            .message-bubble {
                max-width: 85%;
                padding: 0.8rem 1rem;
            }
            
            .message-text {
                font-size: 0.9rem;
            }
            
            .chat-input-area {
                padding: 1rem 1.5rem;
            }
            
            .message-input {
                padding: 0.8rem 1.2rem;
                font-size: 16px; /* Prevents zoom on iOS */
            }
            
            .send-button {
                width: 45px;
                height: 45px;
                font-size: 1rem;
            }
        }
        
        @media (max-width: 480px) {
            .chat-container {
                padding: 0.25rem;
            }
            
            .chat-header {
                padding: 0.8rem 1rem;
            }
            
            .chat-body {
                padding: 0.8rem;
            }
            
            .message {
                margin-bottom: 1rem;
            }
            
            .message-bubble {
                max-width: 90%;
                padding: 0.7rem 0.9rem;
            }
            
            .chat-input-area {
                padding: 0.8rem 1rem;
            }
            
            .send-button {
                width: 40px;
                height: 40px;
                font-size: 0.9rem;
            }
        }
    </style>
</head>
<body>
    <?php include 'components/sidebar_include.php'; ?>
    
    <div class="main-content">
        <header class="header">
            <a href="index.php" class="logo">
                <img src="assets/website icon/light mode.jpeg" alt="ZU SmartCampus Suite" class="logo-light" style="width: 40px; height: 40px; border-radius: 10px;">
                <img src="assets/website icon/dark mode.jpeg" alt="ZU SmartCampus Suite" class="logo-dark" style="width: 40px; height: 40px; border-radius: 10px;">
                <span class="logo-text">ZU SmartCampus Suite</span>
            </a>
            <div style="display: flex; align-items: center; gap: 1rem;">
            </div>
        </header>

        <div class="chat-container">
            <div class="chat-card">
                <div class="chat-header">
                    <div style="display: flex; align-items: center; gap: 1rem;">
                        <i class="fas fa-comments"></i>
                        <h2><?php echo t('chat.live_chat'); ?></h2>
                    </div>
                    <div class="chat-status">
                        <span class="status-dot"></span>
                        <?php echo t('chat.status.active'); ?>
                    </div>
                </div>
            <div id="chatBody" class="chat-body">
                <div class="empty-state">
                    <i class="fas fa-comments"></i>
                    <h3><?php echo t('chat.start_conversation'); ?></h3>
                    <p><?php echo t('chat.send_message_to_begin'); ?></p>
                </div>
            </div>
            <div class="chat-input-area">
                <div class="input-container">
                    <textarea id="msgInput" class="message-input" placeholder="<?php echo t('chat.type_message'); ?>" rows="1"></textarea>
                    <button id="sendBtn" class="send-button">
                        <i class="fas fa-paper-plane"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script>

        const requestId = <?php echo json_encode($requestId); ?>;
        const chatBody = document.getElementById('chatBody');
        const msgInput = document.getElementById('msgInput');
        const sendBtn = document.getElementById('sendBtn');
        let lastId = 0;
        let hasMessages = false;

        // Auto-resize textarea
        msgInput.addEventListener('input', function() {
            this.style.height = 'auto';
            this.style.height = Math.min(this.scrollHeight, 120) + 'px';
        });

        function removeEmptyState() {
            const emptyState = chatBody.querySelector('.empty-state');
            if (emptyState) {
                emptyState.remove();
            }
        }

        function appendMsg(m) {
            if (!hasMessages) {
                removeEmptyState();
                hasMessages = true;
            }

            const mine = (m.sender_type === 'student' && <?php echo isset($_SESSION['student_id']) ? 'true' : 'false'; ?>) || (m.sender_type === 'doctor' && <?php echo isset($_SESSION['doctor_id']) ? 'true' : 'false'; ?>);
            
            // Create message container
            const messageDiv = document.createElement('div');
            messageDiv.className = 'message ' + (mine ? 'me' : 'other');
            
            // Create message bubble
            const bubble = document.createElement('div');
            bubble.className = 'message-bubble';
            
            // Create message text
            const messageText = document.createElement('div');
            messageText.className = 'message-text';
            messageText.textContent = m.message;
            
            // Create message meta
            const messageMeta = document.createElement('div');
            messageMeta.className = 'message-meta';
            const who = (m.sender_type === 'doctor' ? '<?php echo t("common.doctor"); ?>' : '<?php echo t("common.student"); ?>');
            const ts = m.created_at ? new Date(m.created_at).toLocaleTimeString('en-US', {hour: 'numeric', minute:'2-digit', hour12: true}) : '';
            messageMeta.innerHTML = `<i class="fas fa-${m.sender_type === 'doctor' ? 'user-md' : 'user-graduate'}"></i> ${who} ${ts ? '• ' + ts : ''}`;
            
            // Assemble message
            bubble.appendChild(messageText);
            bubble.appendChild(messageMeta);
            messageDiv.appendChild(bubble);
            chatBody.appendChild(messageDiv);
            
            // Scroll to bottom
            chatBody.scrollTop = chatBody.scrollHeight;
        }

        function fetchMsgs() {
            fetch('chat_api.php?action=get_messages&request_id=' + requestId + '&after_id=' + lastId)
                .then(r => r.json()).then(res => {
                    if (res.success && res.data.length > 0) {
                        res.data.forEach(m => { 
                            lastId = Math.max(lastId, parseInt(m.id)); 
                            appendMsg(m); 
                        });
                    }
                })
                .catch(err => console.error('Error fetching messages:', err));
        }

        function sendMsg() {
            const msg = msgInput.value.trim();
            if (!msg) return;
            
            // Disable send button temporarily
            sendBtn.disabled = true;
            sendBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
            
            const fd = new FormData();
            fd.append('action', 'send_message');
            fd.append('request_id', requestId);
            fd.append('message', msg);
            
            fetch('chat_api.php', { method: 'POST', body: fd })
                .then(r => r.json()).then(res => {
                    if (res.success) { 
                        msgInput.value = ''; 
                        msgInput.style.height = 'auto';
                        fetchMsgs(); 
                    }
                })
                .catch(err => console.error('Error sending message:', err))
                .finally(() => {
                    // Re-enable send button
                    sendBtn.disabled = false;
                    sendBtn.innerHTML = '<i class="fas fa-paper-plane"></i>';
                });
        }

        // Event listeners
        sendBtn.addEventListener('click', sendMsg);
        msgInput.addEventListener('keydown', e => { 
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                sendMsg(); 
            }
        });

        // Initial load and polling
        fetchMsgs();
        setInterval(fetchMsgs, 2000);
    </script>
    </div>
</body>
</html>


