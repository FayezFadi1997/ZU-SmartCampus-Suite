<?php
session_start();
require_once 'models/Doctor.php';
require_once __DIR__ . '/i18n.php';

// Restrict access: only logged-in users can view index
if (!isset($_SESSION['doctor_id']) && !isset($_SESSION['student_id'])) {
    header('Location: welcome.php');
    exit();
}

$doctor = new Doctor();
$doctors = $doctor->getAllDoctors();
?>
<!DOCTYPE html>
<html lang="<?php echo $_SESSION['lang'] ?? 'en'; ?>"<?php echo ($_SESSION['lang'] ?? 'en') === 'ar' ? ' dir="rtl"' : ''; ?>>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title><?php echo t('app.name'); ?> - <?php echo t('nav.dashboard'); ?></title>
    <link rel="icon" type="image/jpeg" href="assets/website icon/light mode.jpeg">
    <link rel="apple-touch-icon" href="assets/website icon/light mode.jpeg">
    <link rel="manifest" href="manifest.json">
    <meta name="theme-color" content="#0d6efd">
    <?php include __DIR__ . '/ui_toggles.php'; ?>
    
    <!-- Theme Manager - Load early to prevent flash -->
    <script src="assets/theme-manager.js"></script>
    <script>
        // Scroll effect for animated logo
        window.addEventListener('scroll', function() {
            const scrolled = window.pageYOffset;
            const logoElement = document.querySelector('.animated-logo-bg');
            
            if (scrolled > 100) {
                logoElement.classList.add('scrolled');
            } else {
                logoElement.classList.remove('scrolled');
            }
        });

        // Ensure video loads properly and add fallback
        document.addEventListener('DOMContentLoaded', function() {
            const video = document.querySelector('.animated-logo-bg video');
            const logoElement = document.querySelector('.animated-logo-bg');
            
            if (video) {
                // Set video properties to ensure proper playback
                video.muted = true;
                video.loop = true;
                video.autoplay = true;
                video.playsInline = true;
                
                // Try to play the video
                video.play().catch(function(error) {
                    console.log('Video autoplay failed:', error);
                    // Fallback: reduce opacity if video fails
                    logoElement.style.opacity = '0.4';
                });

                // Handle video load events
                video.addEventListener('loadeddata', function() {
                    console.log('Video loaded successfully');
                });

                video.addEventListener('error', function() {
                    console.log('Video failed to load');
                    // Hide video background if it fails to load
                    logoElement.style.display = 'none';
                });
            }
        });

        // Dropdown functionality - Global scope
        window.toggleDropdown = function(dropdownId) {
            console.log('toggleDropdown called with:', dropdownId);
            const dropdown = document.getElementById(dropdownId);
            if (!dropdown) {
                console.error('Dropdown element not found:', dropdownId);
                return;
            }
            
            const parentDropdown = dropdown.closest('.dropdown, .hero-dropdown');
            if (!parentDropdown) {
                console.error('Parent dropdown not found for:', dropdownId);
                return;
            }
            
            // Close all other dropdowns
            document.querySelectorAll('.dropdown-content.show').forEach(content => {
                if (content.id !== dropdownId) {
                    content.classList.remove('show');
                    content.closest('.dropdown, .hero-dropdown').classList.remove('active');
                }
            });
            
            // Toggle current dropdown
            dropdown.classList.toggle('show');
            parentDropdown.classList.toggle('active');
            console.log('Dropdown toggled. Show class:', dropdown.classList.contains('show'));
        };

        // Verify function is loaded
        console.log('Dropdown functionality loaded. Function available:', typeof window.toggleDropdown);

        // Close dropdown when clicking outside
        document.addEventListener('click', function(event) {
            if (!event.target.closest('.dropdown') && !event.target.closest('.hero-dropdown')) {
                document.querySelectorAll('.dropdown-content.show').forEach(content => {
                    content.classList.remove('show');
                    content.closest('.dropdown, .hero-dropdown').classList.remove('active');
                });
            }
        });

        // Close dropdown when pressing Escape
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                document.querySelectorAll('.dropdown-content.show').forEach(content => {
                    content.classList.remove('show');
                    content.closest('.dropdown, .hero-dropdown').classList.remove('active');
                });
            }
        });
    </script>
</head>
<body>
    <?php include 'components/universal_sidebar.php'; ?>
    
    <div class="main-content">
        <!-- Animated Logo Background -->
        <div class="animated-logo-bg">
            <video autoplay muted loop playsinline>
                <source src="ZU SmartCampus Suite animated logo.MP4" type="video/mp4">
            </video>
        </div>

    

    <section class="hero">
        <div class="hero-content">
            <div class="hero-icon">
                <img src="assets/website icon/light mode.jpeg" alt="ZU SmartCampus Suite" class="hero-logo-light">
                <img src="assets/website icon/dark mode.jpeg" alt="ZU SmartCampus Suite" class="hero-logo-dark">
            </div>
            <h1><?php echo t('app.name'); ?></h1>
            <p class="hero-subtitle"><?php echo t('hero.subtitle'); ?></p>
            <div class="hero-stats">
                <div class="stat-item">
                    <div class="stat-number"><?php echo count($doctors); ?></div>
                    <div class="stat-label"><?php echo t('hero.stats.available_lecturers'); ?></div>
                </div>
                <div class="stat-item">
                    <div class="stat-number"><?php echo count(array_filter($doctors, function($d) { return $d['status'] === 'online'; })); ?></div>
                    <div class="stat-label"><?php echo t('hero.stats.online_now'); ?></div>
                </div>
                <div class="stat-item">
                    <div class="stat-number">24/7</div>
                    <div class="stat-label"><?php echo t('hero.stats.support'); ?></div>
                </div>
            </div>
            <div class="hero-buttons">
                <a href="#lecturers" class="cta-button primary">
                    <i class="fas fa-chalkboard-teacher"></i> <?php echo t('lecturers.available'); ?>
                </a>
            </div>
        </div>
    </section>

    <section id="lecturers" class="lecturers">
        <h2><?php echo t('lecturers.available'); ?></h2>
        <div class="search-container">
            <div class="search-box">
                <i class="fas fa-search"></i>
                <input type="text" id="searchInput" placeholder="<?php echo t('lecturers.search_placeholder'); ?>">
            </div>
        </div>
        <div id="noResults" class="no-results" style="display: none;">
            <i class="fas fa-search"></i>
            <p><?php echo t('lecturers.no_results') ?? 'No lecturers found matching your search.'; ?></p>
        </div>
        <div class="lecturers-grid">
            <?php
            if (!empty($doctors)) {
                foreach($doctors as $doctor) {
                    $statusClass = $doctor['status'] == 'online' ? 'online' : 'offline';
                    $statusText = t('status.' . $doctor['status']);
                    ?>
                    <div class="lecturer-card <?php echo $statusClass; ?>">
                        <?php 
                            // Use uploaded photo if available, otherwise use default avatar based on gender
                            $photoPath = $doctor['photo'] ?? 'assets/avatars/' . (strtolower($doctor['gender'] ?? 'male')) . '-avatar.svg';
                        ?>
                        <div class="lecturer-photo" style="margin-bottom: 20px; text-align: center;">
                            <img src="<?php echo htmlspecialchars($photoPath); ?>" 
                                 alt="<?php echo htmlspecialchars($doctor['name']); ?>" 
                                 style="width: 80px; height: 80px; border-radius: 50%; object-fit: cover; border: 3px solid #5ee6b9; box-shadow: 0 4px 12px rgba(0,0,0,0.15);">
                        </div>
                        <h3><?php echo htmlspecialchars($doctor['name']); ?></h3>
                        <p><?php echo t('lecturers.office'); ?>: <?php echo htmlspecialchars($doctor['officeno']); ?></p>
                        <p><?php echo t('lecturers.specialization'); ?>: <?php echo htmlspecialchars($doctor['specialization']); ?></p>
                        <span class="status-indicator">
                            <span class="status-dot"></span> <?php echo $statusText; ?>
                        </span>
                        <?php if(isset($_SESSION['student_id'])): ?>
                            <div style="margin-top:10px; text-align:center;">
                                <a href="doctor_public_profile.php?doctor_id=<?php echo (int)$doctor['id']; ?>" class="cta-button" style="padding:.6rem 1rem; text-decoration:none;">
                                    <i class="fas fa-user"></i> <?php echo t('lecturers.view_profile'); ?>
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                    <?php
                }
            } else {
                echo "<p>" . t('lecturers.none_available') . "</p>";
            }
            ?>
        </div>
    </section>


    <style>
        /* === THEME: Blue & White (Light) / Black & Blue (Dark) === */
        :root {
            --accent-blue: #0d6efd;
            --accent-blue-hover: #0b5ed7;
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

        /* Apply theme to body */
        @import url('https://fonts.googleapis.com/css2?family=Cairo:wght@400;700;900&display=swap');

        body {
            font-family: 'Cairo', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: var(--bg);
            color: var(--text);
            min-height: 100vh;
            position: relative;
            overflow-x: hidden;
            -webkit-font-smoothing: antialiased;
            transition: background var(--transition-fast) ease, color var(--transition-fast) ease;
        }

        /* Header Integration with Page Background */
        .site-header {
            background: var(--surface);
            border-bottom: 1px solid var(--border-color);
            box-shadow: var(--card-shadow);
            backdrop-filter: blur(10px);
            position: relative;
            z-index: 1000;
            padding: 20px 0;
            margin: 0;
        }

        .site-nav {
            background: transparent;
            backdrop-filter: none;
            border: none;
            box-shadow: none;
        }

        .site-logo {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 8px 12px;
            background: var(--surface);
            border-radius: 15px;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            text-decoration: none;
            box-shadow: 0 4px 12px rgba(13,110,253,0.15);
            border: 2px solid var(--accent-blue);
            backdrop-filter: blur(8px);
            overflow: hidden;
            position: relative;
        }
        
        .site-logo::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.1), transparent);
            border-radius: 13px;
            opacity: 0;
            transition: opacity 0.3s ease;
        }
        
        .site-logo:hover::before {
            opacity: 1;
        }
        
        .site-logo:hover {
            transform: translateY(-2px) scale(1.02);
            background: var(--bg);
            box-shadow: 0 6px 18px rgba(13,110,253,0.25);
            text-decoration: none;
            border-color: var(--accent-blue);
        }
        
        .site-logo img {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            border: 3px solid #0d6efd;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            filter: drop-shadow(0 2px 4px rgba(0, 0, 0, 0.1));
            object-fit: cover;
            box-shadow: 0 0 0 1px rgba(13, 110, 253, 0.2);
        }
        
        .site-logo:hover img {
            filter: brightness(1.1) contrast(1.05) drop-shadow(0 3px 6px rgba(0, 0, 0, 0.15));
            transform: scale(1.05);
        }
        
        .logo-text {
            color: var(--text);
            font-weight: 600;
            font-size: 1.1rem;
            transition: all 0.3s ease;
        }
        
        .site-logo:hover .logo-text {
            color: var(--accent-blue);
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
        
        /* Navigation Links */
        .nav-links a {
            color: var(--text);
            transition: color var(--transition-fast) ease;
            font-weight: 600;
        }

        .nav-links a:hover {
            color: var(--accent-blue);
        }

        .preferences-btn {
            color: var(--text);
            transition: all var(--transition-fast) ease;
        }

        .preferences-btn:hover {
            background: var(--accent-blue);
            color: var(--button-text);
        }

        /* Override for welcome page - fullscreen initially */
        .animated-logo-bg {
            position: fixed;
            top: 0;
            left: 0;
            width: 100vw;
            height: 100vh;
            z-index: -1;
            opacity: 0.6;
            pointer-events: none;
            transition: opacity 0.6s ease-out, transform 0.6s ease-out;
        }
        
        .animated-logo-bg video {
            width: 100%;
            height: 100%;
            object-fit: cover;
            filter: brightness(0.3) contrast(1.8);
        }
        
        .animated-logo-bg.scrolled {
            opacity: 0.03;
            transform: scale(1.1);
        }

        /* Enhanced Hero Section Styles */
        .hero {
            background: var(--surface);
            padding: 100px 0;
            text-align: center;
            color: var(--text);
            position: relative;
            overflow: hidden;
            backdrop-filter: blur(2px);
            margin-top: 0;
            border-bottom: 1px solid var(--border-color);
        }

        .hero::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1000 100" fill="rgba(255,255,255,0.1)"><polygon points="1000,100 1000,0 0,100"/></svg>');
            background-size: cover;
            z-index: 1;
        }

        .hero-content {
            position: relative;
            z-index: 2;
            max-width: 800px;
            margin: 0 auto;
            padding: 0 20px;
        }

        .hero-icon {
            margin-bottom: 20px;
            animation: float 3s ease-in-out infinite;
            display: flex;
            justify-content: center;
            align-items: center;
        }
        
        .hero-icon img {
            width: 120px;
            height: 120px;
            border-radius: 25px;
            filter: drop-shadow(0 8px 16px rgba(0, 0, 0, 0.2));
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            object-fit: cover;
        }
        
        .hero-icon:hover img {
            transform: scale(1.05) rotate(2deg);
            filter: brightness(1.1) contrast(1.05) drop-shadow(0 12px 24px rgba(0, 0, 0, 0.3));
        }
        
        /* Theme-based hero logo visibility */
        .hero-logo-light {
            display: block;
        }

        .hero-logo-dark {
            display: none;
        }

        [data-theme="dark"] .hero-logo-light {
            display: none;
        }

        [data-theme="dark"] .hero-logo-dark {
            display: block;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-10px); }
        }

        .hero h1 {
            font-size: 3.5rem;
            font-weight: 700;
            margin-bottom: 20px;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
            color: var(--bg-color);
        }

        .hero-subtitle {
            font-size: 1.3rem;
            margin-bottom: 40px;
            opacity: 0.9;
            line-height: 1.6;
            color: var(--muted);
        }

        .hero-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 30px;
            margin: 40px 0;
            padding: 30px;
            background: #ffffff;
            border-radius: var(--radius);
            border: 1px solid var(--border-color);
            box-shadow: var(--card-shadow);
            transition: all var(--transition-fast) ease;
        }

        [data-theme="dark"] .hero-stats {
            background: var(--surface);
        }

        .stat-item {
            text-align: center;
        }

        .stat-number {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--accent-blue);
            margin-bottom: 8px;
        }

        .stat-label {
            font-size: 0.9rem;
            color: var(--muted);
            text-transform: uppercase;
            letter-spacing: 1px;
            font-weight: 500;
        }

        .hero-buttons {
            display: flex;
            gap: 20px;
            justify-content: center;
            flex-wrap: wrap;
            margin-top: 40px;
        }

        .cta-button {
            padding: 10px 24px;
            border-radius: 10px;
            text-decoration: none;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            transition: all var(--transition-fast) ease;
            cursor: pointer;
            border: none;
        }

        .cta-button.primary {
            background: var(--accent-blue);
            color: var(--button-text);
            box-shadow: 0 6px 16px rgba(13,110,253,0.18);
        }

        .cta-button.primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(13,110,253,0.25);
            background: var(--accent-blue);
        }

        .cta-button.secondary {
            background: transparent;
            color: var(--text);
            border: 1px solid var(--border-color);
        }

        .cta-button.secondary:hover {
            background: var(--surface);
            border-color: var(--accent-blue);
            color: var(--accent-blue);
            transform: translateY(-2px);
        }

        .cta-button:active {
            transform: translateY(1px);
        }

        /* CTA button inside lecturer cards */
        .lecturer-card .cta-button {
            background: var(--accent-blue);
            color: var(--button-text);
            box-shadow: 0 4px 12px rgba(13,110,253,0.15);
        }

        .lecturer-card .cta-button:hover {
            background: var(--accent-blue);
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(13,110,253,0.25);
        }

        .lecturer-card .cta-button i {
            color: var(--button-text);
        }

        /* Lecturers Section Enhancement */
        .lecturers {
            padding: 80px 20px;
            background: var(--bg);
            position: relative;
            z-index: 1;
        }

        .lecturers h2 {
            text-align: center;
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 50px;
            color: var(--text);
            position: relative;
        }

        .lecturers h2::after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 50%;
            transform: translateX(-50%);
            width: 60px;
            height: 4px;
            background: var(--accent-gradient);
            border-radius: 2px;
        }

        .lecturers-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 30px;
            max-width: 1200px;
            margin: 0 auto;
            padding: 40px 0;
        }

        /* Enhanced Lecturer Cards */
        .lecturers-grid .lecturer-card {
            background: var(--surface);
            padding: 32px;
            border-radius: var(--radius);
            text-align: center;
            transition: all var(--transition-fast) ease;
            box-shadow: var(--card-shadow);
            position: relative;
            overflow: hidden;
            border: 1px solid var(--border-color);
        }

        .lecturers-grid .lecturer-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 32px rgba(13,110,253,0.12);
            border-color: var(--accent-blue);
        }

        .lecturers-grid .lecturer-card h3 {
            font-size: 1.5rem;
            font-weight: 600;
            margin: 20px 0 15px;
            color: var(--text);
        }

        .lecturers-grid .lecturer-card p {
            color: var(--muted);
            margin: 8px 0;
            line-height: 1.6;
        }

        .lecturers-grid .lecturer-card .status-indicator {
            position: absolute;
            top: 15px;
            right: 15px;
            padding: 8px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .lecturers-grid .lecturer-card.online .status-indicator {
            background: linear-gradient(45deg, #2ecc71, #27ae60);
            color: white;
            box-shadow: 0 2px 8px rgba(46, 204, 113, 0.3);
        }

        .lecturers-grid .lecturer-card.offline .status-indicator {
            background: linear-gradient(45deg, #e74c3c, #c0392b);
            color: white;
            box-shadow: 0 2px 8px rgba(231, 76, 60, 0.3);
        }

        .lecturers-grid .lecturer-card .status-dot {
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

        /* Dropdown Menu Styles */
        .dropdown {
            position: relative;
            display: inline-block;
        }

        .dropdown-btn {
            background: rgba(255, 255, 255, 0.1);
            color: white;
            padding: 12px 20px;
            border: 2px solid rgba(255, 255, 255, 0.2);
            border-radius: 25px;
            cursor: pointer;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 10px;
            transition: all 0.3s ease;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-size: 0.9rem;
        }

        .dropdown-btn:hover {
            background: var(--accent-color);
            border-color: var(--accent-color);
            transform: translateY(-2px);
        }

        .dropdown-arrow {
            transition: transform 0.3s ease;
            font-size: 0.8rem;
        }

        .dropdown.active .dropdown-arrow {
            transform: rotate(180deg);
        }

        .dropdown-content {
            display: none;
            position: absolute;
            top: 100%;
            right: 0;
            background: var(--card-bg);
            backdrop-filter: blur(20px);
            min-width: 250px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.2);
            border-radius: 15px;
            z-index: 1000;
            border: 1px solid var(--border-color);
            overflow: hidden;
            margin-top: 10px;
            animation: dropdownSlideIn 0.3s ease;
        }

        @keyframes dropdownSlideIn {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .dropdown-content.show {
            display: block;
        }

        .dropdown-content a {
            color: var(--text);
            padding: 15px 20px;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 12px;
            transition: all var(--transition-fast) ease;
            font-weight: 500;
            border-bottom: 1px solid var(--border-color);
        }

        .dropdown-content a:last-child {
            border-bottom: none;
        }

        .dropdown-content a:hover,
        .nav-links .dropdown-content a:hover {
            background: var(--accent-blue);
            color: var(--button-text);
            transform: translateX(5px);
        }

        .dropdown-content a.logout-link:hover {
            background: #e74c3c;
            color: white;
        }

        .dropdown-content a i {
            width: 18px;
            text-align: center;
            font-size: 1rem;
        }

        .dropdown-divider {
            height: 1px;
            background: linear-gradient(90deg, transparent, rgba(0, 0, 0, 0.1), transparent);
            margin: 5px 0;
        }

        /* Hero Dropdown Styles */
        .hero-dropdown {
            position: relative;
            display: inline-block;
        }

        .hero-dropdown-content {
            right: auto;
            left: 0;
            background: rgba(255, 255, 255, 0.98);
            backdrop-filter: blur(25px);
            border: 1px solid rgba(94, 230, 185, 0.3);
        }

        .hero-dropdown-content a {
            color: #2c3e50;
            font-weight: 600;
        }

        .hero-dropdown-content a:hover {
            background: linear-gradient(45deg, #5ee6b9, #4ecdc4);
            color: white;
        }

        /* Mobile Responsiveness */
        @media (max-width: 768px) {
            .hero h1 {
                font-size: 2.5rem;
            }

            .hero-stats {
                grid-template-columns: 1fr;
                gap: 20px;
            }

            .hero-buttons {
                flex-direction: column;
                align-items: center;
            }

            .cta-button {
                width: 100%;
                max-width: 300px;
                justify-content: center;
            }

            .doctors-grid {
                grid-template-columns: 1fr;
                padding: 20px;
            }

            .dropdown-content {
                right: auto;
                left: 0;
                min-width: 200px;
            }

            .hero-dropdown-content {
                left: 50%;
                transform: translateX(-50%);
                min-width: 220px;
            }

            .dropdown-btn {
                padding: 10px 16px;
                font-size: 0.85rem;
            }

            .nav-links .dropdown {
                width: 100%;
            }

            .nav-links .dropdown-btn {
                width: 100%;
                justify-content: space-between;
                margin: 5px 0;
            }

            .nav-links .dropdown-content {
                position: static;
                box-shadow: none;
                border: none;
                background: rgba(255, 255, 255, 0.1);
                backdrop-filter: none;
                margin: 0;
                border-radius: 10px;
                margin-top: 5px;
            }

            .nav-links .dropdown-content a {
                color: white;
                padding: 12px 20px;
                border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            }

            /* Light Mode mobile hover colors (default) */
            .nav-links .dropdown-content a:hover {
                background: #213555 !important;
                color: #D8C4B6 !important;
            }

            /* Dark Mode mobile hover colors - reversed */
            [data-theme="dark"] .nav-links .dropdown-content a:hover {
                background: #D8C4B6 !important;
                color: #213555 !important;
            }
        }
        
        .search-container {
            margin: 1rem auto 2rem;
            width: 100%;
            max-width: 600px;
        }
        
        .search-box {
            position: relative;
            width: 100%;
        }
        
        .search-box input {
            width: 100%;
            padding: 12px 20px 12px 50px;
            border: 1px solid var(--border-color);
            border-radius: 10px;
            font-size: 1rem;
            background: var(--surface);
            color: var(--text);
            transition: all var(--transition-fast) ease;
            font-family: 'Cairo', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
        }
        
        .search-box input:focus {
            outline: none;
            border-color: var(--accent-blue);
            box-shadow: 0 0 0 3px rgba(13, 110, 253, 0.1);
            transform: translateY(-2px);
        }
        
        .search-box input::placeholder {
            color: var(--muted);
        }
        
        .search-box i {
            position: absolute;
            left: 18px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--accent-blue);
            font-size: 1.1rem;
        }

        .no-results {
            text-align: center;
            padding: 40px 20px;
            background: var(--surface);
            border-radius: var(--radius);
            border: 1px solid var(--border-color);
            margin: 20px auto;
            max-width: 500px;
        }

        .no-results i {
            font-size: 3rem;
            color: var(--muted);
            margin-bottom: 15px;
        }

        .no-results p {
            color: var(--muted);
            font-size: 1.1rem;
            margin: 0;
        }
        
        .user-info {
            margin-right: 1rem;
        }
        
        .logged-in-as {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            background-color: rgba(46, 204, 113, 0.1);
            color: var(--success-color);
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: 500;
        }
        
        .logged-in-as i {
            font-size: 1rem;
        }
        
        @media (max-width: 768px) {
            .user-info {
                margin: 0.5rem 0;
                width: 100%;
                text-align: center;
            }
            
            .logged-in-as {
                justify-content: center;
            }
        }
        
        .footer-bottom {
            text-align: center;
            padding: 1rem;
            background: rgba(0, 0, 0, 0.1);
            margin-top: 2rem;
        }
        
        .footer-bottom p {
            margin: 0.5rem 0;
            color: var(--text-color);
            font-size: 0.9rem;
        }
        
        .footer-bottom p:last-child {
            font-weight: 500;
            color: var(--primary-color);
        }
        
        .logo h1 {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 1.2rem;
            color: var(--primary-color);
        }
        
        .logo h1 i {
            font-size: 1.4rem;
        }
        
        .hero-content h1 {
            font-size: 2.5rem;
            margin-bottom: 1rem;
            font-weight: 700;
            text-shadow: none;
            color: var(--text);
        }
        
        .nav-link {
            color: var(--text-color);
            text-decoration: none;
            padding: 0.5rem 1rem;
            border-radius: 5px;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        /* Remove duplicate doctor card styles - using the ones above with CSS variables */
        .doctors-grid .doctor-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 14px 26px rgba(0,0,0,0.15);
        }
        .doctors-grid .doctor-card i.fas.fa-user-doctor {
            font-size: 3rem;
            margin-bottom: 20px;
            color: var(--accent-color);
        }
        .doctors-grid .doctor-card .status-indicator {
            position: absolute;
            top: 12px;
            inset-inline-end: 12px;
            padding: 6px 10px;
            border-radius: 20px;
            font-size: .85rem;
            background: rgba(0,0,0,.25);
            color: #fff;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .doctors-grid .doctor-card .status-indicator .status-dot {
            width: 10px; height: 10px; border-radius: 50%; display: inline-block;
            box-shadow: 0 0 0 3px rgba(0,0,0,.15);
        }
        .doctors-grid .doctor-card.online .status-indicator .status-dot { background: #22c55e; box-shadow: 0 0 0 3px rgba(34,197,94,.25); }
        .doctors-grid .doctor-card.offline .status-indicator .status-dot { background: #ef4444; box-shadow: 0 0 0 3px rgba(239,68,68,.25); }

        /* Header nav buttons - remove conflicting styles */
        
        .nav-link:hover {
            background: rgba(0, 0, 0, 0.05);
        }
        
        .logout-btn {
            color: #dc3545;
        }
        
        .logout-btn:hover {
            background: rgba(220, 53, 69, 0.1);
        }
        
        .nav-link i {
            font-size: 1.1rem;
        }

        /* Navigation Smart Switch Styles */
        .status-toggle-nav {
            margin: 0 1rem;
        }

        .nav-switch-container {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 10px;
            backdrop-filter: blur(10px);
        }

        /* Status indicator styles moved to sidebar component */

        /* Preferences Button Styles - Fixed Top Right */
        .preferences-toggle {
            position: fixed;
            top: 1.25rem;
            right: 1.25rem;
            z-index: 1001;
            margin: 0;
        }

        .preferences-btn {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            width: 48px;
            height: 48px;
            padding: 0;
            background: #ffffff;
            border: 1px solid rgba(0,0,0,0.08);
            border-radius: 8px;
            cursor: pointer;
            transition: all 180ms ease;
            box-shadow: 0 0 0 1px rgba(0,0,0,0.08), 0 2px 8px rgba(0, 0, 0, 0.1);
        }

        [data-theme="dark"] .preferences-btn {
            background: #000000;
            border-color: rgba(255,255,255,0.1);
            box-shadow: 0 0 0 1px rgba(255,255,255,0.1), 0 2px 8px rgba(0, 0, 0, 0.5);
        }

        .preferences-btn:hover {
            border-color: #0d6efd;
            transform: translateY(-2px);
            box-shadow: 0 0 0 1px #0d6efd, 0 4px 12px rgba(13, 110, 253, 0.2);
        }

        .preferences-btn img {
            transition: all 180ms ease;
            width: 24px;
            height: 24px;
            mix-blend-mode: multiply;
        }

        [data-theme="dark"] .preferences-btn img {
            mix-blend-mode: normal;
            filter: brightness(1.2) contrast(1.1);
        }

        .preferences-btn:hover img {
            transform: scale(1.05);
        }

        @keyframes rotate {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }

        .preferences-label {
            display: none; /* Hidden since we're using icon only */
        }

        /* RTL Support for Arabic */
        body[dir="rtl"] {
            direction: rtl;
            text-align: right;
        }

        body[dir="rtl"] .nav-links {
            flex-direction: row-reverse;
        }

        body[dir="rtl"] .hero-content {
            text-align: right;
        }

        body[dir="rtl"] .doctors-grid {
            direction: rtl;
        }

        body[dir="rtl"] .search-box input {
            text-align: right;
            padding: 0.8rem 2.5rem 0.8rem 1rem;
        }

        body[dir="rtl"] .search-box i {
            left: auto;
            right: 1rem;
        }

        /* Preferences Modal Styles */
        .preferences-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.4);
            backdrop-filter: blur(8px);
            z-index: 10000;
            animation: fadeIn 180ms ease;
        }

        .preferences-modal.show {
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .preferences-content {
            background: #ffffff;
            border-radius: 12px;
            padding: 2rem;
            max-width: 520px;
            width: 90%;
            max-height: 80vh;
            overflow-y: auto;
            box-shadow: 0 0 0 1px rgba(0,0,0,0.08), 0 4px 12px rgba(0, 0, 0, 0.1);
            animation: slideUp 180ms ease;
            position: relative;
            font-family: 'Cairo', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        }

        [data-theme="dark"] .preferences-content {
            background: #000000;
            box-shadow: 0 0 0 1px rgba(255,255,255,0.1), 0 4px 12px rgba(0, 0, 0, 0.5);
        }
        
        .preferences-content::-webkit-scrollbar {
            width: 6px;
        }
        
        .preferences-content::-webkit-scrollbar-track {
            background: transparent;
        }
        
        .preferences-content::-webkit-scrollbar-thumb {
            background: rgba(0, 0, 0, 0.2);
            border-radius: 3px;
            transition: all 180ms ease;
        }
        
        .preferences-content::-webkit-scrollbar-thumb:hover {
            background: rgba(0, 0, 0, 0.4);
        }

        [data-theme="dark"] .preferences-content::-webkit-scrollbar-thumb {
            background: rgba(255, 255, 255, 0.2);
        }

        [data-theme="dark"] .preferences-content::-webkit-scrollbar-thumb:hover {
            background: rgba(255, 255, 255, 0.4);
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        @keyframes slideUp {
            from { transform: translateY(30px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }

        .preferences-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid rgba(0,0,0,0.08);
        }

        [data-theme="dark"] .preferences-header {
            border-bottom-color: rgba(255,255,255,0.1);
        }

        .preferences-title {
            font-size: 1.5rem;
            font-weight: 700;
            color: #0b1220;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            margin: 0;
            letter-spacing: -0.01em;
        }

        [data-theme="dark"] .preferences-title {
            color: #e6f0ff;
        }
        
        .preferences-title img {
            transition: all 180ms ease;
            mix-blend-mode: multiply;
        }

        [data-theme="dark"] .preferences-title img {
            mix-blend-mode: normal;
            filter: brightness(1.2) contrast(1.1);
        }

        .preferences-title:hover img {
            transform: scale(1.05);
        }

        .preferences-close {
            background: transparent;
            border: 1px solid rgba(0,0,0,0.08);
            font-size: 1.125rem;
            color: #586069;
            cursor: pointer;
            padding: 0;
            border-radius: 6px;
            transition: all 180ms ease;
            display: flex;
            align-items: center;
            justify-content: center;
            width: 36px;
            height: 36px;
        }

        [data-theme="dark"] .preferences-close {
            border-color: rgba(255,255,255,0.1);
            color: #9aa7bd;
        }

        .preferences-close:hover {
            background: rgba(220, 38, 38, 0.05);
            color: #dc2626;
            border-color: #dc2626;
            transform: translateY(-2px);
        }

        .preference-section {
            margin-bottom: 2rem;
        }

        .preference-section h3 {
            font-size: 0.875rem;
            font-weight: 600;
            color: #586069;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        [data-theme="dark"] .preference-section h3 {
            color: #9aa7bd;
        }
        
        .preference-section h3 i {
            font-size: 1rem;
            color: #0d6efd;
        }

        .preference-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem;
            background: rgba(13, 110, 253, 0.02);
            border-radius: 8px;
            margin-bottom: 0.75rem;
            border: 1px solid rgba(0,0,0,0.08);
            transition: all 180ms ease;
        }

        [data-theme="dark"] .preference-item {
            background: rgba(13, 110, 253, 0.05);
            border-color: rgba(255,255,255,0.1);
        }
        
        .preference-item:hover {
            background: rgba(13, 110, 253, 0.05);
            border-color: #0d6efd;
            transform: translateY(-1px);
        }

        [data-theme="dark"] .preference-item:hover {
            background: rgba(13, 110, 253, 0.1);
        }

        .preference-info {
            flex: 1;
        }

        .preference-label {
            font-weight: 600;
            color: #0b1220;
            margin-bottom: 0.25rem;
            font-size: 0.9375rem;
        }

        [data-theme="dark"] .preference-label {
            color: #e6f0ff;
        }

        .preference-description {
            font-size: 0.8125rem;
            color: #586069;
        }

        [data-theme="dark"] .preference-description {
            color: #9aa7bd;
        }

        .preference-control {
            margin-left: 1rem;
        }

        /* Language Selector */
        .language-selector {
            display: flex;
            background: rgba(0, 0, 0, 0.02);
            border-radius: 8px;
            padding: 0.25rem;
            border: 1px solid rgba(0,0,0,0.08);
            gap: 0.25rem;
        }

        [data-theme="dark"] .language-selector {
            background: rgba(255, 255, 255, 0.05);
            border-color: rgba(255,255,255,0.1);
        }

        .language-option {
            padding: 0.5rem 1rem;
            border-radius: 6px;
            cursor: pointer;
            transition: all 180ms ease;
            font-weight: 500;
            font-size: 0.875rem;
            color: #586069;
        }

        [data-theme="dark"] .language-option {
            color: #9aa7bd;
        }

        .language-option.active {
            background: #0d6efd;
            color: #ffffff;
        }

        .language-option:not(.active):hover {
            background: rgba(13, 110, 253, 0.1);
            color: #0d6efd;
        }

        /* Beautiful Dark/Light Mode Switch */
        .theme-switch {
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
            width: 100px;
            height: 45px;
            border-radius: 30px;
            cursor: pointer;
            transition: all 0.5s ease;
            background: linear-gradient(to bottom, #73bbff, #a2d1fd);
        }

        .theme-switch::before {
            content: '';
            position: absolute;
            width: 100%;
            height: 100%;
            border-radius: 30px;
            opacity: 0;
            background: linear-gradient(to top, #2b3347, #181d27);
            transition: all 0.5s ease;
        }

        [data-theme="dark"] .theme-switch::before {
            opacity: 1;
        }

        .theme-switch .switch-border {
            position: absolute;
            top: -2px;
            left: -2px;
            width: calc(100% + 4px);
            height: calc(100% + 4px);
            border-radius: 30px;
            background: linear-gradient(to bottom, #a2d1fd, #cde7ff);
            z-index: -1;
            transition: all 0.5s ease;
        }

        .theme-switch .switch-border::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            border-radius: 30px;
            background: linear-gradient(to bottom, #000000, #6c7384);
            opacity: 0;
            transition: all 0.5s ease;
        }

        [data-theme="dark"] .theme-switch .switch-border::after {
            opacity: 1;
        }

        .theme-switch input {
            display: none;
        }

        .sunmoon {
            position: absolute;
            width: 38px;
            height: 38px;
            border-radius: 50%;
            transition: all 0.5s ease;
            left: 3px;
            top: 50%;
            transform: translateY(-50%);
            z-index: 1;
            background-color: #FFC187;
            box-shadow: 0px 0px 8px 0px #FFC187, 0px 0px 15px 0px #ffc18768, -2px -2px 4px 0px #ffab5c inset;
        }

        [data-theme="dark"] .sunmoon {
            left: calc(100% - 38px - 3px);
            background-color: #dee5f3;
            box-shadow: 0px 0px 35px 0px #dee5f3;
            transform: translateY(-50%);
        }

        .darkside {
            position: absolute;
            top: 2px;
            left: 2px;
            width: 75%;
            height: 75%;
            border-radius: 50%;
            background-color: #FFC187;
            transition: all 0.5s ease;
        }

        [data-theme="dark"] .darkside {
            background-color: #565c6b;
        }

        .switch-clouds {
            border-radius: 30px;
            position: relative;
            height: 100%;
            width: 100%;
            overflow: hidden;
        }

        /* Dark theme body styles */
        body {
            transition: background 0.5s ease, color 0.5s ease;
        }
        
        body.dark {
            background: linear-gradient(135deg, #2c3e50 0%, #34495e 100%);
            color: #ecf0f1;
        }


        /* Mobile Preferences */
        @media (max-width: 768px) {
            .preferences-toggle {
                top: 1rem;
                right: 1rem;
            }

            .preferences-btn {
                width: 44px;
                height: 44px;
            }

            .preferences-content {
                padding: 1.5rem;
                margin: 1rem;
            }

            .preference-item {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
            }

            .preference-control {
                margin-left: 0;
                width: 100%;
            }

            .language-selector {
                width: 100%;
                justify-content: center;
            }
        }

        /* Notification Animations */
        @keyframes slideInRight {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }

        @keyframes slideOutRight {
            from {
                transform: translateX(0);
                opacity: 1;
            }
            to {
                transform: translateX(100%);
                opacity: 0;
            }
        }

        /* Mobile Optimization */
        @media (max-width: 768px) {
            body {
                -webkit-overflow-scrolling: touch;
                -webkit-tap-highlight-color: transparent;
            }

            .container {
                padding: 0 0.5rem;
                margin: 1rem auto;
            }

            .site-header {
                padding: 15px 0;
            }

            .header-content {
                padding: 0 1rem;
                flex-direction: column;
                gap: 0.8rem;
                text-align: center;
            }

            .site-logo {
                font-size: 1.2rem;
            }

            .nav-links {
                flex-direction: column;
                gap: 0.5rem;
                width: 100%;
            }

            .user-info {
                text-align: center;
            }

            .logged-in-as {
                font-size: 0.9rem;
            }

            .status-toggle-nav {
                justify-content: center;
            }

            .hero {
                padding: 2rem 0;
                text-align: center;
            }

            .hero h1 {
                font-size: 2rem;
                margin-bottom: 1rem;
            }

            .hero-subtitle {
                font-size: 1rem;
                margin-bottom: 1.5rem;
            }

            .hero-stats {
                flex-direction: column;
                gap: 1rem;
                margin-bottom: 2rem;
            }

            .stat-item {
                padding: 1rem;
            }

            .stat-number {
                font-size: 1.8rem;
            }

            .hero-buttons {
                flex-direction: column;
                gap: 0.8rem;
                align-items: center;
            }

            .cta-button {
                width: 100%;
                max-width: 280px;
                justify-content: center;
                padding: 1rem 1.5rem;
                font-size: 1rem;
            }

            .lecturers {
                padding: 2rem 0;
            }

            .lecturers h2 {
                font-size: 1.8rem;
                margin-bottom: 1.5rem;
            }

            .search-container {
                margin-bottom: 1.5rem;
            }

            .search-box {
                max-width: none;
            }

            .search-box input {
                font-size: 16px; /* Prevents zoom on iOS */
                padding: 0.8rem 1rem;
            }

            .lecturers-grid {
                grid-template-columns: 1fr;
                gap: 1rem;
            }

            .lecturer-card {
                padding: 1.5rem;
                text-align: center;
            }

            .lecturer-card h3 {
                font-size: 1.1rem;
                margin-bottom: 0.8rem;
            }

            .lecturer-card p {
                font-size: 0.9rem;
                margin-bottom: 0.5rem;
            }

            .status-indicator {
                font-size: 0.85rem;
                margin-bottom: 1rem;
            }

            .lecturer-photo img {
                width: 70px !important;
                height: 70px !important;
            }

            /* Preferences Modal Mobile */
            .preferences-modal {
                padding: 1rem;
            }

            .preferences-content {
                width: 95%;
                max-width: none;
                margin: 1rem auto;
                padding: 1.5rem;
                max-height: 85vh;
            }

            .preferences-header {
                margin-bottom: 1.25rem;
            }

            .preferences-title {
                font-size: 1.25rem;
            }

            .preferences-close {
                width: 36px;
                height: 36px;
            }

            .preference-item {
                flex-direction: column;
                gap: 1rem;
                align-items: stretch;
            }

            .preference-info {
                text-align: center;
            }

            .preference-control {
                justify-content: center;
            }

            .language-selector {
                width: 100%;
                max-width: 280px;
            }

            .language-option {
                padding: 0.8rem 1rem;
                font-size: 0.95rem;
            }

            .theme-switch {
                transform: scale(0.9);
            }
        }

        /* Extra small screens */
        @media (max-width: 480px) {
            .container {
                padding: 0 0.25rem;
            }

            .hero h1 {
                font-size: 1.8rem;
            }

            .hero-subtitle {
                font-size: 0.95rem;
            }

            .stat-number {
                font-size: 1.6rem;
            }

            .lecturers h2 {
                font-size: 1.6rem;
            }

            .lecturer-card {
                padding: 1.2rem;
            }

            .preferences-content {
                padding: 1rem;
                margin: 1rem auto;
            }

            .preferences-title {
                font-size: 1.125rem;
            }
        }
    </style>

    <script>
        // Add smooth scrolling for navigation links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                document.querySelector(this.getAttribute('href')).scrollIntoView({
                    behavior: 'smooth'
                });
            });
        });

        // Search functionality
        document.getElementById('searchInput').addEventListener('input', function(e) {
            const searchTerm = e.target.value.toLowerCase();
            const lecturerCards = document.querySelectorAll('.lecturer-card');
            const noResults = document.getElementById('noResults');
            let visibleCount = 0;
            
            lecturerCards.forEach(card => {
                const name = card.querySelector('h3').textContent.toLowerCase();
                const paragraphs = card.querySelectorAll('p');
                let officeNo = '';
                let specialization = '';
                
                paragraphs.forEach(p => {
                    const text = p.textContent.toLowerCase();
                    if (text.includes('office') || text.includes('مكتب')) {
                        officeNo = text;
                    }
                    if (text.includes('specialization') || text.includes('تخصص')) {
                        specialization = text;
                    }
                });
                
                const searchableContent = name + ' ' + officeNo + ' ' + specialization;
                
                if (searchableContent.includes(searchTerm)) {
                    card.style.display = '';
                    visibleCount++;
                } else {
                    card.style.display = 'none';
                }
            });

            // Show/hide no results message
            if (visibleCount === 0 && searchTerm.length > 0) {
                noResults.style.display = 'block';
            } else {
                noResults.style.display = 'none';
            }
        });

        // Status indicator is now display-only, no JavaScript needed for toggle functionality

        // Preferences functions - Removed as per user request


        function changeLanguage(lang) {
            // Use the URL-based language change system that already works
            window.location.href = '?lang=' + lang;
        }

        function toggleTheme() {
            // Use the URL-based theme toggle system that already works
            window.location.href = '?toggle_theme=1';
        }

        // Initialize theme on page load and add event listeners
        document.addEventListener('DOMContentLoaded', function() {
            const themeToggle = document.getElementById('themeToggle');
            
            // Theme manager will handle initialization automatically
            // Just ensure compatibility with existing body.dark class system
            const currentTheme = document.documentElement.getAttribute('data-theme') || 'light';
            document.body.classList.toggle('dark', currentTheme === 'dark');
            
            // Update toggle state if theme manager set it
            if (themeToggle && currentTheme === 'dark') {
                themeToggle.checked = true;
            }
        });

        function showNotification(message, type = 'info') {
            const notification = document.createElement('div');
            notification.className = `notification ${type}`;
            notification.style.cssText = `
                position: fixed;
                top: 20px;
                right: 20px;
                padding: 1rem 1.5rem;
                border-radius: 10px;
                color: white;
                font-weight: 600;
                z-index: 10001;
                animation: slideInRight 0.3s ease;
                max-width: 300px;
            `;
            
            if (type === 'success') {
                notification.style.background = 'linear-gradient(45deg, #2ecc71, #27ae60)';
            } else if (type === 'error') {
                notification.style.background = 'linear-gradient(45deg, #e74c3c, #c0392b)';
            } else {
                notification.style.background = 'linear-gradient(45deg, #3498db, #2980b9)';
            }
            
            notification.textContent = message;
            document.body.appendChild(notification);
            
            setTimeout(() => {
                notification.style.animation = 'slideOutRight 0.3s ease';
                setTimeout(() => {
                    if (notification.parentNode) {
                        notification.parentNode.removeChild(notification);
                    }
                }, 300);
            }, 3000);
        }



        // Additional preference functions
        function toggleStatusNotifications() {
            const toggle = document.getElementById('statusNotifications');
            const enabled = toggle.checked;
            
            fetch('save_preferences.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    status_notifications: enabled
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification(`Status notifications ${enabled ? 'enabled' : 'disabled'}!`, 'success');
                }
            })
            .catch(error => {
                console.error('Error saving notification preference:', error);
                showNotification('Failed to save notification preference', 'error');
            });
        }

        function toggleAutoSchedule() {
            const toggle = document.getElementById('autoSchedule');
            const enabled = toggle.checked;
            
            fetch('save_preferences.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    auto_schedule: enabled
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification(data.message, 'success');
                } else {
                    // Revert toggle on failure
                    toggle.checked = !enabled;
                    showNotification(data.message || 'Failed to update auto-schedule', 'error');
                }
            })
            .catch(error => {
                // Revert toggle on error
                toggle.checked = !enabled;
                console.error('Error saving auto-schedule preference:', error);
                showNotification('Failed to save auto-schedule preference', 'error');
            });
        }

        function toggleProfileVisibility() {
            const toggle = document.getElementById('profileVisibility');
            const enabled = toggle.checked;
            
            fetch('save_preferences.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    profile_visibility: enabled
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification(`Profile ${enabled ? 'visible' : 'hidden'} to students!`, 'success');
                }
            })
            .catch(error => {
                console.error('Error saving profile visibility:', error);
                showNotification('Failed to save profile visibility', 'error');
            });
        }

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
        function sendRequestIndex(doctorId){
            const fd = new FormData();
            fd.append('action','request');
            fd.append('doctor_id', doctorId);
            fetch('chat_api.php', { method:'POST', body: fd })
                .then(r=>r.json()).then(res=>{
                    if(res.success){
                        alert('Request sent successfully!');
                    } else if (res.existing_chat) {
                        // Already have an active chat
                        if (confirm('You already have an active chat with this doctor. Would you like to open it?')) {
                            window.location.href = 'chat.php?request_id=' + res.request_id;
                        }
                    } else if (res.existing_pending) {
                        // Already have a pending request
                        alert('You already have a pending request with this doctor. Please wait for their response.');
                    } else {
                        alert(res.message || 'Request failed');
                    }
                });
        }
        function openIfAcceptedIndex(doctorId){
            fetch('chat_api.php?action=check_accepted&doctor_id='+doctorId)
              .then(r=>r.json()).then(res=>{
                if(res.success && res.accepted){
                    window.location.href = 'chat.php?request_id=' + res.request_id;
                } else {
                    alert('Not accepted yet.');
                }
              });
        }
    </script>
</div>



    <?php 
    // Include chatbot widget with error handling
    if (file_exists('chatbot_widget.php')) {
        include 'chatbot_widget.php'; 
    } else {
        echo '<div style="position: fixed; bottom: 20px; right: 20px; z-index: 10002; background: red; color: white; padding: 10px; border-radius: 10px;">Chatbot widget file missing!</div>';
    }
    ?>
    
    <style>
        /* Ensure chatbot widget is visible with higher z-index */
        .chatbot-widget {
            z-index: 10002 !important;
            position: fixed !important;
            bottom: 20px !important;
            right: 20px !important;
            display: block !important;
            visibility: visible !important;
        }
        
        .chatbot-toggle {
            animation: pulse-glow 2s infinite;
            display: flex !important;
            visibility: visible !important;
        }
        
        @keyframes pulse-glow {
            0% {
                box-shadow: 0 4px 20px rgba(52, 152, 219, 0.3);
            }
            50% {
                box-shadow: 0 6px 30px rgba(52, 152, 219, 0.6);
            }
            100% {
                box-shadow: 0 4px 20px rgba(52, 152, 219, 0.3);
            }
        }
        
        /* AI Assistant Welcome Tooltip */
        .ai-welcome-tooltip {
            position: fixed;
            bottom: 90px;
            right: 20px;
            background: linear-gradient(145deg, #45b7d1, #4ecdc4);
            color: white;
            padding: 12px 16px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: 500;
            box-shadow: 0 4px 20px rgba(52, 152, 219, 0.3);
            z-index: 10001;
            opacity: 0;
            transform: translateY(10px);
            transition: all 0.3s ease;
            max-width: 250px;
            text-align: center;
        }
        
        .ai-welcome-tooltip.show {
            opacity: 1;
            transform: translateY(0);
        }
        
        .ai-welcome-tooltip::after {
            content: '';
            position: absolute;
            bottom: -8px;
            right: 20px;
            width: 0;
            height: 0;
            border-left: 8px solid transparent;
            border-right: 8px solid transparent;
            border-top: 8px solid #4ecdc4;
        }
    </style>
    
    <script>
        // Debug chatbot widget visibility
        document.addEventListener('DOMContentLoaded', function() {
            console.log('ZU SmartCampus: Checking chatbot widget...');
            
            // Check if chatbot widget exists
            const chatbotWidget = document.querySelector('.chatbot-widget');
            const chatbotToggle = document.getElementById('chatbot-toggle');
            
            if (chatbotWidget) {
                console.log('✅ Chatbot widget found:', chatbotWidget);
                console.log('Widget styles:', window.getComputedStyle(chatbotWidget));
            } else {
                console.error('❌ Chatbot widget not found!');
            }
            
            if (chatbotToggle) {
                console.log('✅ Chatbot toggle found:', chatbotToggle);
                console.log('Toggle styles:', window.getComputedStyle(chatbotToggle));
            } else {
                console.error('❌ Chatbot toggle not found!');
            }
            
            // Force show chatbot widget
            setTimeout(function() {
                if (chatbotWidget) {
                    chatbotWidget.style.display = 'block';
                    chatbotWidget.style.visibility = 'visible';
                    chatbotWidget.style.zIndex = '10002';
                    chatbotWidget.style.position = 'fixed';
                    chatbotWidget.style.bottom = '20px';
                    chatbotWidget.style.right = '20px';
                    console.log('🔧 Chatbot widget styles forced');
                } else {
                    // Create manual chatbot widget if not found
                    console.log('🔧 Creating manual chatbot widget...');
                    createManualChatbot();
                }
            }, 1000);
        });

        // Manual chatbot creation function
        function createManualChatbot() {
            const chatbotHTML = `
                <div class="chatbot-widget" style="position: fixed; bottom: 20px; right: 20px; z-index: 10002; font-family: 'Poppins', sans-serif;">
                    <div id="chatbot-toggle" class="chatbot-toggle" style="width: 60px; height: 60px; background: linear-gradient(145deg, #45b7d1, #4ecdc4); border-radius: 50%; display: flex; align-items: center; justify-content: center; cursor: pointer; box-shadow: 0 4px 20px rgba(52, 152, 219, 0.3); transition: all 0.3s ease; position: relative; animation: chatbot-bounce 3s infinite;">
                        <i class="fas fa-robot" style="color: white; font-size: 24px;"></i>
                        <span class="chatbot-badge" style="position: absolute; top: -5px; right: -5px; background: #e74c3c; color: white; border-radius: 10px; padding: 2px 6px; font-size: 10px; font-weight: 600;">AI</span>
                    </div>
                    <div id="chatbot-container" class="chatbot-container" style="position: absolute; bottom: 80px; right: 0; width: 350px; height: 500px; background: rgba(255, 255, 255, 0.95); border-radius: 15px; box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1); display: none; flex-direction: column; overflow: hidden; border: 1px solid rgba(255, 255, 255, 0.2);">
                        <div class="chatbot-header" style="background: linear-gradient(145deg, #45b7d1, #4ecdc4); color: white; padding: 1rem; display: flex; justify-content: space-between; align-items: center;">
                            <div class="chatbot-title" style="display: flex; align-items: center; gap: 10px;">
                                <i class="fas fa-robot"></i>
                                <span>ZU SmartCampus Assistant</span>
                            </div>
                            <button id="chatbot-minimize" class="chatbot-minimize" style="background: none; border: none; color: white; cursor: pointer; padding: 5px; border-radius: 5px; transition: background 0.3s ease;">
                                <i class="fas fa-minus"></i>
                            </button>
                        </div>
                        <div class="chatbot-messages" id="chatbot-messages" style="flex: 1; padding: 1rem; overflow-y: auto; background: #f8f9fa; display: flex; flex-direction: column; gap: 15px;">
                            <div class="chatbot-message bot-message" style="display: flex; gap: 10px; max-width: 85%;">
                                <div class="message-avatar" style="width: 35px; height: 35px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 14px; flex-shrink: 0; background: linear-gradient(145deg, #45b7d1, #4ecdc4); color: white;">
                                    <i class="fas fa-robot"></i>
                                </div>
                                <div class="message-content" style="background: #f8f9fa; padding: 12px 15px; border-radius: 15px; position: relative;">
                                    <p style="margin: 0; line-height: 1.4; font-size: 14px;">🎓 Hello! I'm your ZU SmartCampus AI Assistant. I can help you with platform features, academic questions, and general assistance. What would you like to know?</p>
                                    <span class="message-time" style="font-size: 11px; opacity: 0.7; margin-top: 5px; display: block;">${new Date().toLocaleTimeString('en-US', {hour: 'numeric', minute: '2-digit', hour12: true})}</span>
                                </div>
                            </div>
                        </div>
                        <div class="chatbot-input-container" style="padding: 1rem; background: rgba(255, 255, 255, 0.95); border-top: 1px solid rgba(255, 255, 255, 0.2);">
                            <div class="chatbot-input-wrapper" style="display: flex; gap: 10px; align-items: center;">
                                <input type="text" id="chatbot-input" placeholder="Ask me anything about ZU SmartCampus..." maxlength="500" style="flex: 1; padding: 1rem; border: 1px solid rgba(255, 255, 255, 0.2); border-radius: 25px; outline: none; font-size: 0.9rem; background: rgba(255, 255, 255, 0.9); color: #2d3748; transition: border-color 0.3s ease;">
                                <button id="chatbot-send" class="chatbot-send" style="width: 45px; height: 45px; background: linear-gradient(145deg, #45b7d1, #4ecdc4); border: none; border-radius: 50%; color: white; cursor: pointer; display: flex; align-items: center; justify-content: center; transition: all 0.3s ease;">
                                    <i class="fas fa-paper-plane"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            `;
            
            document.body.insertAdjacentHTML('beforeend', chatbotHTML);
            
            // Add event listeners
            const toggle = document.getElementById('chatbot-toggle');
            const container = document.getElementById('chatbot-container');
            const minimize = document.getElementById('chatbot-minimize');
            const input = document.getElementById('chatbot-input');
            const send = document.getElementById('chatbot-send');
            
            if (toggle && container) {
                toggle.addEventListener('click', function() {
                    container.style.display = container.style.display === 'flex' ? 'none' : 'flex';
                    if (container.style.display === 'flex') {
                        input.focus();
                    }
                });
            }
            
            if (minimize && container) {
                minimize.addEventListener('click', function() {
                    container.style.display = 'none';
                });
            }
            
            if (send && input) {
                send.addEventListener('click', sendChatbotMessage);
                input.addEventListener('keypress', function(e) {
                    if (e.key === 'Enter') {
                        sendChatbotMessage();
                    }
                });
            }
            
            console.log('✅ Manual chatbot widget created successfully!');
        }

        function sendChatbotMessage() {
            const input = document.getElementById('chatbot-input');
            const messages = document.getElementById('chatbot-messages');
            const message = input.value.trim();
            
            if (!message) return;
            
            // Add user message
            const userMessageHTML = `
                <div class="chatbot-message user-message" style="align-self: flex-end; flex-direction: row-reverse; display: flex; gap: 10px; max-width: 85%;">
                    <div class="message-avatar" style="width: 35px; height: 35px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 14px; flex-shrink: 0; background: linear-gradient(145deg, #45b7d1, #4ecdc4); color: white;">
                        <i class="fas fa-user"></i>
                    </div>
                    <div class="message-content" style="background: linear-gradient(145deg, #45b7d1, #4ecdc4); color: white; border: none; margin-left: auto; padding: 12px 15px; border-radius: 15px; position: relative;">
                        <p style="margin: 0; line-height: 1.4; font-size: 14px;">${message}</p>
                        <span class="message-time" style="font-size: 11px; opacity: 0.7; margin-top: 5px; display: block;">${new Date().toLocaleTimeString('en-US', {hour: 'numeric', minute: '2-digit', hour12: true})}</span>
                    </div>
                </div>
            `;
            
            messages.insertAdjacentHTML('beforeend', userMessageHTML);
            input.value = '';
            messages.scrollTop = messages.scrollHeight;
            
            // Send to API
            fetch('chatbot_api.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    message: message
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Check if response contains navigation command
                    const navigationMatch = data.response.match(/\*\*\[NAVIGATE:([^\]]+)\]\*\*/);
                    
                    const botMessageHTML = `
                        <div class="chatbot-message bot-message" style="display: flex; gap: 10px; max-width: 85%;">
                            <div class="message-avatar" style="width: 35px; height: 35px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 14px; flex-shrink: 0; background: linear-gradient(145deg, #45b7d1, #4ecdc4); color: white;">
                                <i class="fas fa-robot"></i>
                            </div>
                            <div class="message-content" style="background: #f8f9fa; padding: 12px 15px; border-radius: 15px; position: relative;">
                                <p style="margin: 0; line-height: 1.4; font-size: 14px;">${data.response.replace(/\*\*\[NAVIGATE:[^\]]+\]\*\*/, '').replace(/\n/g, '<br>')}</p>
                                <span class="message-time" style="font-size: 11px; opacity: 0.7; margin-top: 5px; display: block;">${new Date().toLocaleTimeString('en-US', {hour: 'numeric', minute: '2-digit', hour12: true})}</span>
                            </div>
                        </div>
                    `;
                    messages.insertAdjacentHTML('beforeend', botMessageHTML);
                    
                    // Handle navigation if present
                    if (navigationMatch) {
                        const targetPage = navigationMatch[1];
                        setTimeout(() => {
                            window.location.href = targetPage;
                        }, 2000); // 2 second delay to let user read the message
                    }
                } else {
                    const errorMessageHTML = `
                        <div class="chatbot-message bot-message" style="display: flex; gap: 10px; max-width: 85%;">
                            <div class="message-avatar" style="width: 35px; height: 35px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 14px; flex-shrink: 0; background: linear-gradient(145deg, #45b7d1, #4ecdc4); color: white;">
                                <i class="fas fa-robot"></i>
                            </div>
                            <div class="message-content" style="background: #f8f9fa; padding: 12px 15px; border-radius: 15px; position: relative;">
                                <p style="margin: 0; line-height: 1.4; font-size: 14px;">Sorry, I encountered an error. Please try again.</p>
                                <span class="message-time" style="font-size: 11px; opacity: 0.7; margin-top: 5px; display: block;">${new Date().toLocaleTimeString('en-US', {hour: 'numeric', minute: '2-digit', hour12: true})}</span>
                            </div>
                        </div>
                    `;
                    messages.insertAdjacentHTML('beforeend', errorMessageHTML);
                }
                messages.scrollTop = messages.scrollHeight;
            })
            .catch(error => {
                console.error('Chatbot error:', error);
                const errorMessageHTML = `
                    <div class="chatbot-message bot-message" style="display: flex; gap: 10px; max-width: 85%;">
                        <div class="message-avatar" style="width: 35px; height: 35px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 14px; flex-shrink: 0; background: linear-gradient(145deg, #45b7d1, #4ecdc4); color: white;">
                            <i class="fas fa-robot"></i>
                        </div>
                        <div class="message-content" style="background: #f8f9fa; padding: 12px 15px; border-radius: 15px; position: relative;">
                            <p style="margin: 0; line-height: 1.4; font-size: 14px;">Network error. Please check your connection and try again.</p>
                            <span class="message-time" style="font-size: 11px; opacity: 0.7; margin-top: 5px; display: block;">${new Date().toLocaleTimeString('en-US', {hour: 'numeric', minute: '2-digit', hour12: true})}</span>
                        </div>
                    </div>
                `;
                messages.insertAdjacentHTML('beforeend', errorMessageHTML);
                messages.scrollTop = messages.scrollHeight;
            });
        }

        // Add bounce animation CSS
        const style = document.createElement('style');
        style.textContent = `
            @keyframes chatbot-bounce {
                0%, 100% { transform: translateY(0px); }
                50% { transform: translateY(-5px); }
            }
        `;
        document.head.appendChild(style);
        
        // Show AI Assistant welcome tooltip
        document.addEventListener('DOMContentLoaded', function() {
            setTimeout(function() {
                const tooltip = document.createElement('div');
                tooltip.className = 'ai-welcome-tooltip';
                tooltip.innerHTML = '🤖 Hi! I\'m your AI Assistant. Click me for help!';
                document.body.appendChild(tooltip);
                
                setTimeout(function() {
                    tooltip.classList.add('show');
                }, 100);
                
                // Hide tooltip after 5 seconds
                setTimeout(function() {
                    tooltip.classList.remove('show');
                    setTimeout(function() {
                        if (tooltip.parentNode) {
                            tooltip.parentNode.removeChild(tooltip);
                        }
                    }, 300);
                }, 5000);
                
                // Hide tooltip when chatbot is clicked
                const chatbotToggle = document.getElementById('chatbot-toggle');
                if (chatbotToggle) {
                    chatbotToggle.addEventListener('click', function() {
                        tooltip.classList.remove('show');
                        setTimeout(function() {
                            if (tooltip.parentNode) {
                                tooltip.parentNode.removeChild(tooltip);
                            }
                        }, 300);
                    });
                }
            }, 2000); // Show tooltip 2 seconds after page load
        });
    </script>


    </div>
</body>
</html>