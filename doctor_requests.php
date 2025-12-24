<?php
session_start();
require_once 'models/Chat.php';
require_once __DIR__ . '/i18n.php';

// Restrict access: only logged-in doctors can view this page
if (!isset($_SESSION['doctor_id'])) {
    header('Location: auth.php');
    exit();
}

$chat = new Chat();
$doctorId = $_SESSION['doctor_id'];
$doctorName = $_SESSION['doctor_name'] ?? 'Doctor';

// Get pending requests
$pendingRequests = $chat->getRequestsForDoctor($doctorId, 'pending');
$acceptedChats = $chat->getAcceptedChatsForDoctor($doctorId);
?>
<!DOCTYPE html>
<html lang="<?php echo $_SESSION['lang'] ?? 'en'; ?>"<?php echo ($_SESSION['lang'] ?? 'en') === 'ar' ? ' dir="rtl"' : ''; ?>>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo t('app.name'); ?> - Chat Requests</title>
    <link rel="icon" type="image/jpeg" href="assets/website icon/light mode.jpeg">
    <link rel="apple-touch-icon" href="assets/website icon/light mode.jpeg">
    <?php include __DIR__ . '/ui_toggles.php'; ?>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="assets/theme-manager.js"></script>
    <style>
        /* Font Integration - Cairo */
        @import url('https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;900&display=swap');

        :root {
            /* Light Mode - Blue & White */
            --bg-color: #f8f9fa;
            --card-bg: #ffffff;
            --text-color: #1a202c;
            --muted-text: #64748b;
            --accent-color: #0d6efd;
            --card-shadow: 0 4px 12px rgba(0,0,0,0.08);
            --button-text: #ffffff;
            --border-color: rgba(0,0,0,0.1);
            --hover-bg: rgba(13, 110, 253, 0.05);
            --shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }

        [data-theme="dark"] {
            /* Dark Mode - Blue & Black */
            --bg-color: #1a1d23;
            --card-bg: #252932;
            --text-color: #e2e8f0;
            --muted-text: #94a3b8;
            --accent-color: #0d6efd;
            --card-shadow: 0 4px 12px rgba(0,0,0,0.3);
            --button-text: #ffffff;
            --border-color: rgba(255,255,255,0.12);
            --hover-bg: rgba(13, 110, 253, 0.1);
            --shadow: 0 0 0 1px rgba(255,255,255,0.1), 0 2px 8px rgba(0, 0, 0, 0.5);
        }

        body {
            font-family: 'Cairo', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            -webkit-font-smoothing: antialiased;
            margin: 0;
            padding: 0;
            background: var(--bg-color);
            min-height: 100vh;
            color: var(--text-color);
            transition: background 180ms ease, color 180ms ease;
        }

        .header {
            background: var(--card-bg);
            border-bottom: 1px solid var(--border-color);
            padding: 1rem 0;
            position: sticky;
            top: 0;
            z-index: 100;
            transition: all 180ms ease;
            box-shadow: var(--shadow);
        }

        .header-content {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            text-decoration: none;
            transition: all 180ms ease;
        }

        .logo-text {
            color: #000000;
            font-size: 1.25rem;
            font-weight: 700;
            letter-spacing: -0.01em;
            transition: color 180ms ease;
        }

        [data-theme="dark"] .logo-text {
            color: #ffffff;
        }

        .logo img {
            width: 36px;
            height: 36px;
            border-radius: 8px;
            object-fit: cover;
            transition: all 180ms ease;
        }

        .logo:hover img {
            transform: scale(1.05);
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

        .nav-links {
            display: flex;
            gap: 20px;
            list-style: none;
            margin: 0;
            padding: 0;
        }

        .nav-links a {
            color: var(--text-color);
            text-decoration: none;
            padding: 0.5rem 1rem;
            border-radius: 8px;
            transition: all 180ms ease;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-weight: 500;
        }

        .nav-links a:hover {
            background: var(--hover-bg);
            color: var(--accent-color);
        }

        .nav-links a.active {
            background: var(--hover-bg);
            color: var(--accent-color);
            font-weight: 600;
        }

        .theme-toggle {
            background: transparent;
            border: 1px solid var(--border-color);
            color: var(--text-color);
            padding: 0.5rem 1rem;
            border-radius: 8px;
            cursor: pointer;
            transition: all 180ms ease;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.9375rem;
        }

        .theme-toggle:hover {
            background: var(--hover-bg);
            border-color: var(--accent-color);
            color: var(--accent-color);
            transform: translateY(-2px);
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 40px 20px;
        }

        .page-title {
            text-align: center;
            color: var(--text-color);
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 2rem;
            letter-spacing: -0.01em;
            transition: color 180ms ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.75rem;
        }

        .page-title i {
            color: var(--accent-color);
        }

        .requests-section {
            background: var(--card-bg);
            border-radius: 12px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: var(--shadow);
            border: 1px solid var(--border-color);
            transition: all 180ms ease;
        }

        .section-title {
            font-size: 1.25rem;
            font-weight: 700;
            margin-bottom: 1.5rem;
            color: var(--text-color);
            display: flex;
            align-items: center;
            gap: 0.75rem;
            transition: color 180ms ease;
            letter-spacing: -0.01em;
        }

        .section-title i {
            color: var(--accent-color);
        }

        .request-card {
            background: var(--hover-bg);
            border-radius: 8px;
            padding: 1.5rem;
            margin-bottom: 1rem;
            border-left: 3px solid var(--accent-color);
            transition: all 180ms ease;
            border: 1px solid var(--border-color);
        }

        .request-card:hover {
            transform: translateY(-2px);
            border-color: var(--accent-color);
        }

        .request-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }

        .student-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .student-avatar {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            background: var(--accent-color);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #ffffff;
            font-size: 1.125rem;
            font-weight: 600;
            transition: all 180ms ease;
        }

        .student-details h4 {
            margin: 0;
            color: var(--text-color);
            font-size: 1.0625rem;
            font-weight: 600;
            transition: color 180ms ease;
        }

        .student-details p {
            margin: 5px 0 0;
            color: var(--muted-text);
            font-size: 0.875rem;
            transition: color 180ms ease;
        }

        .request-time {
            color: var(--muted-text);
            font-size: 0.8125rem;
            transition: color 180ms ease;
        }

        .request-actions {
            display: flex;
            gap: 10px;
            margin-top: 15px;
        }

        .btn {
            padding: 0.625rem 1.25rem;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            transition: all 180ms ease;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            text-decoration: none;
            font-size: 0.875rem;
        }

        .btn-accept {
            background: var(--accent-color);
            color: #ffffff;
        }

        .btn-accept:hover {
            background: #0b5ed7;
            transform: translateY(-2px);
        }

        .btn-decline {
            background: #dc2626;
            color: white;
        }

        .btn-decline:hover {
            background: #b91c1c;
            transform: translateY(-2px);
        }

        .btn-chat {
            background: var(--accent-color);
            color: #ffffff;
        }

        .btn-chat:hover {
            background: #0b5ed7;
            transform: translateY(-2px);
        }

        .empty-state {
            text-align: center;
            padding: 3rem;
            color: var(--muted-text);
            transition: color 180ms ease;
        }

        .empty-state i {
            font-size: 3rem;
            margin-bottom: 1.5rem;
            color: var(--accent-color);
            transition: color 180ms ease;
        }

        .stats-bar {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: var(--hover-bg);
            border-radius: 8px;
            padding: 1.5rem;
            text-align: center;
            box-shadow: var(--shadow);
            border: 1px solid var(--border-color);
            transition: all 180ms ease;
        }

        .stat-card:hover {
            border-color: var(--accent-color);
            transform: translateY(-2px);
        }

        .stat-number {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--accent-color);
            margin-bottom: 0.5rem;
            transition: color 180ms ease;
        }

        .stat-label {
            color: var(--muted-text);
            font-size: 0.875rem;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            transition: color 180ms ease;
        }

        .loading {
            text-align: center;
            padding: 1.5rem;
            color: var(--muted-text);
            transition: color 180ms ease;
        }

        .success-message, .error-message {
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            font-weight: 600;
            transition: all 180ms ease;
        }

        .success-message {
            background: rgba(34, 197, 94, 0.1);
            color: #16a34a;
            border: 1px solid rgba(34, 197, 94, 0.3);
        }

        .error-message {
            background: rgba(220, 38, 38, 0.1);
            color: #dc2626;
            border: 1px solid rgba(220, 38, 38, 0.3);
        }

        @media (max-width: 768px) {
            .header-content {
                flex-direction: column;
                gap: 15px;
            }

            .nav-links {
                flex-wrap: wrap;
                justify-content: center;
            }

            .page-title {
                font-size: 2rem;
            }

            .request-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
            }

            .request-actions {
                flex-wrap: wrap;
            }

            .stats-bar {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <?php include 'components/sidebar_include.php'; ?>
    
    <div class="main-content">
        <header class="header">
            <div class="header-content">
                <a href="index.php" class="logo">
                <img src="assets/website icon/light mode.jpeg" alt="ZU SmartCampus Suite" class="logo-light">
                <img src="assets/website icon/dark mode.jpeg" alt="ZU SmartCampus Suite" class="logo-dark">
                <span class="logo-text">ZU SmartCampus Suite</span>
            </a>
            <nav>
                <ul class="nav-links">
                </ul>
            </nav>
        </div>
    </header>

    <div class="container">
        <h1 class="page-title">
            <i class="fas fa-envelope"></i>
            Chat Requests Management
        </h1>

        <div class="stats-bar">
            <div class="stat-card">
                <div class="stat-number" id="pending-count"><?php echo count($pendingRequests); ?></div>
                <div class="stat-label">Pending Requests</div>
            </div>
            <div class="stat-card">
                <div class="stat-number" id="active-count"><?php echo count($acceptedChats); ?></div>
                <div class="stat-label">Active Chats</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo count($pendingRequests) + count($acceptedChats); ?></div>
                <div class="stat-label">Total Interactions</div>
            </div>
        </div>

        <div id="message-container"></div>

        <!-- Pending Requests Section -->
        <div class="requests-section">
            <h2 class="section-title">
                <i class="fas fa-clock"></i>
                Pending Requests (<?php echo count($pendingRequests); ?>)
            </h2>
            
            <div id="pending-requests">
                <?php if (empty($pendingRequests)): ?>
                    <div class="empty-state">
                        <i class="fas fa-inbox"></i>
                        <h3>No Pending Requests</h3>
                        <p>You don't have any pending chat requests at the moment.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($pendingRequests as $request): ?>
                        <div class="request-card" data-request-id="<?php echo $request['id']; ?>">
                            <div class="request-header">
                                <div class="student-info">
                                    <div class="student-avatar">
                                        <?php echo strtoupper(substr($request['student_name'], 0, 1)); ?>
                                    </div>
                                    <div class="student-details">
                                        <h4><?php echo htmlspecialchars($request['student_name']); ?></h4>
                                        <p><?php echo htmlspecialchars($request['student_email']); ?></p>
                                    </div>
                                </div>
                                <div class="request-time">
                                    <?php echo date('M j, Y - g:i A', strtotime($request['created_at'])); ?>
                                </div>
                            </div>
                            <div class="request-actions">
                                <button class="btn btn-accept" onclick="handleRequest(<?php echo $request['id']; ?>, 'accept')">
                                    <i class="fas fa-check"></i> Accept
                                </button>
                                <button class="btn btn-decline" onclick="handleRequest(<?php echo $request['id']; ?>, 'decline')">
                                    <i class="fas fa-times"></i> Decline
                                </button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Active Chats Section -->
        <div class="requests-section">
            <h2 class="section-title">
                <i class="fas fa-comments"></i>
                Active Chats (<?php echo count($acceptedChats); ?>)
            </h2>
            
            <div id="active-chats">
                <?php if (empty($acceptedChats)): ?>
                    <div class="empty-state">
                        <i class="fas fa-comment-slash"></i>
                        <h3>No Active Chats</h3>
                        <p>You don't have any active chat conversations at the moment.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($acceptedChats as $chat): ?>
                        <div class="request-card">
                            <div class="request-header">
                                <div class="student-info">
                                    <div class="student-avatar">
                                        <?php echo strtoupper(substr($chat['student_name'], 0, 1)); ?>
                                    </div>
                                    <div class="student-details">
                                        <h4><?php echo htmlspecialchars($chat['student_name']); ?></h4>
                                        <p>Active since: <?php echo date('M j, Y', strtotime($chat['created_at'])); ?></p>
                                    </div>
                                </div>
                            </div>
                            <div class="request-actions">
                                <a href="chat.php?request_id=<?php echo $chat['id']; ?>" class="btn btn-chat">
                                    <i class="fas fa-comment"></i> Open Chat
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        // Theme toggle functionality
        function toggleTheme() {
            if (window.themeManager) {
                window.themeManager.toggleTheme();
                updateThemeIcon();
            }
        }

        function updateThemeIcon() {
            const themeButton = document.querySelector('.theme-toggle i');
            const currentTheme = document.documentElement.getAttribute('data-theme');
            if (themeButton) {
                themeButton.className = currentTheme === 'dark' ? 'fas fa-sun' : 'fas fa-moon';
            }
        }

        // Initialize theme on page load
        document.addEventListener('DOMContentLoaded', function() {
            if (window.themeManager) {
                window.themeManager.initTheme();
                updateThemeIcon();
            }
        });

        function showMessage(message, type = 'success') {
            const container = document.getElementById('message-container');
            const messageDiv = document.createElement('div');
            messageDiv.className = type === 'success' ? 'success-message' : 'error-message';
            messageDiv.innerHTML = message;
            container.appendChild(messageDiv);
            
            setTimeout(() => {
                messageDiv.remove();
            }, 5000);
        }

        function handleRequest(requestId, action) {
            const requestCard = document.querySelector(`[data-request-id="${requestId}"]`);
            const buttons = requestCard.querySelectorAll('.btn');
            
            // Disable buttons during request
            buttons.forEach(btn => {
                btn.disabled = true;
                btn.style.opacity = '0.6';
            });

            fetch('chat_api.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `action=${action}&request_id=${requestId}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    if (action === 'accept') {
                        showMessage('✅ Chat request accepted successfully!', 'success');
                        // Move to active chats section
                        setTimeout(() => {
                            location.reload();
                        }, 1500);
                    } else {
                        showMessage('❌ Chat request declined.', 'success');
                        // Remove the card
                        requestCard.style.transition = 'all 0.3s ease';
                        requestCard.style.opacity = '0';
                        requestCard.style.transform = 'translateX(-100%)';
                        setTimeout(() => {
                            requestCard.remove();
                            updatePendingCount();
                        }, 300);
                    }
                } else {
                    showMessage('❌ Error processing request. Please try again.', 'error');
                    // Re-enable buttons
                    buttons.forEach(btn => {
                        btn.disabled = false;
                        btn.style.opacity = '1';
                    });
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showMessage('❌ Network error. Please check your connection.', 'error');
                // Re-enable buttons
                buttons.forEach(btn => {
                    btn.disabled = false;
                    btn.style.opacity = '1';
                });
            });
        }

        function updatePendingCount() {
            const pendingCards = document.querySelectorAll('#pending-requests .request-card');
            const countElement = document.getElementById('pending-count');
            countElement.textContent = pendingCards.length;
            
            // Show empty state if no pending requests
            if (pendingCards.length === 0) {
                document.getElementById('pending-requests').innerHTML = `
                    <div class="empty-state">
                        <i class="fas fa-inbox"></i>
                        <h3>No Pending Requests</h3>
                        <p>You don't have any pending chat requests at the moment.</p>
                    </div>
                `;
            }
        }

        // Auto-refresh every 30 seconds to check for new requests
        setInterval(() => {
            fetch('chat_api.php?action=list_doctor_requests&status=pending')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const currentCount = document.querySelectorAll('#pending-requests .request-card').length;
                        if (data.data.length > currentCount) {
                            // New requests available, reload page
                            location.reload();
                        }
                    }
                })
                .catch(error => console.error('Auto-refresh error:', error));
        }, 30000);

        // Welcome message for first-time users
        document.addEventListener('DOMContentLoaded', function() {
            const pendingCount = <?php echo count($pendingRequests); ?>;
            const activeCount = <?php echo count($acceptedChats); ?>;
            
            if (pendingCount === 0 && activeCount === 0) {
                showMessage('👋 Welcome to Chat Requests! Students can request chats with you from the main dashboard.', 'success');
            }
        });
    </script>
</div>
</div>
</div>
</body>
</html>
