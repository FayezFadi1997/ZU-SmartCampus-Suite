<?php
session_start();
require_once __DIR__ . '/i18n.php';
require_once __DIR__ . '/models/Doctor.php';
require_once __DIR__ . '/models/Chat.php';

// Check if doctor_id is provided
if (!isset($_GET['doctor_id'])) {
    header('Location: index.php');
    exit();
}

$doctorId = intval($_GET['doctor_id']);
$doctor = new Doctor();
$doctorInfo = $doctor->getDoctorById($doctorId);

if (!$doctorInfo) {
    header('Location: index.php');
    exit();
}

// Determine photo to display - use doctor's actual photo if available, otherwise use gender-based avatar
$doctorGender = strtolower($doctorInfo['gender'] ?? 'male');
$defaultAvatar = $doctorGender === 'female' ? 'assets/avatars/female-avatar.svg' : 'assets/avatars/male-avatar.svg';

// Check if doctor has an uploaded photo
if (!empty($doctorInfo['photo']) && file_exists($doctorInfo['photo'])) {
    $avatarPath = $doctorInfo['photo'];
    $isActualPhoto = true;
} else {
    $avatarPath = $defaultAvatar;
    $isActualPhoto = false;
}
?>
<!DOCTYPE html>
<html lang="<?php echo $_SESSION['lang'] ?? 'en'; ?>" data-theme="<?php echo $_SESSION['theme'] ?? 'light'; ?>"<?php echo ($_SESSION['lang'] ?? 'en') === 'ar' ? ' dir="rtl"' : ''; ?>>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo t('app.name'); ?> - <?php echo htmlspecialchars($doctorInfo['name']); ?></title>
    <link rel="icon" type="image/jpeg" href="assets/website icon/light mode.jpeg">
    <link rel="apple-touch-icon" href="assets/website icon/light mode.jpeg">
    <?php include __DIR__ . '/ui_toggles.php'; ?>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;700;900&display=swap" rel="stylesheet">
    
    <!-- Theme Manager - Load early to prevent flash -->
    <script src="assets/theme-manager.js"></script>
    <script>
        // Set theme immediately
        const theme = '<?php echo $_SESSION['theme'] ?? 'light'; ?>';
        document.documentElement.setAttribute('data-theme', theme);
    </script>
    
    <style>
        /* === THEME: Blue & White (Light) / Black & Blue (Dark) === */
        :root {
            --accent-blue: #0d6efd;
            --accent-blue-hover: #0b5ed7;
            --transition-fast: 180ms;
            --radius: 12px;

            /* Light mode - Soft and comfortable */
            --bg: #ffffff;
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
            background: #ffffff;
            color: var(--text);
            min-height: 100vh;
            -webkit-font-smoothing: antialiased;
            transition: background var(--transition-fast) ease, color var(--transition-fast) ease;
        }

        [data-theme="dark"] body {
            background: #1a1d23;
        }


        .container {
            max-width: 800px;
            margin: 2rem auto;
            padding: 0 2rem;
        }

        .profile-card {
            background: var(--surface);
            color: var(--text);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            padding: 2rem;
            box-shadow: var(--card-shadow);
            border: 1px solid var(--border-color);
            text-align: center;
            transition: all var(--transition-fast) ease;
        }

        .lecturer-avatar {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            margin: 0 auto 1.5rem;
            border: 4px solid var(--accent-blue);
            box-shadow: var(--card-shadow);
            display: block;
            object-fit: cover;
            background: transparent;
        }

        .lecturer-avatar.actual-photo {
            object-fit: cover;
            background: var(--surface);
        }

        .lecturer-avatar.avatar-svg {
            object-fit: contain;
            background: var(--surface);
            padding: 10px;
        }

        .lecturer-name {
            font-size: 2rem;
            font-weight: 700;
            color: var(--text);
            margin-bottom: 0.5rem;
            transition: color var(--transition-fast) ease;
        }

        .lecturer-info {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
            margin: 2rem 0;
            text-align: left;
        }

        .info-item {
            background: var(--bg);
            padding: 1rem;
            border-radius: var(--radius);
            border-left: 4px solid var(--accent-blue);
            border: 1px solid var(--border-color);
            transition: all var(--transition-fast) ease;
        }

        .info-item:hover {
            transform: translateY(-2px);
            box-shadow: var(--card-shadow);
        }

        .info-label {
            font-weight: 600;
            color: var(--text);
            font-size: 0.9rem;
            margin-bottom: 0.5rem;
            transition: color var(--transition-fast) ease;
        }

        .info-value {
            color: var(--muted);
            font-size: 1.1rem;
            transition: color var(--transition-fast) ease;
        }

        .status-indicator {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            border-radius: 25px;
            font-weight: 600;
            margin: 1rem 0;
        }

        .status-indicator.online {
            background: linear-gradient(145deg, rgba(34, 197, 94, 0.15), rgba(22, 163, 74, 0.1));
            color: #16a34a;
            border: 2px solid rgba(34, 197, 94, 0.3);
        }

        .status-indicator.offline {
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
            gap: 1rem;
            justify-content: center;
            margin-top: 2rem;
        }

        .cta-button {
            background: var(--accent-blue);
            color: var(--button-text);
            padding: 0.8rem 1.5rem;
            border: none;
            border-radius: var(--radius);
            font-weight: 600;
            cursor: pointer;
            transition: all var(--transition-fast) ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            box-shadow: 0 4px 12px rgba(13,110,253,0.15);
        }

        .cta-button:hover {
            background: var(--accent-blue-hover);
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(13,110,253,0.25);
        }

        .cta-button.secondary {
            background: transparent;
            color: var(--text);
            border: 2px solid var(--border-color);
            box-shadow: none;
        }

        .cta-button.secondary:hover {
            background: var(--accent-blue);
            color: var(--button-text);
            border-color: var(--accent-blue);
            box-shadow: 0 4px 12px rgba(13,110,253,0.15);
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

        [dir="rtl"] .lecturer-info {
            text-align: right;
        }

        [dir="rtl"] .info-item {
            border-left: none;
            border-right: 4px solid var(--accent-blue);
        }

        [dir="rtl"] .chat-actions {
            flex-direction: row-reverse;
        }

        /* Arabic Font Improvements */
        [lang="ar"] {
            font-family: 'Tajawal', 'Cairo', 'Amiri', 'Noto Sans Arabic', Arial, sans-serif;
        }

        [lang="ar"] .lecturer-name {
            font-weight: 600;
        }

        [lang="ar"] .info-label {
            font-weight: 600;
        }

        [lang="ar"] .cta-button {
            font-weight: 500;
        }

        @media (max-width: 768px) {
            .container {
                padding: 0 1rem;
            }

            .lecturer-info {
                grid-template-columns: 1fr;
            }

            .chat-actions {
                flex-direction: column;
                align-items: center;
            }

            .cta-button {
                width: 100%;
                max-width: 300px;
                justify-content: center;
            }

            /* Mobile RTL adjustments */
            [dir="rtl"] .chat-actions {
                flex-direction: column;
            }
        }

    </style>
</head>
<body>
    <?php include 'components/sidebar_include.php'; ?>

    <div class="main-content">
        <div class="container">
        <div class="profile-card">
            <img src="<?php echo htmlspecialchars($avatarPath); ?>" 
                 alt="<?php echo htmlspecialchars($doctorInfo['name']); ?>" 
                 class="lecturer-avatar <?php echo $isActualPhoto ? 'actual-photo' : 'avatar-svg'; ?>"
                 onerror="this.src='assets/avatars/<?php echo $doctorGender === 'female' ? 'female' : 'male'; ?>-avatar.svg'; this.className='lecturer-avatar avatar-svg';"
                 loading="lazy">
            
            <h1 class="lecturer-name"><?php echo htmlspecialchars($doctorInfo['name']); ?></h1>
            
            <div class="status-indicator <?php echo $doctorInfo['status']; ?>">
                <span class="status-dot"></span>
                <?php echo $doctorInfo['status'] === 'online' ? t('status.online') : t('status.offline'); ?>
            </div>

            <div class="lecturer-info">
                <div class="info-item">
                    <div class="info-label"><?php echo t('doctor.Department'); ?></div>
                    <div class="info-value"><?php echo htmlspecialchars($doctorInfo['specialization']); ?></div>
                </div>
                <div class="info-item">
                    <div class="info-label"><?php echo t('lecturers.office'); ?></div>
                    <div class="info-value"><?php echo htmlspecialchars($doctorInfo['officeno']); ?></div>
                </div>
                <div class="info-item">
                    <div class="info-label"><?php echo t('lecturers.email'); ?></div>
                    <div class="info-value"><?php echo htmlspecialchars($doctorInfo['email']); ?></div>
                </div>
                <div class="info-item">
                    <div class="info-label"><?php echo t('lecturers.gender'); ?></div>
                    <div class="info-value"><?php echo ucfirst($doctorInfo['gender']); ?></div>
                </div>
            </div>

            <?php if(isset($_SESSION['student_id'])): ?>
                <div class="chat-actions">
                    <button onclick="sendRequestToDoctor(<?php echo (int)$doctorInfo['id']; ?>)" class="cta-button">
                        <i class="fas fa-paper-plane"></i> <?php echo t('lecturers.request_chat'); ?>
                    </button>
                    <button onclick="openChatWithDoctor(<?php echo (int)$doctorInfo['id']; ?>)" class="cta-button secondary">
                        <i class="fas fa-comments"></i> <?php echo t('lecturers.open_chat'); ?>
                    </button>
                </div>
            <?php endif; ?>
        </div>
        </div>
    </div>

    <script>
        // Function to send chat request
        function sendRequestToDoctor(doctorId) {
            const fd = new FormData();
            fd.append('action', 'request');
            fd.append('doctor_id', doctorId);
            
            fetch('chat_api.php', {
                method: 'POST',
                body: fd
            })
            .then(r => r.json())
            .then(res => {
                if (res.success) {
                    alert('<?php echo t("lecturers.request_sent"); ?>');
                } else if (res.existing_chat) {
                    // Already have an active chat
                    if (confirm('You already have an active chat with this lecturer. Would you like to open it?')) {
                        window.location.href = 'chat.php?request_id=' + res.request_id;
                    }
                } else if (res.existing_pending) {
                    // Already have a pending request
                    alert('You already have a pending request with this lecturer. Please wait for their response.');
                } else {
                    alert(res.message || '<?php echo t("lecturers.request_failed"); ?>');
                }
            })
            .catch(err => {
                console.error('Error:', err);
                alert('<?php echo t("lecturers.request_failed"); ?>');
            });
        }

        // Function to open existing chat
        function openChatWithDoctor(doctorId) {
            fetch('chat_api.php?action=check_accepted&doctor_id=' + doctorId)
            .then(r => r.json())
            .then(res => {
                if (res.success && res.accepted) {
                    window.location.href = 'chat.php?request_id=' + res.request_id;
                } else {
                    alert('<?php echo t("lecturers.no_accepted_chat"); ?>');
                }
            })
            .catch(err => {
                console.error('Error:', err);
                alert('<?php echo t("lecturers.chat_error"); ?>');
            });
        }
    </script>
</body>
</html>
