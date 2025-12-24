<?php
session_start();
require_once 'models/Student.php';
require_once 'i18n.php';

// Check if student is logged in
if(!isset($_SESSION['student_id'])) {
    header("Location: student_login.php");
    exit();
}

$error = '';
$success = '';
$student = new Student();
$student_info = $student->getStudentById($_SESSION['student_id']);

// Handle profile picture update
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] == 'update_photo') {
    if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = 'uploads/students/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        
        $file_extension = strtolower(pathinfo($_FILES['profile_photo']['name'], PATHINFO_EXTENSION));
        $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];
        
        if (in_array($file_extension, $allowed_extensions)) {
            $new_filename = 'student_' . $_SESSION['student_id'] . '_' . time() . '.' . $file_extension;
            $upload_path = $upload_dir . $new_filename;
            
            if (move_uploaded_file($_FILES['profile_photo']['tmp_name'], $upload_path)) {
                // Delete old photo if it exists and is not a default avatar
                if (!empty($student_info['photo']) && !str_contains($student_info['photo'], 'assets/avatars/')) {
                    if (file_exists($student_info['photo'])) {
                        unlink($student_info['photo']);
                    }
                }
                
                // Update photo path in database
                if ($student->updateStudentPhoto($_SESSION['student_id'], $upload_path)) {
                    $success = "Profile picture updated successfully!";
                    $student_info = $student->getStudentById($_SESSION['student_id']);
                } else {
                    $error = "Error updating profile picture in database.";
                }
            } else {
                $error = "Error uploading file.";
            }
        } else {
            $error = "Invalid file type. Please upload JPG, JPEG, PNG, or GIF files only.";
        }
    } else {
        $error = "Please select a valid image file.";
    }
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="<?php echo $_SESSION['theme'] ?? 'light'; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo t('student.profile_title'); ?></title>
    <link rel="icon" type="image/jpeg" href="assets/website icon/light mode.jpeg">
    <link rel="apple-touch-icon" href="assets/website icon/light mode.jpeg">
    <?php include __DIR__ . '/ui_toggles.php'; ?>
    <link rel="stylesheet" href="styles.css">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;700;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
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
            -webkit-font-smoothing: antialiased;
            transition: background var(--transition-fast) ease, color var(--transition-fast) ease;
        }
        
        .profile-container {
            max-width: 1200px;
            margin: 2rem auto;
            padding: 0;
            background: transparent;
            border-radius: 0;
            box-shadow: none;
            border: none;
        }
        
        .profile-header {
            text-align: center;
            margin-bottom: 3rem;
            background: var(--surface);
            color: var(--text);
            padding: 3rem 2rem;
            border-radius: 24px;
            box-shadow: var(--card-shadow);
            border: 1px solid var(--border-color);
            backdrop-filter: blur(20px);
            position: relative;
            overflow: hidden;
            transition: all var(--transition-fast) ease;
        }
        
        .profile-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--accent-blue);
        }
        
        @keyframes gradientShift {
            0%, 100% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
        }
        
        .profile-header h1 {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--text);
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 1rem;
            transition: color var(--transition-fast) ease;
        }
        
        .profile-header h1 i {
            color: var(--accent-blue);
            font-size: 2.2rem;
        }
        
        .profile-header p {
            font-size: 1.2rem;
            color: var(--muted);
            font-weight: 500;
            margin: 0;
            transition: color var(--transition-fast) ease;
        }
        
        .profile-info {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
            gap: 2rem;
            margin-bottom: 3rem;
        }

        /* Mobile Responsive Styles */
        @media (max-width: 768px) {
            .profile-container {
                margin: 1rem;
                padding: 0;
            }
            
            .profile-header {
                margin: 1rem;
                padding: 2rem 1.5rem;
                border-radius: 20px;
            }
            
            .profile-header h1 {
                font-size: 2rem;
                flex-direction: column;
                gap: 0.5rem;
            }
            
            .profile-info {
                grid-template-columns: 1fr;
                gap: 1.5rem;
                margin: 0 1rem;
            }
            
            .info-card {
                padding: 2rem 1.5rem;
            }
            
            .return-home {
                margin: 1rem;
            }
            
            .mobile-menu-toggle {
                display: flex;
            }
            
            .nav-links {
                display: none;
                position: absolute;
                top: 100%;
                left: 0;
                right: 0;
                background: var(--surface);
                backdrop-filter: blur(20px);
                flex-direction: column;
                padding: 1rem;
                box-shadow: var(--card-shadow);
                border-top: 1px solid var(--border-color);
                z-index: 1000;
                gap: 0.5rem;
            }
            
            .nav-links.active {
                display: flex;
            }
            
            .nav-links a {
                padding: 1rem;
                text-align: center;
                border-radius: 12px;
                margin: 0;
            }
            
            nav {
                padding: 1rem;
            }
        }
        
        @media (max-width: 480px) {
            .profile-container {
                margin: 0.5rem;
                padding: 1rem;
            }
            
            .profile-header h1 {
                font-size: 1.3rem;
            }
        }
        
        .info-card {
            padding: 2.5rem;
            border-radius: 20px;
            text-align: center;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
            border: 2px solid var(--border-color);
            backdrop-filter: blur(20px);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
        }
        
        .info-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.4), transparent);
            transition: left 0.6s;
        }
        
        .info-card:hover {
            transform: translateY(-8px) scale(1.02);
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.15);
            border-color: var(--accent-color);
            opacity: 0.9;
        }
        
        .info-card:hover::before {
            left: 100%;
        }
        
        .info-card i {
            font-size: 3rem;
            color: var(--bg-color);
            margin-bottom: 1.5rem;
            display: block;
        }
        
        .info-card h3 {
            font-size: 1.4rem;
            font-weight: 700;
            color: var(--bg-color);
            margin-bottom: 1rem;
        }
        
        .info-card p {
            font-size: 1.1rem;
            color: var(--bg-color);
            opacity: 0.8;
            font-weight: 500;
            margin: 0;
            line-height: 1.6;
        }
        
        header {
            background: var(--card-bg);
            backdrop-filter: blur(20px);
            border-bottom: 2px solid var(--border-color);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
            position: sticky;
            top: 0;
            z-index: 1000;
            transition: all 0.4s ease;
        }
        
        nav {
            max-width: 1200px;
            margin: 0 auto;
            padding: 1rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .nav-brand {
            display: flex;
            align-items: center;
            gap: 0.8rem;
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--accent-color);
        }
        
        .nav-brand i {
            font-size: 1.6rem;
            color: var(--accent-color);
        }
        
        .nav-links {
            display: flex;
            list-style: none;
            margin: 0;
            padding: 0;
            gap: 0.5rem;
        }
        
        .nav-links a {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.8rem 1.2rem;
            text-decoration: none;
            border-radius: 12px;
            font-weight: 500;
            font-size: 0.95rem;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
            color: var(--bg-color) !important;
        }
        
        .nav-links a:not(.logout-link) {
            background: #D8C4B6;
            color: var(--text-color) !important;
            border: 1px solid var(--border-color);
        }
        
        .nav-links a:not(.logout-link) i {
            color: var(--text-color) !important;
        }
        
        .nav-links a:not(.logout-link):hover {
            background: var(--text-color);
            color: #D8C4B6 !important;
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.2);
        }
        
        .nav-links a:not(.logout-link):hover i {
            color: #D8C4B6 !important;
        }
        
        [data-theme="dark"] .nav-links a:not(.logout-link) {
            background: var(--accent-color);
        }
        
        [data-theme="dark"] .nav-links a:not(.logout-link):hover {
            color: var(--accent-color) !important;
        }
        
        [data-theme="dark"] .nav-links a:not(.logout-link):hover i {
            color: var(--accent-color) !important;
        }
        
        .logout-link {
            background: linear-gradient(145deg, rgba(239, 68, 68, 0.1), rgba(220, 38, 38, 0.1)) !important;
            border: 2px solid rgba(239, 68, 68, 0.3) !important;
            color: #dc2626 !important;
        }
        
        .logout-link:hover {
            background: linear-gradient(145deg, #dc2626, #b91c1c) !important;
            color: white !important;
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(220, 38, 38, 0.3);
        }
        
        .logout-link:hover i {
            color: white !important;
        }
        
        /* Profile photo container enhancement */
        .profile-photo-container {
            position: relative;
            display: inline-block;
        }
        
        .profile-photo-container::before {
            content: '';
            position: absolute;
            top: -10px;
            left: -10px;
            right: -10px;
            bottom: -10px;
            background: var(--accent-gradient);
            border-radius: 50%;
            z-index: -1;
            animation: photoGlow 3s ease-in-out infinite;
        }
        
        @keyframes photoGlow {
            0%, 100% { opacity: 0.7; transform: scale(1); }
            50% { opacity: 1; transform: scale(1.05); }
        }
        
        /* Enhanced mobile menu toggle */
        .mobile-menu-toggle {
            display: none;
            flex-direction: column;
            background: none;
            border: none;
            cursor: pointer;
            padding: 0.5rem;
            border-radius: 8px;
            transition: all 0.3s ease;
        }
        
        .mobile-menu-toggle span {
            width: 25px;
            height: 3px;
            background: var(--bg-color);
            margin: 3px 0;
            transition: all 0.3s ease;
            border-radius: 2px;
        }
        
        .mobile-menu-toggle:hover {
            background: rgba(255, 255, 255, 0.1);
        }
        
        /* Error and success messages */
        .error-message {
            background: linear-gradient(145deg, rgba(239, 68, 68, 0.1), rgba(220, 38, 38, 0.05));
            border: 2px solid rgba(239, 68, 68, 0.2);
            color: #dc2626;
            padding: 1.5rem;
            border-radius: 16px;
            margin-bottom: 2rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            font-weight: 500;
            backdrop-filter: blur(10px);
        }
        
        .error-message i {
            font-size: 1.5rem;
        }

        /* Profile Picture Section Styles */
        .profile-picture-section {
            margin: 3rem 0;
        }

        .profile-picture-section h2 {
            text-align: center;
            color: var(--text-color);
            margin-bottom: 2rem;
            font-size: 1.8rem;
            font-weight: 700;
        }

        .profile-picture-section h2 i {
            margin-right: 0.5rem;
            color: var(--accent-color);
        }

        .profile-picture-card {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
            background: var(--card-bg);
            border-radius: 16px;
            padding: 2rem;
            border: 1px solid var(--border-color);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        .current-picture, .upload-section {
            text-align: center;
        }

        .current-picture h3, .upload-section h3 {
            color: var(--text-color);
            margin-bottom: 1rem;
            font-size: 1.2rem;
            font-weight: 600;
        }

        .picture-preview {
            margin-bottom: 1rem;
        }

        .file-input-container {
            position: relative;
            margin-bottom: 1rem;
        }

        .file-input-container input[type="file"] {
            position: absolute;
            opacity: 0;
            width: 100%;
            height: 100%;
            cursor: pointer;
        }

        .file-input-label {
            display: inline-block;
            padding: 1rem 2rem;
            background: var(--accent-color);
            color: var(--bg-color);
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
            font-weight: 500;
            border: 2px solid var(--accent-color);
        }

        .file-input-label:hover {
            background: var(--hover-color);
            color: var(--card-bg);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }

        .file-input-label i {
            margin-right: 0.5rem;
        }

        .file-info {
            margin-bottom: 1.5rem;
        }

        .file-info p {
            color: var(--secondary-text-color);
            font-size: 0.9rem;
            margin: 0.25rem 0;
        }

        .upload-btn {
            background: linear-gradient(135deg, #22c55e, #16a34a);
            color: white;
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .upload-btn:hover {
            background: linear-gradient(135deg, #16a34a, #15803d);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(34, 197, 94, 0.3);
        }

        .upload-btn i {
            font-size: 1rem;
        }

        @media (max-width: 768px) {
            .profile-picture-card {
                grid-template-columns: 1fr;
                gap: 1.5rem;
                padding: 1.5rem;
            }
        }
    </style>
</head>
<body>
    <?php include 'components/sidebar_include.php'; ?>
    
    <div class="main-content">
        <div class="profile-container">
        <?php if($error): ?>
            <div class="error-message">
                <i class="fas fa-exclamation-circle"></i>
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>
        
        <?php if($success): ?>
            <div class="error-message" style="background-color: rgba(46, 204, 113, 0.1); color: var(--success-color);">
                <i class="fas fa-check-circle"></i>
                <?php echo htmlspecialchars($success); ?>
            </div>
        <?php endif; ?>

        <div class="profile-header">
            <h1><i class="fas fa-user-graduate"></i> <?php echo t('student.profile_header'); ?></h1>
            <p><?php echo t('student.profile_subtitle'); ?></p>
        </div>

        <?php if($student_info): ?>
            <div class="profile-info">
                <div class="info-card" style="grid-column: span 2; text-align: center;">
                    <div class="profile-photo-container" style="margin-bottom: 1rem;">
                        <?php 
                        $photoPath = $student_info['photo'] ?? 'assets/avatars/' . ($student_info['gender'] ?? 'male') . '-avatar.svg';
                        ?>
                        <img src="<?php echo htmlspecialchars($photoPath); ?>" 
                             alt="<?php echo htmlspecialchars($student_info['name']); ?>" 
                             style="width: 120px; height: 120px; border-radius: 50%; object-fit: cover; border: 4px solid var(--bg-color); box-shadow: 0 4px 15px rgba(0,0,0,0.2);">
                    </div>
                    <h3 style="margin: 0; color: var(--bg-color);"><?php echo htmlspecialchars($student_info['name']); ?></h3>
                    <p style="margin: 0.5rem 0 0 0; color: var(--bg-color); opacity: 0.8; font-weight: 500;"><?php echo htmlspecialchars($student_info['department']); ?></p>
                </div>
                
                <div class="info-card">
                    <i class="fas fa-envelope"></i>
                    <h3><?php echo t('student.email_address'); ?></h3>
                    <p><?php echo htmlspecialchars($student_info['email']); ?></p>
                </div>
                
                <div class="info-card">
                    <i class="fas fa-venus-mars"></i>
                    <h3><?php echo t('student.gender'); ?></h3>
                    <p><?php echo htmlspecialchars(ucfirst($student_info['gender'] ?? t('student.not_specified'))); ?></p>
                </div>
                
                <div class="info-card">
                    <i class="fas fa-id-card"></i>
                    <h3><?php echo t('student.student_id'); ?></h3>
                    <p><?php echo htmlspecialchars($student_info['student_id']); ?></p>
                </div>
                
                <div class="info-card">
                    <i class="fas fa-building"></i>
                    <h3><?php echo t('student.department'); ?></h3>
                    <p><?php echo htmlspecialchars($student_info['department']); ?></p>
                </div>
            </div>

            <!-- Profile Picture Update Section -->
            <div class="profile-picture-section">
                <h2>
                    <i class="fas fa-camera"></i>
                    Profile Picture
                </h2>
                <div class="profile-picture-card">
                    <div class="current-picture">
                        <h3>Current Picture</h3>
                        <div class="picture-preview">
                            <?php 
                            $studentGender = strtolower($student_info['gender'] ?? 'male');
                            $defaultAvatar = $studentGender === 'female' ? 'assets/avatars/female-avatar.svg' : 'assets/avatars/male-avatar.svg';
                            
                            if (!empty($student_info['photo']) && file_exists($student_info['photo'])) {
                                $photoPath = $student_info['photo'];
                                $isActualPhoto = true;
                            } else {
                                $photoPath = $defaultAvatar;
                                $isActualPhoto = false;
                            }
                            ?>
                            <img src="<?php echo htmlspecialchars($photoPath); ?>" 
                                 alt="Current Profile Picture" 
                                 style="width: 120px; height: 120px; border-radius: 50%; object-fit: cover; border: 3px solid var(--accent-color); box-shadow: 0 4px 12px rgba(0,0,0,0.15);">
                        </div>
                    </div>
                    
                    <div class="upload-section">
                        <h3>Upload New Picture</h3>
                        <form method="POST" enctype="multipart/form-data" class="photo-upload-form">
                            <input type="hidden" name="action" value="update_photo">
                            
                            <div class="file-input-container">
                                <input type="file" name="profile_photo" id="profile_photo" accept="image/*" required>
                                <label for="profile_photo" class="file-input-label">
                                    <i class="fas fa-cloud-upload-alt"></i>
                                    Choose Image
                                </label>
                            </div>
                            
                            <div class="file-info">
                                <p>Supported formats: JPG, JPEG, PNG, GIF</p>
                                <p>Maximum file size: 5MB</p>
                            </div>
                            
                            <button type="submit" class="upload-btn">
                                <i class="fas fa-upload"></i>
                                Update Picture
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <div class="error-message">
                <i class="fas fa-exclamation-circle"></i>
                <?php echo t('student.error_loading'); ?>
            </div>
        <?php endif; ?>

    </div>

    <?php include 'chatbot_widget.php'; ?>

    <script>
        // Mobile menu toggle function
        function toggleMobileMenu() {
            const navLinks = document.getElementById('navLinks');
            const toggle = document.querySelector('.mobile-menu-toggle');
            
            navLinks.classList.toggle('active');
            toggle.classList.toggle('active');
            
            // Animate hamburger menu
            const spans = toggle.querySelectorAll('span');
            if (toggle.classList.contains('active')) {
                spans[0].style.transform = 'rotate(45deg) translate(5px, 5px)';
                spans[1].style.opacity = '0';
                spans[2].style.transform = 'rotate(-45deg) translate(7px, -6px)';
            } else {
                spans[0].style.transform = 'none';
                spans[1].style.opacity = '1';
                spans[2].style.transform = 'none';
            }
        }

        // Close mobile menu when clicking on a link
        document.addEventListener('DOMContentLoaded', function() {
            const navLinks = document.querySelectorAll('.nav-links a');
            navLinks.forEach(link => {
                link.addEventListener('click', function() {
                    const navLinksContainer = document.getElementById('navLinks');
                    const toggle = document.querySelector('.mobile-menu-toggle');
                    
                    if (navLinksContainer.classList.contains('active')) {
                        toggleMobileMenu();
                    }
                });
            });

            // Close mobile menu when clicking outside
            document.addEventListener('click', function(event) {
                const navLinks = document.getElementById('navLinks');
                const toggle = document.querySelector('.mobile-menu-toggle');
                
                if (!navLinks.contains(event.target) && !toggle.contains(event.target)) {
                    if (navLinks.classList.contains('active')) {
                        toggleMobileMenu();
                    }
                }
            });
        });
    </script>

    <script>
        function confirmDeleteAccount(e){
            e.preventDefault();
            if(confirm('<?php echo t("student.delete_account_confirm"); ?>')){
                window.location.href = 'delete_account.php';
            }
        }
    </script>
    
        </div>
    </div>
</body>
</html>