<?php
session_start();
require_once 'models/BookChat.php';
require_once 'i18n.php';

// Check if student is logged in
if (!isset($_SESSION['student_id'])) {
    header("Location: student_login.php");
    exit();
}

$bookChat = new BookChat();
$student_id = $_SESSION['student_id'];

// Get all conversations for this student
$conversations = $bookChat->getConversations($student_id);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book Messages - ZU SmartCampus Suite</title>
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
        .conversations-container {
            max-width: 800px;
            margin: 2rem auto;
        }
        
        .conversation-item {
            background: var(--surface);
            color: var(--text);
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 1rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            cursor: pointer;
            transition: transform 0.2s, box-shadow 0.2s, background 0.4s ease, color 0.4s ease;
            border-left: 4px solid var(--accent-blue);
        }
        
        .conversation-item:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 20px rgba(0,0,0,0.15);
            background: var(--text);
            color: var(--bg);
        }
        
        .conversation-header {
            display: flex;
            justify-content: between;
            align-items: flex-start;
            gap: 1rem;
            margin-bottom: 0.5rem;
        }
        
        .conversation-info {
            flex: 1;
        }
        
        .book-title {
            font-weight: 600;
            color: var(--text);
            margin: 0 0 0.25rem 0;
        }
        
        .book-details {
            color: var(--muted);
            font-size: 0.9rem;
            margin: 0;
        }
        
        .other-student {
            color: var(--accent-blue);
            font-weight: 500;
            margin: 0.5rem 0 0 0;
        }
        
        .last-message {
            color: var(--muted);
            margin: 0.75rem 0 0 0;
            font-style: italic;
        }
        
        .conversation-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 0.75rem;
            font-size: 0.85rem;
            color: var(--muted);
        }
        
        .unread-badge {
            background: #dc3545;
            color: white;
            border-radius: 50%;
            width: 24px;
            height: 24px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.75rem;
            font-weight: bold;
        }
        
        .no-conversations {
            text-align: center;
            padding: 3rem;
            color: var(--muted);
        }
        
        .no-conversations i {
            font-size: 3rem;
            margin-bottom: 1rem;
            color: var(--border-color);
        }
        
        .no-conversations h3 {
            color: var(--text);
        }
        
        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 0.75rem;
            background: var(--accent-blue);
            color: var(--bg);
            text-decoration: none;
            margin-bottom: 1.5rem;
            font-weight: 500;
            padding: 12px 20px;
            border-radius: 10px;
            border: 2px solid var(--accent-blue);
            transition: all 0.3s ease;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            font-size: 0.95rem;
        }
        
        .back-link:hover {
            background: var(--text);
            color: var(--bg);
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
            border-color: var(--text);
        }

        .back-link i {
            font-size: 1rem;
            transition: transform 0.3s ease;
        }

        .back-link:hover i {
            transform: translateX(-2px);
        }

        /* Container styling */
        .container {
            padding: 2rem;
            max-width: 1200px;
            margin: 0 auto;
        }

        .page-header {
            text-align: center;
            margin-bottom: 2rem;
        }

        .page-header h1 {
            color: var(--text);
            margin-bottom: 0.5rem;
        }

        .page-header h1 i {
            color: var(--accent-blue);
        }

        .page-header p {
            color: var(--muted);
        }

        /* Button styling */
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .btn-primary {
            background: var(--accent-blue);
            color: var(--text);
        }

        .btn-primary:hover {
            background: var(--text);
            color: var(--bg);
            transform: translateY(-2px);
        }
    </style>
</head>
<body>
    <?php include 'components/sidebar_include.php'; ?>
    
    <div class="main-content">

        <div class="container">
        <div class="page-header">
            <h1><i class="fas fa-comments"></i> Book Messages</h1>
            <p>Your ongoing conversations about books</p>
        </div>
        
        <div class="conversations-container">
            <?php if (empty($conversations)): ?>
                <div class="no-conversations">
                    <i class="fas fa-comments"></i>
                    <h3>No conversations yet</h3>
                    <p>Start chatting with book owners to see conversations here.</p>
                    <a href="book_donations.php" class="btn btn-primary">
                        <i class="fas fa-book"></i> Browse Books
                    </a>
                </div>
            <?php else: ?>
                <?php foreach ($conversations as $conversation): ?>
                    <div class="conversation-item" 
                         onclick="openConversation(<?php echo $conversation['book_id']; ?>, <?php echo $conversation['other_student_id']; ?>)">
                        <div class="conversation-header">
                            <div class="conversation-info">
                                <h3 class="book-title"><?php echo htmlspecialchars($conversation['book_title']); ?></h3>
                                <p class="book-details">
                                    <?php if ($conversation['book_author']): ?>
                                        by <?php echo htmlspecialchars($conversation['book_author']); ?> • 
                                    <?php endif; ?>
                                    <?php echo htmlspecialchars($conversation['course_name']); ?>
                                </p>
                                <p class="other-student">
                                    <i class="fas fa-user"></i> 
                                    <?php echo htmlspecialchars($conversation['other_student_name']); ?>
                                </p>
                            </div>
                            <?php if ($conversation['unread_count'] > 0): ?>
                                <div class="unread-badge">
                                    <?php echo $conversation['unread_count']; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <?php if ($conversation['last_message']): ?>
                            <p class="last-message">
                                "<?php echo htmlspecialchars(substr($conversation['last_message'], 0, 100)); ?>
                                <?php echo strlen($conversation['last_message']) > 100 ? '...' : ''; ?>"
                            </p>
                        <?php endif; ?>
                        
                        <div class="conversation-meta">
                            <span>
                                <?php if ($conversation['last_message_time']): ?>
                                    <i class="fas fa-clock"></i>
                                    <?php echo date('M j, Y g:i A', strtotime($conversation['last_message_time'])); ?>
                                <?php endif; ?>
                            </span>
                            <span>
                                <i class="fas fa-arrow-right"></i>
                            </span>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
    </div>

    <script>
        function openConversation(bookId, otherStudentId) {
            window.location.href = `book_chat.php?book_id=${bookId}&owner_id=${otherStudentId}`;
        }
        
        // Auto-refresh conversations every 30 seconds
        setInterval(function() {
            location.reload();
        }, 30000);
    </script>

    <script>
        // Theme initialization and icon management
        document.addEventListener('DOMContentLoaded', function() {
            // Initialize theme icon
            function updateThemeIcon() {
                const themeIcon = document.getElementById('theme-icon');
                const currentTheme = document.documentElement.getAttribute('data-theme') || 'light';
                
                if (themeIcon) {
                    if (currentTheme === 'dark') {
                        themeIcon.className = 'fas fa-sun';
                    } else {
                        themeIcon.className = 'fas fa-moon';
                    }
                }
            }

            // Update icon on initial load
            updateThemeIcon();

            // Listen for theme changes
            const observer = new MutationObserver(function(mutations) {
                mutations.forEach(function(mutation) {
                    if (mutation.type === 'attributes' && mutation.attributeName === 'data-theme') {
                        updateThemeIcon();
                    }
                });
            });

            observer.observe(document.documentElement, {
                attributes: true,
                attributeFilter: ['data-theme']
            });
        });
    </script>
</body>
</html>
