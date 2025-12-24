<?php
session_start();
require_once __DIR__ . '/i18n.php';
require_once __DIR__ . '/models/Chat.php';
require_once __DIR__ . '/models/Doctor.php';

// Restrict access: only logged-in students can view this page
if (!isset($_SESSION['student_id'])) {
    header('Location: auth.php');
    exit();
}

$chat = new Chat();
$doctor = new Doctor();
$studentId = $_SESSION['student_id'];
$studentName = $_SESSION['student_name'] ?? 'Student';

// Get all chat requests for this student (both pending and accepted)
$pendingRequests = $chat->getRequestsForStudent($studentId, 'pending');
$acceptedChats = $chat->getAcceptedChatsForStudent($studentId);
$allRequests = $chat->getAllRequestsForStudent($studentId);
?>
<!DOCTYPE html>
<html lang="<?php echo $_SESSION['lang'] ?? 'en'; ?>" data-theme="<?php echo $_SESSION['theme'] ?? 'light'; ?>"<?php echo ($_SESSION['lang'] ?? 'en') === 'ar' ? ' dir="rtl"' : ''; ?>>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo t('app.name'); ?> - <?php echo t('nav.your_chats'); ?></title>
    <link rel="icon" type="image/jpeg" href="assets/website icon/light mode.jpeg">
    <link rel="apple-touch-icon" href="assets/website icon/light mode.jpeg">
    <?php include __DIR__ . '/ui_toggles.php'; ?>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;700;900&display=swap" rel="stylesheet">
    <script src="assets/theme-manager.js"></script>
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

        @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-20px); }
        }

        .header {
            background: var(--surface);
            backdrop-filter: blur(20px);
            border-bottom: 1px solid var(--border-color);
            padding: 1rem 0;
            position: sticky;
            top: 0;
            z-index: 100;
            box-shadow: var(--card-shadow);
            transition: all var(--transition-fast) ease;
        }

        .header-content {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            text-decoration: none;
            transition: all var(--transition-fast) ease;
        }

        .logo-text {
            color: #000000;
            font-size: 1.5rem;
            font-weight: 700;
            transition: color var(--transition-fast) ease;
        }

        [data-theme="dark"] .logo-text {
            color: #ffffff;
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
            box-shadow: 0 4px 12px rgba(13,110,253,0.15);
        }

        .back-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(13,110,253,0.22);
        }

        .container {
            max-width: 1200px;
            margin: 2rem auto;
            padding: 0 2rem;
        }

        .page-title {
            text-align: center;
            color: var(--text);
            margin-bottom: 2rem;
            transition: color var(--transition-fast) ease;
        }

        .page-title h1 {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }

        .page-title p {
            font-size: 1.1rem;
            color: var(--muted);
        }

        .chats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
            gap: 1.5rem;
            margin-top: 2rem;
        }

        .chat-card {
            background: var(--surface);
            color: var(--text);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            padding: 1.5rem;
            box-shadow: var(--card-shadow);
            border: 1px solid var(--border-color);
            transition: all var(--transition-fast) ease;
            display: flex;
            flex-direction: column;
            min-height: 300px;
        }

        .chat-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 32px rgba(13,110,253,0.12);
        }

        .chat-header {
            display: flex;
            align-items: flex-start;
            gap: 1rem;
            margin-bottom: 1rem;
        }

        .doctor-avatar {
            width: 55px;
            height: 55px;
            border-radius: 50%;
            border: 3px solid var(--accent-blue);
            object-fit: cover;
            flex-shrink: 0;
        }

        .doctor-info {
            flex: 1;
            min-width: 0;
        }

        .doctor-info h3 {
            font-size: 1.1rem;
            font-weight: 700;
            color: var(--text);
            margin-bottom: 0.25rem;
            word-wrap: break-word;
            transition: color var(--transition-fast) ease;
        }

        .doctor-info p {
            color: var(--muted);
            font-size: 0.85rem;
            margin-bottom: 0.15rem;
            word-wrap: break-word;
            transition: color var(--transition-fast) ease;
        }

        .chat-status {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            margin: 0.75rem 0;
            align-self: flex-start;
        }

        .chat-status.pending {
            background: linear-gradient(145deg, rgba(251, 191, 36, 0.15), rgba(245, 158, 11, 0.1));
            color: #d97706;
            border: 2px solid rgba(251, 191, 36, 0.3);
        }

        .chat-status.accepted {
            background: linear-gradient(145deg, rgba(34, 197, 94, 0.15), rgba(22, 163, 74, 0.1));
            color: #16a34a;
            border: 2px solid rgba(34, 197, 94, 0.3);
        }

        .chat-status.declined {
            background: linear-gradient(145deg, rgba(239, 68, 68, 0.15), rgba(220, 38, 38, 0.1));
            color: #dc2626;
            border: 2px solid rgba(239, 68, 68, 0.3);
        }

        .status-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: currentColor;
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0% { opacity: 1; }
            50% { opacity: 0.5; }
            100% { opacity: 1; }
        }

        .chat-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 0.6rem;
            margin-top: auto;
            padding-top: 1rem;
        }

        .btn {
            padding: 0.6rem 1rem;
            border: none;
            border-radius: var(--radius);
            font-weight: 600;
            cursor: pointer;
            transition: all var(--transition-fast) ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.4rem;
            font-size: 0.85rem;
            flex: 1 1 auto;
            min-width: fit-content;
            white-space: nowrap;
        }

        .btn-primary {
            background: var(--accent-blue) !important;
            color: var(--button-text) !important;
            box-shadow: 0 4px 12px rgba(13,110,253,0.15);
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(13,110,253,0.22);
        }

        .btn-secondary {
            background: var(--surface);
            color: var(--text);
            border: 1px solid var(--border-color);
        }

        .btn-secondary:hover {
            background: var(--accent-blue);
            color: var(--button-text);
            transform: translateY(-2px);
            border-color: var(--accent-blue);
        }

        .btn-outline {
            background: transparent;
            color: var(--text) !important;
            border: 2px solid var(--border-color);
        }

        .btn-outline:hover {
            background: var(--accent-blue);
            color: var(--button-text) !important;
            border-color: var(--accent-blue);
        }

        .btn-outline i {
            color: inherit !important;
        }

        .btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none !important;
        }

        .btn-danger {
            background: linear-gradient(45deg, #ef4444, #dc2626);
            color: white;
        }

        .btn-danger:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(239, 68, 68, 0.3);
        }

        .btn-warning {
            background: linear-gradient(45deg, #f59e0b, #d97706);
            color: white;
        }

        .btn-warning:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(245, 158, 11, 0.3);
        }

        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            color: var(--text);
        }

        .empty-state i {
            font-size: 4rem;
            margin-bottom: 1.5rem;
            opacity: 0.7;
        }

        .empty-state h3 {
            font-size: 1.5rem;
            margin-bottom: 1rem;
        }

        .empty-state p {
            font-size: 1.1rem;
            opacity: 0.8;
            margin-bottom: 2rem;
        }

        .last-message {
            background: var(--bg);
            padding: 0.75rem;
            border-radius: var(--radius);
            margin: 0.75rem 0;
            border-left: 3px solid var(--accent-blue);
            border: 1px solid var(--border-color);
        }

        .last-message-text {
            font-size: 0.85rem;
            color: var(--text);
            margin-bottom: 0.4rem;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }

        .last-message-time {
            font-size: 0.75rem;
            color: var(--muted);
        }

        @media (max-width: 768px) {
            .container {
                padding: 0 1rem;
            }

            .chats-grid {
                grid-template-columns: 1fr;
                gap: 1.5rem;
            }

            .page-title h1 {
                font-size: 2rem;
            }

            .chat-card {
                padding: 1.25rem;
            }

            .chat-actions {
                flex-direction: column;
            }

            .btn {
                width: 100%;
                justify-content: center;
            }

            .doctor-info h3 {
                font-size: 1rem;
            }

            .doctor-info p {
                font-size: 0.8rem;
            }
        }

        /* RTL Support for Arabic */
        [dir="rtl"] {
            font-family: 'Tajawal', 'Cairo', 'Amiri', 'Noto Sans Arabic', Arial, sans-serif;
        }

        [dir="rtl"] .header-content {
            flex-direction: row-reverse;
        }

        [dir="rtl"] .back-btn {
            order: 1;
        }

        [dir="rtl"] .logo {
            order: 2;
        }

        [dir="rtl"] .chat-header {
            text-align: right;
        }

        [dir="rtl"] .doctor-info {
            text-align: right;
        }

        [dir="rtl"] .chat-actions {
            flex-direction: row-reverse;
        }

        [dir="rtl"] .btn i {
            margin-left: 0.5rem;
            margin-right: 0;
        }

        [dir="rtl"] .last-message {
            border-right: 4px solid #667eea;
            border-left: none;
        }

        [dir="rtl"] .empty-state {
            text-align: center;
        }

        [dir="rtl"] .page-title {
            text-align: center;
        }

        /* Arabic Font Improvements */
        [lang="ar"] {
            font-family: 'Tajawal', 'Cairo', 'Amiri', 'Noto Sans Arabic', Arial, sans-serif;
        }

        [lang="ar"] .page-title h1 {
            font-weight: 600;
            font-size: 2.2rem;
        }

        [lang="ar"] .doctor-info h3 {
            font-weight: 600;
        }

        [lang="ar"] .btn {
            font-weight: 500;
        }

        [lang="ar"] .chat-status {
            font-weight: 600;
        }

        /* Mobile RTL adjustments */
        @media (max-width: 768px) {
            [dir="rtl"] .chat-header {
                flex-direction: column;
                align-items: center;
            }

            [dir="rtl"] .doctor-info {
                text-align: center;
            }

            [dir="rtl"] .chat-actions {
                flex-direction: column;
            }
        }

        /* Theme-aware logo switching */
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
    </style>
</head>
<body>
    <?php include 'components/sidebar_include.php'; ?>
    
    <div class="main-content">
    <header class="header">
        <div class="header-content">
            <a href="index.php" class="logo">
                <img src="assets/website icon/light mode.jpeg" alt="ZU SmartCampus Suite" style="height: 28px;" class="logo-light">
                <img src="assets/website icon/dark mode.jpeg" alt="ZU SmartCampus Suite" style="height: 28px; display: none;" class="logo-dark">
                <span class="logo-text">ZU SmartCampus Suite</span>
            </a>
        </div>
    </header>

    <div class="container">
        <div class="page-title">
            <h1><i class="fas fa-comments"></i> <?php echo t('nav.your_chats'); ?></h1>
            <p><?php echo t('chat.manage_conversations'); ?></p>
        </div>

        <?php if (empty($allRequests)): ?>
            <div class="empty-state">
                <i class="fas fa-comments"></i>
                <h3><?php echo t('chat.no_chats_yet'); ?></h3>
                <p><?php echo t('chat.no_conversations_desc'); ?></p>
                <a href="index.php#doctors" class="btn btn-primary">
                    <i class="fas fa-search"></i> <?php echo t('chat.find_doctors'); ?>
                </a>
            </div>
        <?php else: ?>
            <div class="chats-grid">
                <?php foreach ($allRequests as $request): 
                    $doctorInfo = $doctor->getDoctorById($request['doctor_id']);
                    if (!$doctorInfo) continue;
                    
                    // Determine avatar path
                    $doctorGender = strtolower($doctorInfo['gender'] ?? 'male');
                    $defaultAvatar = $doctorGender === 'female' ? 'assets/avatars/female-avatar.svg' : 'assets/avatars/male-avatar.svg';
                    $avatarPath = (!empty($doctorInfo['photo']) && file_exists($doctorInfo['photo'])) ? $doctorInfo['photo'] : $defaultAvatar;
                    
                    // Get last message if chat is accepted
                    $lastMessage = null;
                    if ($request['status'] === 'accepted') {
                        $messages = $chat->getMessages($request['id'], 0, 1);
                        $lastMessage = !empty($messages) ? $messages[0] : null;
                    }
                ?>
                    <div class="chat-card">
                        <div class="chat-header">
                            <img src="<?php echo $avatarPath; ?>" alt="<?php echo htmlspecialchars($doctorInfo['name']); ?>" class="doctor-avatar">
                            <div class="doctor-info">
                                <h3><?php echo htmlspecialchars($doctorInfo['name']); ?></h3>
                                <p><?php echo htmlspecialchars($doctorInfo['specialization']); ?></p>
                                <p><i class="fas fa-door-open"></i> <?php echo t('doctor.office'); ?>: <?php echo htmlspecialchars($doctorInfo['officeno']); ?></p>
                            </div>
                        </div>

                        <div class="chat-status <?php echo $request['status']; ?>">
                            <span class="status-dot"></span>
                            <?php 
                            switch($request['status']) {
                                case 'pending':
                                    echo t('chat.status.waiting_response');
                                    break;
                                case 'accepted':
                                    echo t('chat.status.active_chat');
                                    break;
                                case 'declined':
                                    echo t('chat.status.request_declined');
                                    break;
                                default:
                                    echo ucfirst($request['status']);
                            }
                            ?>
                        </div>

                        <?php if ($lastMessage): ?>
                            <div class="last-message">
                                <div class="last-message-text">
                                    <strong><?php echo $lastMessage['sender_type'] === 'doctor' ? t('common.doctor') : t('common.you'); ?>:</strong>
                                    <?php echo htmlspecialchars(substr($lastMessage['message'], 0, 100)) . (strlen($lastMessage['message']) > 100 ? '...' : ''); ?>
                                </div>
                                <div class="last-message-time">
                                    <i class="fas fa-clock"></i> <?php echo date('M j, Y g:i A', strtotime($lastMessage['created_at'])); ?>
                                </div>
                            </div>
                        <?php endif; ?>

                        <div class="chat-actions">
                            <?php if ($request['status'] === 'accepted'): ?>
                                <a href="chat.php?request_id=<?php echo $request['id']; ?>" class="btn btn-primary">
                                    <i class="fas fa-comments"></i> <?php echo t('chat.open_chat'); ?>
                                </a>
                                <button onclick="deleteChat(<?php echo $request['id']; ?>)" class="btn btn-danger">
                                    <i class="fas fa-trash"></i> <?php echo t('chat.delete_chat'); ?>
                                </button>
                            <?php elseif ($request['status'] === 'pending'): ?>
                                <button class="btn btn-outline" disabled>
                                    <i class="fas fa-clock"></i> <?php echo t('chat.status.waiting_response'); ?>
                                </button>
                                <button onclick="cancelRequest(<?php echo $request['id']; ?>)" class="btn btn-warning">
                                    <i class="fas fa-times"></i> <?php echo t('chat.cancel_request'); ?>
                                </button>
                            <?php elseif ($request['status'] === 'declined'): ?>
                                <a href="doctor_public_profile.php?doctor_id=<?php echo $request['doctor_id']; ?>" class="btn btn-secondary">
                                    <i class="fas fa-paper-plane"></i> <?php echo t('chat.send_new_request'); ?>
                                </a>
                                <button onclick="deleteChat(<?php echo $request['id']; ?>)" class="btn btn-danger">
                                    <i class="fas fa-trash"></i> <?php echo t('common.remove'); ?>
                                </button>
                            <?php endif; ?>
                            
                            <a href="doctor_public_profile.php?doctor_id=<?php echo $request['doctor_id']; ?>" class="btn btn-outline">
                                <i class="fas fa-user"></i> <?php echo t('doctor.view_profile'); ?>
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <script>
        function cancelRequest(requestId) {
            if (!confirm('Are you sure you want to cancel this chat request?')) {
                return;
            }

            const fd = new FormData();
            fd.append('action', 'cancel_request');
            fd.append('request_id', requestId);

            fetch('chat_api.php', {
                method: 'POST',
                body: fd
            })
            .then(r => r.json())
            .then(res => {
                if (res.success) {
                    alert(res.message || 'Request cancelled successfully!');
                    location.reload(); // Refresh the page to update the list
                } else {
                    alert(res.message || 'Failed to cancel request');
                }
            })
            .catch(err => {
                console.error('Error:', err);
                alert('An error occurred while cancelling the request');
            });
        }

        function deleteChat(requestId) {
            if (!confirm('Are you sure you want to delete this chat? This action cannot be undone and will remove all messages.')) {
                return;
            }

            const fd = new FormData();
            fd.append('action', 'delete_chat');
            fd.append('request_id', requestId);

            fetch('chat_api.php', {
                method: 'POST',
                body: fd
            })
            .then(r => r.json())
            .then(res => {
                if (res.success) {
                    alert(res.message || 'Chat deleted successfully!');
                    location.reload(); // Refresh the page to update the list
                } else {
                    alert(res.message || 'Failed to delete chat');
                }
            })
            .catch(err => {
                console.error('Error:', err);
                alert('An error occurred while deleting the chat');
            });
        }
    </script>
    </div>
</body>
</html>
