<?php
session_start();
require_once 'models/BookChat.php';
require_once 'models/BookDonation.php';
require_once 'i18n.php';

// Check if student is logged in
if (!isset($_SESSION['student_id'])) {
    header("Location: student_login.php");
    exit();
}

$bookChat = new BookChat();
$bookDonation = new BookDonation();
$student_id = $_SESSION['student_id'];

// Get parameters
$book_id = $_GET['book_id'] ?? 0;
$owner_id = $_GET['owner_id'] ?? 0;

if ($book_id <= 0 || $owner_id <= 0) {
    header("Location: book_donations.php");
    exit();
}

// Get book details
$book = $bookDonation->getBookById($book_id);
if (!$book) {
    header("Location: book_donations.php");
    exit();
}

// Determine the other student (either owner or current student)
$other_student_id = ($book['student_id'] == $student_id) ? $owner_id : $book['student_id'];

// Get conversation details
$conversation = $bookChat->getConversationDetails($book_id, $student_id, $other_student_id);
?>
<!DOCTYPE html>
<html lang="<?php echo $_SESSION['lang'] ?? 'en'; ?>"<?php echo ($_SESSION['lang'] ?? 'en') === 'ar' ? ' dir="rtl"' : ''; ?>>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo t('book_chat.title'); ?> - <?php echo t('app.name'); ?></title>
    <link rel="icon" type="image/jpeg" href="assets/website icon/light mode.jpeg">
    <link rel="apple-touch-icon" href="assets/website icon/light mode.jpeg">
    <?php include __DIR__ . '/ui_toggles.php'; ?>
    
    <!-- Theme Manager - Load early to prevent flash -->
    <script src="assets/theme-manager.js"></script>
    
    <link rel="stylesheet" href="assets/unified.css">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;700;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        /* === THEME: Blue & White (Light) / Black & Blue (Dark) === */
        :root {
            --accent-blue: #0d6efd;
            --transition-fast: 180ms;
            --radius: 12px;

            /* Light mode */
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
            -webkit-font-smoothing: antialiased;
            transition: background var(--transition-fast) ease, color var(--transition-fast) ease;
        }

        .container {
            max-width: 1000px;
            margin: 0 auto;
            padding: 20px;
        }

        .chat-container {
            background: var(--surface);
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            backdrop-filter: blur(10px);
            border: 1px solid var(--border-color);
            animation: slideUp 0.6s ease-out;
            transition: background 0.4s ease, border-color 0.4s ease;
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .chat-header {
            background: var(--accent-gradient);
            background-size: 300% 300%;
            animation: aurora 8s ease infinite;
            color: var(--text-color);
            padding: 2rem;
            display: flex;
            align-items: center;
            gap: 1.5rem;
            position: relative;
            overflow: hidden;
            transition: background 0.4s ease, color 0.4s ease;
        }

        @keyframes aurora {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }

        .chat-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.1);
            backdrop-filter: blur(1px);
        }

        .chat-header > * {
            position: relative;
            z-index: 2;
        }
        
        .book-info {
            flex: 1;
        }
        
        .book-info h3 {
            margin: 0;
            font-size: 1.5rem;
            font-weight: 700;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
            color: var(--button-text);
        }

        [data-theme="dark"] .book-info h3 {
            color: var(--text-color);
        }

        .book-info h3 i {
            color: var(--button-text);
        }

        [data-theme="dark"] .book-info h3 i {
            color: var(--text-color);
        }
        
        .book-info p {
            margin: 0.8rem 0 0 0;
            opacity: 0.95;
            font-weight: 500;
            text-shadow: 1px 1px 2px rgba(0,0,0,0.2);
            color: var(--button-text);
        }

        .book-info p i {
            color: var(--button-text);
        }

        .book-info .chat-partner {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-top: 1rem;
            padding: 8px 12px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 20px;
            backdrop-filter: blur(10px);
            color: var(--button-text);
        }

        [data-theme="dark"] .book-info .chat-partner {
            color: var(--text-color);
        }

        .book-cover {
            width: 80px;
            height: 100px;
            object-fit: cover;
            border-radius: 12px;
            box-shadow: 0 8px 20px rgba(0,0,0,0.3);
            border: 3px solid rgba(255, 255, 255, 0.3);
            transition: transform 0.3s ease;
        }

        .book-cover:hover {
            transform: scale(1.05);
        }

        .default-book-cover {
            background: var(--accent-blue);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--bg);
            font-size: 2rem;
            transition: background 0.4s ease, color 0.4s ease;
        }

        .default-book-cover i {
            color: var(--bg);
            transition: color 0.4s ease;
        }
        
        .chat-messages {
            height: 500px;
            overflow-y: auto;
            padding: 2rem;
            background: var(--bg);
            position: relative;
            transition: background 0.4s ease;
        }

        .chat-messages::-webkit-scrollbar {
            width: 8px;
        }

        .chat-messages::-webkit-scrollbar-track {
            background: rgba(255, 255, 255, 0.1);
            border-radius: 10px;
        }

        .chat-messages::-webkit-scrollbar-thumb {
            background: var(--accent-blue);
            border-radius: 10px;
        }
        
        /* Mobile Responsive Styles */
        @media (max-width: 768px) {
            .chat-container {
                margin: 1rem;
                border-radius: 10px;
            }
            
            .chat-header {
                padding: 1rem;
                flex-direction: column;
                text-align: center;
                gap: 0.5rem;
            }
            
            .book-info h3 {
                font-size: 1.1rem;
            }
            
            .chat-messages {
                height: calc(100vh - 300px);
                padding: 0.75rem;
            }
            
            .message-content {
                max-width: 85%;
                padding: 0.75rem;
                font-size: 0.9rem;
            }
            
            .message-time {
                font-size: 0.7rem;
            }
        }
        
        @media (max-width: 480px) {
            .chat-container {
                margin: 0.5rem;
                border-radius: 8px;
            }
            
            .chat-header {
                padding: 0.75rem;
            }
            
            .book-info h3 {
                font-size: 1rem;
            }
            
            .book-info p {
                font-size: 0.9rem;
            }
            
            .chat-messages {
                height: calc(100vh - 280px);
                padding: 0.5rem;
            }
            
            .message {
                margin-bottom: 0.75rem;
            }
            
            .message-content {
                max-width: 90%;
                padding: 0.5rem 0.75rem;
                font-size: 0.85rem;
            }
            
            .chat-input-container {
                padding: 0.75rem;
                gap: 0.5rem;
            }
            
            .chat-input {
                padding: 0.75rem;
                font-size: 16px; /* Prevents zoom on iOS */
            }
            
            .send-button {
                padding: 0.75rem 1rem;
                font-size: 0.9rem;
            }
        }
        
        .message {
            margin-bottom: 1.5rem;
            display: flex;
            align-items: flex-start;
            gap: 0.8rem;
            animation: messageSlide 0.4s ease-out;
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
        
        .message.own {
            flex-direction: row-reverse;
        }

        .message-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: var(--surface);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--text-color);
            font-weight: 600;
            font-size: 0.9rem;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            flex-shrink: 0;
            transition: background 0.4s ease, color 0.4s ease;
        }

        .message.own .message-avatar {
            background: var(--accent-blue);
            color: var(--bg);
        }
        
        .message-content {
            background: var(--surface);
            padding: 1.2rem 1.5rem;
            border-radius: 20px;
            max-width: 70%;
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
            color: var(--text) !important;
            border: 1px solid var(--border-color);
            backdrop-filter: blur(10px);
            position: relative;
            transition: transform 0.2s ease, background 0.4s ease, color 0.4s ease, border-color 0.4s ease;
        }

        .message-content div,
        .message-content p,
        .message-content span,
        .message-content * {
            color: var(--text) !important;
        }

        .message:not(.own) .message-content {
            color: var(--text) !important;
        }

        .message:not(.own) .message-content * {
            color: var(--text) !important;
        }

        .message-content:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 30px rgba(0,0,0,0.15);
        }

        .message-content::before {
            content: '';
            position: absolute;
            top: 15px;
            left: -8px;
            width: 0;
            height: 0;
            border-top: 8px solid transparent;
            border-bottom: 8px solid transparent;
            border-right: 8px solid var(--surface);
        }

        .message.own .message-content::before {
            left: auto;
            right: -8px;
            border-right: none;
            border-left: 8px solid var(--accent-blue);
        }
        
        .message.own .message-content {
            background: var(--accent-blue);
            color: var(--bg);
            border: 1px solid var(--border-color);
        }
        
        .message-time {
            font-size: 0.75rem;
            opacity: 0.7;
            margin-top: 0.8rem;
            color: var(--muted);
            font-weight: 500;
            transition: color 0.4s ease;
        }
        
        .message.own .message-time {
            color: var(--bg);
            opacity: 0.8;
        }
        
        .chat-input-container {
            padding: 1.5rem 2rem;
            background: var(--surface);
            border-top: 1px solid var(--border-color);
            display: flex;
            gap: 1rem;
            backdrop-filter: blur(10px);
            transition: background 0.4s ease, border-color 0.4s ease;
        }
        
        .chat-input {
            flex: 1;
            padding: 1.2rem 1.5rem;
            border: 2px solid var(--border-color);
            border-radius: 30px;
            outline: none;
            font-size: 1rem;
            background: var(--bg);
            color: var(--text-color);
            font-family: 'Inter', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        
        .chat-input:focus {
            border-color: var(--accent-blue);
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.2);
            transform: translateY(-2px);
        }
        
        .send-button {
            background: var(--accent-blue);
            color: var(--bg);
            border: none;
            padding: 1.2rem 2rem;
            border-radius: 30px;
            cursor: pointer;
            font-weight: 600;
            font-family: 'Inter', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .send-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.3);
            background: var(--text);
        }

        .send-button:active {
            transform: translateY(0);
        }
        
        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 0.8rem;
            background: var(--accent-blue);
            color: var(--bg);
            text-decoration: none;
            margin-bottom: 1.5rem;
            font-weight: 600;
            padding: 12px 20px;
            border-radius: 25px;
            backdrop-filter: blur(10px);
            border: 2px solid var(--accent-blue);
            transition: all 0.3s ease;
            font-size: 1rem;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        
        .back-link:hover {
            background: var(--text);
            color: var(--bg);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(0,0,0,0.2);
            border-color: var(--text);
        }

        .back-link i {
            transition: transform 0.3s ease;
        }

        .back-link:hover i {
            transform: translateX(-2px);
        }
        
        .no-messages {
            text-align: center;
            padding: 3rem 2rem;
            color: var(--muted);
            background: rgba(255, 255, 255, 0.1);
            border-radius: 20px;
            margin: 2rem;
            backdrop-filter: blur(10px);
            transition: color 0.4s ease;
        }

        .no-messages i {
            font-size: 3rem;
            margin-bottom: 1rem;
            color: var(--border-color);
            display: block;
            transition: color 0.4s ease;
        }

        .no-messages p {
            font-size: 1.1rem;
            margin: 0;
            font-weight: 500;
        }
        
        .typing-indicator {
            display: none;
            padding: 1rem 2rem;
            font-style: italic;
            color: var(--muted);
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            animation: pulse 2s infinite;
            transition: color 0.4s ease;
        }

        @keyframes pulse {
            0%, 100% { opacity: 0.6; }
            50% { opacity: 1; }
        }

        /* RTL Support for Arabic */
        [dir="rtl"] {
            font-family: 'Tajawal', 'Cairo', 'Amiri', 'Noto Sans Arabic', Arial, sans-serif;
        }

        [dir="rtl"] .back-link {
            flex-direction: row-reverse;
        }

        [dir="rtl"] .back-link i {
            transform: rotate(180deg);
        }

        [dir="rtl"] .chat-header {
            flex-direction: row-reverse;
            text-align: right;
        }

        [dir="rtl"] .book-info {
            text-align: right;
        }

        [dir="rtl"] .chat-partner {
            text-align: right;
        }

        [dir="rtl"] .message.own {
            justify-content: flex-start;
        }

        [dir="rtl"] .message:not(.own) {
            justify-content: flex-end;
        }

        [dir="rtl"] .message.own .message-content {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            margin-right: 0;
            margin-left: auto;
        }

        [dir="rtl"] .message:not(.own) .message-content {
            background: rgba(255, 255, 255, 0.9);
            color: #333;
            margin-left: 0;
            margin-right: auto;
        }

        [dir="rtl"] .chat-input-container {
            flex-direction: row-reverse;
        }

        [dir="rtl"] .chat-input {
            text-align: right;
        }

        [dir="rtl"] .send-button {
            flex-direction: row-reverse;
        }

        /* Arabic Font Improvements */
        [lang="ar"] {
            font-family: 'Tajawal', 'Cairo', 'Amiri', 'Noto Sans Arabic', Arial, sans-serif;
        }

        [lang="ar"] .book-info h3 {
            font-weight: 600;
        }

        [lang="ar"] .book-info p {
            font-weight: 400;
            line-height: 1.6;
        }

        [lang="ar"] .message-content {
            font-weight: 400;
            line-height: 1.6;
        }

        [lang="ar"] .chat-input {
            font-family: 'Tajawal', 'Cairo', 'Amiri', 'Noto Sans Arabic', Arial, sans-serif;
        }

        [lang="ar"] .send-button {
            font-weight: 500;
        }

        [lang="ar"] .no-messages p {
            font-weight: 500;
        }
    </style>
</head>
<body>
    <?php include 'components/universal_sidebar.php'; ?>
    
    <div class="main-content">
    <div class="container">
        <a href="book_donations.php" class="back-link">
            <i class="fas fa-arrow-left"></i> <?php echo t('nav.back_to_books'); ?>
        </a>
        
        <div class="chat-container">
            <div class="chat-header">
                <div class="book-info">
                    <h3><i class="fas fa-book"></i> <?php echo htmlspecialchars($book['title']); ?></h3>
                    <p>
                        <i class="fas fa-user-edit"></i> <?php echo t('book.by'); ?> <?php echo htmlspecialchars($book['author'] ?? t('book.unknown_author')); ?> • 
                        <i class="fas fa-graduation-cap"></i> <?php echo htmlspecialchars($book['course_name']); ?>
                        <?php if ($book['course_code']): ?>
                            (<?php echo htmlspecialchars($book['course_code']); ?>)
                        <?php endif; ?>
                    </p>
                    <div class="chat-partner">
                        <i class="fas fa-comments"></i> 
                        <?php echo t('book_chat.chatting_with'); ?>: <strong><?php echo htmlspecialchars($conversation['student1_name'] == $_SESSION['student_name'] ? $conversation['student2_name'] : $conversation['student1_name']); ?></strong>
                    </div>
                </div>
                <?php if ($book['image_path'] && file_exists($book['image_path'])): ?>
                    <img src="<?php echo htmlspecialchars($book['image_path']); ?>" alt="Book cover" class="book-cover">
                <?php else: ?>
                    <div class="book-cover default-book-cover">
                        <i class="fas fa-book"></i>
                    </div>
                <?php endif; ?>
            </div>
            
            <div class="chat-messages" id="chatMessages">
                <div class="no-messages" id="noMessages">
                    <i class="fas fa-comments"></i>
                    <p><?php echo t('book_chat.start_conversation'); ?></p>
                </div>
            </div>
            
            <div class="typing-indicator" id="typingIndicator">
                <?php echo t('book_chat.someone_typing'); ?>
            </div>
            
            <div class="chat-input-container">
                <input type="text" id="messageInput" class="chat-input" placeholder="<?php echo t('book_chat.type_message_placeholder'); ?>" 
                       maxlength="500" onkeypress="handleKeyPress(event)">
                <button onclick="sendMessage()" class="send-button">
                    <i class="fas fa-paper-plane"></i> <?php echo t('common.send'); ?>
                </button>
            </div>
        </div>
    </div>

    <script>
        const bookId = <?php echo $book_id; ?>;
        const otherStudentId = <?php echo $other_student_id; ?>;
        const currentStudentId = <?php echo $student_id; ?>;
        const currentStudentName = '<?php echo htmlspecialchars($_SESSION['student_name']); ?>';
        let lastMessageId = 0;
        let pollInterval;

        function loadMessages() {
            fetch(`book_chat_api.php?action=get_messages&book_id=${bookId}&other_student_id=${otherStudentId}&since_id=${lastMessageId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.messages && data.messages.length > 0) {
                        const chatMessages = document.getElementById('chatMessages');
                        const noMessages = document.getElementById('noMessages');
                        
                        if (noMessages) {
                            noMessages.style.display = 'none';
                        }
                        
                        data.messages.forEach(message => {
                            addMessageToChat(message);
                            lastMessageId = Math.max(lastMessageId, message.id);
                        });
                        
                        chatMessages.scrollTop = chatMessages.scrollHeight;
                    }
                })
                .catch(error => {
                    console.error('Error loading messages:', error);
                });
        }

        function addMessageToChat(message) {
            const chatMessages = document.getElementById('chatMessages');
            const messageDiv = document.createElement('div');
            const isOwn = message.sender_id == currentStudentId;
            messageDiv.className = `message ${isOwn ? 'own' : ''}`;
            
            const messageTime = new Date(message.created_at).toLocaleTimeString('en-US', {
                hour: 'numeric',
                minute: '2-digit',
                hour12: true
            });
            
            // Get first letter of sender name for avatar
            const senderName = isOwn ? currentStudentName : (message.sender_name || 'Student');
            const avatarLetter = senderName.charAt(0).toUpperCase();
            
            messageDiv.innerHTML = `
                <div class="message-avatar">${avatarLetter}</div>
                <div class="message-content">
                    <div>${escapeHtml(message.message)}</div>
                    <div class="message-time">${messageTime}</div>
                </div>
            `;
            
            chatMessages.appendChild(messageDiv);
        }

        function sendMessage() {
            const messageInput = document.getElementById('messageInput');
            const message = messageInput.value.trim();
            
            if (!message) return;
            
            const formData = new FormData();
            formData.append('action', 'send_message');
            formData.append('book_id', bookId);
            formData.append('receiver_id', otherStudentId);
            formData.append('message', message);
            
            fetch('book_chat_api.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    messageInput.value = '';
                    loadMessages();
                } else {
                    alert('<?php echo t("book_chat.failed_to_send"); ?>: ' + (data.error || '<?php echo t("common.unknown_error"); ?>'));
                }
            })
            .catch(error => {
                console.error('Error sending message:', error);
                alert('<?php echo t("book_chat.failed_to_send"); ?>');
            });
        }

        function handleKeyPress(event) {
            if (event.key === 'Enter') {
                sendMessage();
            }
        }

        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        function startPolling() {
            pollInterval = setInterval(loadMessages, 3000); // Poll every 3 seconds
        }

        function stopPolling() {
            if (pollInterval) {
                clearInterval(pollInterval);
            }
        }

        // Initialize
        document.addEventListener('DOMContentLoaded', function() {
            loadMessages();
            startPolling();
            
            // Focus on input
            document.getElementById('messageInput').focus();
        });

        // Stop polling when page is hidden
        document.addEventListener('visibilitychange', function() {
            if (document.hidden) {
                stopPolling();
            } else {
                startPolling();
            }
        });

        // Stop polling when leaving page
        window.addEventListener('beforeunload', function() {
            stopPolling();
        });
    </script>

    </div>
    </div>

    <?php include 'chatbot_widget.php'; ?>
</body>
</html>
