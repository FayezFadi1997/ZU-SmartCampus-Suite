<?php
session_start();
// Redirect authenticated users to the app home
if (isset($_SESSION['doctor_id']) || isset($_SESSION['student_id'])) {
    header('Location: index.php');
    exit();
}
require_once __DIR__ . '/models/Doctor.php';
require_once __DIR__ . '/i18n.php';
$doctorModel = new Doctor();
$welcomeDoctors = array_values(array_filter($doctorModel->getAllDoctors() ?: [], function($d){
    return isset($d['status']) && $d['status'] === 'online';
}));
?>
<!DOCTYPE html>
<html lang="<?php echo $_SESSION['lang'] ?? 'en'; ?>"<?php echo ($_SESSION['lang'] ?? 'en') === 'ar' ? ' dir="rtl"' : ''; ?>>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title><?php echo t('app.name'); ?> - <?php echo t('nav.home'); ?></title>
    <link rel="icon" type="image/jpeg" href="assets/website icon/light mode.jpeg">
    <link rel="apple-touch-icon" href="assets/website icon/light mode.jpeg">
    <link rel="stylesheet" href="assets/mobile.css">
    <?php include __DIR__ . '/ui_toggles.php'; ?>
    
    <!-- Theme Manager - Load early to prevent flash -->
    <script src="assets/theme-manager.js"></script>
    <script>
        // Scroll effect for animated logo background and hero text
        window.addEventListener('scroll', function() {
            const scrolled = window.pageYOffset;
            const logoElement = document.querySelector('.animated-logo-bg');
            const heroElement = document.querySelector('.hero');
            
            if (scrolled > 100) {
                logoElement.classList.add('scrolled');
                if (heroElement) {
                    heroElement.classList.remove('video-visible');
                }
            } else {
                logoElement.classList.remove('scrolled');
                if (heroElement) {
                    heroElement.classList.add('video-visible');
                }
            }
        });

        // Set initial state on page load
        document.addEventListener('DOMContentLoaded', function() {
            const heroElement = document.querySelector('.hero');
            if (heroElement && window.pageYOffset <= 100) {
                heroElement.classList.add('video-visible');
            }
        });

        // Ensure video loads properly
        document.addEventListener('DOMContentLoaded', function() {
            const video = document.querySelector('.animated-logo-bg video');
            const logoElement = document.querySelector('.animated-logo-bg');
            
            if (video) {
                video.muted = true;
                video.loop = true;
                video.playsInline = true;
                
                video.play().catch(function(error) {
                    console.log('Video autoplay failed:', error);
                    logoElement.style.opacity = '0.4';
                });

                video.addEventListener('loadeddata', function() {
                    console.log('Video loaded successfully');
                });

                video.addEventListener('error', function() {
                    console.log('Video failed to load');
                    logoElement.style.display = 'none';
                });
            }
        });
    </script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Cairo:wght@400;700;900&display=swap');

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
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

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
        
        /* Animated Logo Background */
        .animated-logo-bg {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: -1;
            opacity: 0.15;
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
            opacity: 0;
            transform: scale(1.1);
        }
        
        /* Override for welcome page - fullscreen initially */
        .animated-logo-bg {
            position: fixed !important;
            top: 0 !important;
            left: 0 !important;
            width: 100vw !important;
            height: 100vh !important;
            z-index: 0 !important;
            opacity: 1 !important;
            pointer-events: none !important;
            transition: opacity 0.6s ease-out, transform 0.6s ease-out !important;
            display: block !important;
            visibility: visible !important;
        }
        
        .animated-logo-bg video {
            width: 100% !important;
            height: 100% !important;
            object-fit: cover !important;
            filter: brightness(0.5) contrast(1.5) !important;
            display: block !important;
            visibility: visible !important;
        }
        
        .animated-logo-bg.scrolled {
            opacity: 0 !important;
            transform: scale(1.1) !important;
        }

        /* Ensure all content is above video */
        .logo-fixed,
        .signin-btn-fixed,
        .preferences-btn-fixed,
        nav,
        header,
        section,
        .hero,
        .quick-access,
        .features,
        .footer,
        .preferences-modal {
            position: relative;
            z-index: 1;
        }

        .btn-primary { 
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 10px 24px;
            border-radius: 10px;
            background: var(--accent-blue);
            color: var(--button-text);
            border: none;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            transition: transform 120ms ease, box-shadow 120ms ease;
            box-shadow: 0 6px 16px rgba(13,110,253,0.18);
        }
        
        .btn-primary:hover { 
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(13,110,253,0.25);
        }
        
        .btn-primary:active { 
            transform: translateY(1px);
        }
        
        .btn-secondary { 
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 10px 24px;
            background: transparent;
            color: var(--text);
            border: 1px solid var(--border-color);
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            transition: all 120ms ease;
        }
        
        .btn-secondary:hover { 
            background: var(--surface);
            border-color: var(--accent-blue);
            color: var(--accent-blue);
            transform: translateY(-2px);
        }
        
        .btn-primary-common {
            display: inline-flex;
            align-items: center;
            padding: 8px 18px;
            border-radius: 8px;
            background: var(--accent-blue);
            color: var(--button-text);
            border: none;
            font-weight: 600;
            font-size: 0.9rem;
            cursor: pointer;
            text-decoration: none;
            transition: transform 120ms ease;
            box-shadow: 0 4px 12px rgba(13,110,253,0.15);
        }
        
        .btn-primary-common:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(13,110,253,0.22);
        }

        .hero { 
            padding: 160px 20px 80px;
            text-align: center;
            max-width: 1200px;
            margin: 0 auto;
            background: transparent;
        }
        
        .hero h1 { 
            font-size: 3.5rem;
            font-weight: 900;
            margin-bottom: 24px;
            color: var(--text);
            line-height: 1.2;
            text-shadow: 0 2px 10px rgba(0, 0, 0, 0.3), 0 4px 20px rgba(0, 0, 0, 0.2);
            transition: color 0.6s ease, text-shadow 0.6s ease;
        }
        
        .hero p { 
            font-size: 1.25rem;
            margin-bottom: 40px;
            color: var(--muted);
            max-width: 700px;
            margin-left: auto;
            margin-right: auto;
            line-height: 1.8;
            text-shadow: 0 2px 8px rgba(0, 0, 0, 0.3);
            transition: color 0.6s ease, text-shadow 0.6s ease;
        }

        /* White text when video is visible */
        .hero.video-visible h1 {
            color: #ffffff !important;
            text-shadow: 0 2px 15px rgba(0, 0, 0, 0.8), 0 4px 30px rgba(0, 0, 0, 0.6);
        }

        .hero.video-visible p {
            color: #f0f0f0 !important;
            text-shadow: 0 2px 12px rgba(0, 0, 0, 0.8);
        }
        
        .hero-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 30px;
            margin: 40px 0;
            padding: 30px;
            background: var(--surface);
            border-radius: var(--radius);
            border: 1px solid var(--border-color);
            box-shadow: var(--card-shadow);
            transition: all var(--transition-fast) ease;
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
        
        .cta-buttons { display: flex; gap: 20px; justify-content: center; flex-wrap: wrap; }

        .cta-buttons {
            margin-top: 32px;
        }

        /* Quick Access Section */
        .quick-access {
            padding: 80px 20px;
            background: var(--surface);
            position: relative;
        }

        .quick-access-container {
            max-width: 1200px;
            margin: 0 auto;
            text-align: center;
        }

        .quick-access h2 {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 50px;
            color: var(--text);
        }

        .quick-access-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 30px;
            margin-top: 40px;
        }

        .quick-access-card {
            background: var(--bg);
            padding: 40px 30px;
            border-radius: var(--radius);
            text-decoration: none;
            color: var(--text);
            border: 1px solid var(--border-color);
            transition: all var(--transition-fast) ease;
            box-shadow: var(--card-shadow);
        }

        .quick-access-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 32px rgba(13,110,253,0.12);
            border-color: var(--accent-blue);
        }

        .quick-access-icon {
            font-size: 3.5rem;
            margin-bottom: 20px;
            color: var(--accent-blue);
            transition: all var(--transition-fast) ease;
        }

        .quick-access-card:hover .quick-access-icon {
            transform: scale(1.1);
        }

        .quick-access-card h3 {
            font-size: 1.4rem;
            font-weight: 600;
            margin-bottom: 15px;
            color: var(--text);
        }

        .quick-access-card p {
            color: var(--muted);
            line-height: 1.6;
            font-size: 0.95rem;
        }

        .features { 
            padding: 80px 20px;
            max-width: 1200px;
            margin: 0 auto;
        }
        
        .features h2 { 
            text-align: center;
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 50px;
            color: var(--text);
        }
        
        .features-grid { 
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 30px;
        }
        
        .feature-card { 
            background: var(--bg);
            padding: 32px;
            border-radius: var(--radius);
            text-align: center;
            border: 1px solid var(--border-color);
            transition: all var(--transition-fast) ease;
            box-shadow: var(--card-shadow);
        }
        
        .feature-card:hover { 
            transform: translateY(-4px);
            box-shadow: 0 12px 32px rgba(13,110,253,0.12);
            border-color: var(--accent-blue);
        }
        
        .feature-icon { 
            font-size: 3rem;
            margin-bottom: 20px;
        }
        
        .feature-card h3 { 
            font-size: 1.5rem;
            font-weight: 600;
            margin-bottom: 15px;
            color: var(--text);
        }
        
        .feature-card p { 
            color: var(--muted);
            line-height: 1.6;
        }

        .footer { 
            background: var(--surface);
            padding: 40px 20px;
            text-align: center;
            margin-top: 80px;
            border-top: 1px solid var(--border-color);
        }
        
        .footer p { 
            color: var(--muted);
        }
        
        a {
            color: var(--accent-blue);
            text-decoration: none;
            font-weight: 600;
        }
        
        a:hover {
            text-decoration: underline;
        }

        /* Enhanced Mobile Responsive Styles */
        @media (max-width: 992px) {
            .hero {
                padding: 120px 20px 60px;
            }
            
            .hero h1 {
                font-size: 2.5rem;
            }
            
            .features {
                padding: 60px 20px;
            }
            
            .features-grid {
                grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
                gap: 25px;
            }
        }
        
        @media (max-width: 768px) {
            .hero {
                padding: 100px 15px 50px;
            }
            
            .hero h1 {
                font-size: 2.2rem;
                line-height: 1.2;
            }
            
            .hero p {
                font-size: 1.1rem;
                margin-bottom: 30px;
            }
            
            .nav-links {
                display: none;
                position: absolute;
                top: 100%;
                left: 0;
                right: 0;
                background-color: rgba(0, 0, 0, 0.9);
                flex-direction: column;
                padding: 1rem;
                backdrop-filter: blur(10px);
                border-top: 1px solid rgba(255, 255, 255, 0.1);
                z-index: 1000;
            }
            
            .nav-links.active {
                display: flex;
            }
            
            .nav-links a {
                padding: 1rem;
                border-bottom: 1px solid rgba(255, 255, 255, 0.1);
                text-align: center;
            }
            
            .nav-links a:last-child {
                border-bottom: none;
            }
            
            .cta-buttons {
                flex-direction: column;
                align-items: center;
                gap: 15px;
            }
            
            .btn-primary,
            .btn-secondary {
                padding: 12px 25px;
            }
            
            .preferences-hero-btn {
                width: 100%;
                max-width: 280px;
                justify-content: center;
            }

            .preferences-toggle-fixed {
                top: 0.5rem;
                right: 0.5rem;
            }

            .preferences-btn-fixed {
                padding: 0.6rem 0.8rem;
                font-size: 0.7rem;
            }

            .preferences-btn-fixed .preferences-label {
                display: none;
            }

            .signin-btn-fixed {
                top: 0.5rem;
                right: 5.5rem;
            }

            .signin-btn-fixed a {
                padding: 0.6rem 0.8rem;
                font-size: 0.8rem;
            }

            .signin-btn-fixed a span {
                display: none;
            }
            
            .features {
                padding: 50px 15px;
            }
            .features h2 {
                font-size: 1.8rem;
                margin-bottom: 40px;
            }
            
            .hero-stats {
                grid-template-columns: 1fr;
                gap: 20px;
                padding: 20px;
            }
            
            .stat-number {
                font-size: 2rem;
            }
            
            .feature-card {
                padding: 25px 20px;
            }
            
            .feature-icon {
                font-size: 2.5rem;
                margin-bottom: 15px;
            }
            
            .feature-card h3 {
                font-size: 1.3rem;
            }
        }
        
        @media (max-width: 480px) {
            .hero {
                padding: 80px 10px 40px;
            }
            
            .hero h1 {
                font-size: 1.8rem;
            }
            
            .hero p {
                font-size: 1rem;
                margin-bottom: 25px;
            }
            
            .btn-primary,
            .btn-secondary {
                padding: 10px 20px;
                font-size: 0.9rem;
            }
            
            .features {
                padding: 40px 10px;
            }
            
            .features h2 {
                font-size: 1.6rem;
                margin-bottom: 30px;
            }
            
            .feature-card {
                padding: 20px 15px;
            }
            
            .feature-icon {
                font-size: 2rem;
            }
            
            .feature-card h3 {
                font-size: 1.2rem;
            }
            
            .feature-card p {
                font-size: 0.9rem;
            }
            
            .footer {
                padding: 30px 10px;
                margin-top: 60px;
            }
        }
        
        /* Landscape orientation for mobile */
        @media (max-width: 768px) and (orientation: landscape) {
            .hero {
                padding: 60px 15px 40px;
            }
            
            .hero h1 {
                font-size: 2rem;
            }
            
            .features {
                padding: 40px 15px;
            }
        }

        /* Site Navigation Styles */
        .site-nav {
            position: relative;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 1rem 2rem;
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        /* Navigation Links Container */
        .nav-links {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        /* Preferences Button Styles */
        .preferences-toggle {
            margin: 0 1rem;
        }

        .preferences-btn {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0.3rem;
            padding: 0.5rem 0.8rem;
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 10px;
            backdrop-filter: blur(10px);
            color: var(--primary-color);
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 0.8rem;
        }

        .preferences-btn:hover {
            background: rgba(255, 255, 255, 0.15);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        .preferences-btn i {
            font-size: 1.2rem;
            color: #5ee6b9;
            animation: rotate 8s linear infinite;
        }

        /* Enhanced Logo - Top Left Corner */
        .logo-fixed {
            position: fixed;
            top: 20px;
            left: 20px;
            z-index: 9998;
        }

        .logo-fixed a {
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 0;
            background: var(--bg);
            border-radius: 20px;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            text-decoration: none;
            box-shadow: 0 6px 20px rgba(13, 110, 253, 0.2);
            width: 75px;
            height: 75px;
            border: 3px solid var(--accent-blue);
            backdrop-filter: blur(10px);
            overflow: hidden;
        }
        
        .logo-fixed a::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.1), transparent);
            border-radius: 18px;
            opacity: 0;
            transition: opacity 0.3s ease;
        }
        
        .logo-fixed a:hover::before {
            opacity: 1;
        }
        
        .logo-fixed a:hover {
            transform: translateY(-4px) scale(1.08) rotate(2deg);
            background: var(--surface);
            box-shadow: 0 10px 30px rgba(13, 110, 253, 0.3);
            text-decoration: none;
            border-color: var(--accent-blue);
        }

        .logo-fixed img {
            position: relative;
            height: 100%;
            width: 100%;
            border-radius: 20px;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            filter: drop-shadow(0 2px 4px rgba(0, 0, 0, 0.1));
            z-index: 2;
            object-fit: cover;
        }
        
        .logo-fixed a:hover img {
            filter: brightness(1.15) contrast(1.1) drop-shadow(0 4px 8px rgba(0, 0, 0, 0.2));
            transform: scale(1.05) rotate(-2deg);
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

        /* Fixed Signin Button - Top Right Corner */
        .signin-btn-fixed {
            position: fixed;
            top: 1rem;
            right: 5rem;
            z-index: 9997;
        }

        .signin-btn-fixed a {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            padding: 0.8rem 1.2rem;
            background: var(--accent-blue);
            color: var(--button-text) !important;
            text-decoration: none;
            border-radius: var(--radius);
            font-weight: 600;
            font-size: 0.95rem;
            transition: all var(--transition-fast) ease;
            box-shadow: 0 6px 16px rgba(13,110,253,0.18);
            border: none;
            height: 56px;
            min-width: 120px;
        }

        .signin-btn-fixed a:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(13,110,253,0.25);
        }

        .signin-btn-fixed i {
            font-size: 1rem;
            color: var(--button-text) !important;
        }

        .signin-btn-fixed span {
            color: var(--button-text) !important;
        }

        /* Fixed Preferences Button - Top Right Corner */
        .preferences-toggle-fixed {
            position: fixed;
            top: 1rem;
            right: 1rem;
            z-index: 9999;
        }

        .preferences-btn-fixed {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 4px;
            background: var(--surface);
            border: 2px solid var(--border-color);
            border-radius: var(--radius);
            cursor: pointer;
            transition: all var(--transition-fast) ease;
            box-shadow: var(--card-shadow);
            height: 56px;
            width: 56px;
        }

        .preferences-btn-fixed:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 32px rgba(13,110,253,0.15);
            border-color: var(--accent-blue);
        }

        .preferences-btn-fixed img {
            transition: all 0.3s ease;
        }

        .preferences-btn-fixed:hover img {
            transform: scale(1.1);
        }

        /* Navigation Sign In Button */
        .nav-signin-btn {
            background: linear-gradient(45deg, #5ee6b9, #4ecdc4) !important;
            color: #2c3e50 !important;
            padding: 8px 16px !important;
            border-radius: 20px !important;
            font-weight: 600 !important;
            text-decoration: none !important;
            transition: all 0.3s ease !important;
            border: none !important;
            font-size: 0.9rem !important;
        }

        .nav-signin-btn:hover {
            background: linear-gradient(45deg, #4ecdc4, #5ee6b9) !important;
            transform: translateY(-2px) !important;
            box-shadow: 0 4px 12px rgba(94, 230, 185, 0.4) !important;
        }

        /* Tertiary button styling for Explore button */
        .btn-tertiary {
            background: rgba(255, 255, 255, 0.1);
            border: 2px solid rgba(255, 255, 255, 0.3);
            color: white;
            padding: 15px 30px;
            border-radius: 25px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            font-size: 1rem;
        }

        .btn-tertiary:hover {
            background: rgba(255, 255, 255, 0.2);
            border-color: rgba(255, 255, 255, 0.5);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(255, 255, 255, 0.2);
        }

        .preferences-label {
            font-size: 0.7rem;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: var(--primary-color);
        }

        /* Preferences Modal Styles */
        .preferences-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.75);
            backdrop-filter: blur(8px);
            z-index: 10000;
            animation: fadeIn 0.3s ease;
        }

        .preferences-modal.show {
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .preferences-content {
            background: var(--bg);
            border-radius: 24px;
            padding: 2.5rem;
            max-width: 500px;
            width: 90%;
            max-height: 80vh;
            overflow-y: auto;
            box-shadow: var(--card-shadow);
            border: 1px solid var(--border-color);
            animation: slideUp 0.3s ease;
            position: relative;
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
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid var(--accent-blue);
            position: relative;
        }

        .preferences-title {
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--text);
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin: 0;
        }

        .preferences-title img {
            transition: all 0.3s ease;
        }

        .preferences-title:hover img {
            transform: scale(1.1);
        }

        .preferences-close {
            background: var(--surface);
            border: 2px solid var(--border-color);
            font-size: 1.2rem;
            color: var(--muted);
            cursor: pointer;
            padding: 0.5rem;
            border-radius: 50%;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            width: 44px;
            height: 44px;
        }

        .preferences-close:hover {
            background: #dc2626;
            color: white;
            border-color: #dc2626;
            transform: rotate(90deg) scale(1.05);
            box-shadow: 0 4px 15px rgba(220, 38, 38, 0.4);
        }

        .preference-section {
            margin-bottom: 2rem;
        }

        .preference-section h3 {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--text);
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .preference-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem;
            background: var(--surface);
            border-radius: 12px;
            margin-bottom: 0.5rem;
            border: 1px solid var(--border-color);
            transition: all 0.3s ease;
        }

        .preference-item:hover {
            border-color: var(--accent-blue);
            transform: translateX(5px);
        }

        .preference-info {
            flex: 1;
        }

        .preference-label {
            font-weight: 600;
            color: var(--text);
            margin-bottom: 0.25rem;
        }

        .preference-description {
            font-size: 0.85rem;
            color: var(--muted);
        }

        .preference-control {
            margin-left: 1rem;
        }

        /* Language Selector */
        .language-selector {
            display: flex;
            background: var(--bg);
            border-radius: 25px;
            padding: 4px;
            border: 2px solid var(--border-color);
        }

        .language-option {
            padding: 8px 16px;
            border-radius: 20px;
            cursor: pointer;
            transition: all 0.3s ease;
            font-weight: 600;
            font-size: 0.9rem;
        }

        .language-option.active {
            background: var(--accent-blue);
            color: #ffffff;
            box-shadow: 0 2px 8px rgba(13,110,253,0.4);
        }

        .language-option:not(.active) {
            color: var(--muted);
        }

        .language-option:not(.active):hover {
            background: var(--surface);
            color: var(--text);
        }

        /* Theme Toggle Switch */
        .theme-switch {
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
            width: 100px;
            height: 45px;
            border-radius: 30px;
            cursor: pointer;
            transition: all 0.3s ease;
            background: linear-gradient(to bottom, #93c5fd, #dbeafe);
        }

        .theme-switch::before {
            content: '';
            position: absolute;
            width: 100%;
            height: 100%;
            border-radius: 30px;
            opacity: 0;
            background: linear-gradient(to top, #1e293b, #0f172a);
            transition: all 0.3s ease;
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
            background: linear-gradient(to bottom, #bfdbfe, #dbeafe);
            z-index: -1;
            transition: all 0.3s ease;
        }

        .theme-switch .switch-border::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            border-radius: 30px;
            background: linear-gradient(to bottom, #334155, #475569);
            opacity: 0;
            transition: all 0.3s ease;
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
            transition: all 0.3s ease;
            left: 3px;
            top: 50%;
            transform: translateY(-50%);
            z-index: 1;
            background-color: #fbbf24;
            box-shadow: 0px 0px 8px 0px #fbbf24, 0px 0px 15px 0px rgba(251, 191, 36, 0.5), -2px -2px 4px 0px #f59e0b inset;
        }

        [data-theme="dark"] .sunmoon {
            left: calc(100% - 38px - 3px);
            background-color: #e2e8f0;
            box-shadow: 0px 0px 25px 0px #e2e8f0;
            transform: translateY(-50%);
        }

        .darkside {
            position: absolute;
            top: 2px;
            left: 2px;
            width: 75%;
            height: 75%;
            border-radius: 50%;
            background-color: #fbbf24;
            transition: all 0.3s ease;
        }

        [data-theme="dark"] .darkside {
            background-color: #64748b;
        }

        .switch-clouds {
            border-radius: 30px;
            position: relative;
            height: 100%;
            width: 100%;
            overflow: hidden;
        }


        /* RTL Support for Arabic */
        body[dir="rtl"] {
            direction: rtl;
            text-align: right;
        }

        body[dir="rtl"] .nav-links {
            flex-direction: row-reverse;
        }

        body[dir="rtl"] .hero {
            text-align: right;
        }

        body[dir="rtl"] .features {
            text-align: right;
        }

        body[dir="rtl"] .feature-card {
            text-align: center;
        }

        /* Mobile Preferences */
        @media (max-width: 768px) {
            .preferences-toggle {
                margin: 0.5rem 0;
                width: 100%;
                text-align: center;
            }

            .preferences-btn {
                justify-content: center;
                width: fit-content;
                margin: 0 auto;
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

            .site-nav {
                padding: 0.8rem 1rem;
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

        /* Mobile Optimization for Welcome Page */
        @media (max-width: 768px) {
            body {
                -webkit-overflow-scrolling: touch;
                -webkit-tap-highlight-color: transparent;
            }

            .animated-logo-bg {
                position: fixed !important;
                top: 0 !important;
                left: 0 !important;
                width: 100vw !important;
                height: 100vh !important;
                z-index: -1 !important;
                opacity: 0.6 !important;
            }

            .animated-logo-bg video {
                width: 100% !important;
                height: 100% !important;
                object-fit: cover !important;
            }

            .header {
                padding: 1rem;
                position: relative;
                z-index: 10;
            }

            .nav {
                flex-direction: column;
                gap: 1rem;
                align-items: center;
            }

            .logo {
                font-size: 1.2rem;
                text-align: center;
            }

            .nav-links {
                flex-direction: column;
                gap: 0.8rem;
                width: 100%;
                text-align: center;
            }

            .nav-links a {
                padding: 0.8rem 1rem;
                font-size: 0.9rem;
                width: 100%;
                max-width: 200px;
                text-align: center;
            }

            .hero {
                padding: 2rem 1rem;
                text-align: center;
                min-height: 80vh;
                display: flex;
                flex-direction: column;
                justify-content: center;
            }

            .hero h1 {
                font-size: 2rem;
                margin-bottom: 1rem;
                line-height: 1.2;
            }

            .hero p {
                font-size: 1rem;
                margin-bottom: 2rem;
                max-width: 90%;
                margin-left: auto;
                margin-right: auto;
            }

            .stats {
                flex-direction: column;
                gap: 1rem;
                margin-bottom: 2rem;
            }

            .stat-item {
                padding: 1rem;
                min-width: auto;
                width: 100%;
                max-width: 250px;
                margin: 0 auto;
            }

            .stat-number {
                font-size: 1.8rem;
            }

            .stat-label {
                font-size: 0.9rem;
            }

            .cta-buttons {
                flex-direction: column;
                gap: 1rem;
                align-items: center;
            }

            .btn-primary,
            .btn-secondary {
                width: 100%;
                max-width: 280px;
                padding: 1rem 1.5rem;
                font-size: 1rem;
                text-align: center;
                justify-content: center;
            }

            .features {
                padding: 2rem 1rem;
            }

            .features h2 {
                font-size: 1.8rem;
                margin-bottom: 1.5rem;
                text-align: center;
            }

            .features-grid {
                grid-template-columns: 1fr;
                gap: 1rem;
                max-width: 400px;
                margin: 0 auto;
            }

            .feature-card {
                padding: 1.5rem;
                text-align: center;
            }

            .feature-icon {
                font-size: 2rem;
                margin-bottom: 1rem;
            }

            .feature-card h3 {
                font-size: 1.1rem;
                margin-bottom: 0.8rem;
            }

            .feature-card p {
                font-size: 0.9rem;
                line-height: 1.5;
            }

            /* Language and Theme toggles */
            .language-toggle,
            .theme-toggle {
                position: fixed;
                z-index: 1000;
            }

            .language-toggle {
                top: 1rem;
                right: 1rem;
            }

            .theme-toggle {
                top: 1rem;
                left: 1rem;
            }

            .language-toggle button,
            .theme-toggle button {
                padding: 0.6rem 0.8rem;
                font-size: 0.8rem;
                min-width: 44px;
                min-height: 44px;
            }

            /* Footer adjustments */
            .footer {
                padding: 1.5rem 1rem;
                text-align: center;
            }

            .footer-content {
                flex-direction: column;
                gap: 1rem;
            }

            .footer-links {
                flex-direction: column;
                gap: 0.5rem;
            }

            /* Scroll improvements */
            .hero,
            .features {
                scroll-margin-top: 2rem;
            }

            /* Better touch targets */
            a, button {
                min-height: 44px;
                min-width: 44px;
                touch-action: manipulation;
            }

            /* Prevent horizontal scroll */
            .container {
                max-width: 100%;
                padding: 0 1rem;
                overflow-x: hidden;
            }

            /* Text readability */
            .hero h1,
            .hero p,
            .features h2 {
                text-shadow: 0 1px 3px rgba(0, 0, 0, 0.3);
            }
        }

        /* Extra small screens */
        @media (max-width: 480px) {
            .hero {
                padding: 1.5rem 0.5rem;
                min-height: 70vh;
            }

            .hero h1 {
                font-size: 1.8rem;
            }

            .hero p {
                font-size: 0.95rem;
            }

            .stat-number {
                font-size: 1.6rem;
            }

            .features {
                padding: 1.5rem 0.5rem;
            }

            .features h2 {
                font-size: 1.6rem;
            }

            .feature-card {
                padding: 1.2rem;
            }

            .btn-primary,
            .btn-secondary {
                padding: 0.8rem 1.2rem;
                font-size: 0.95rem;
            }

            .language-toggle,
            .theme-toggle {
                top: 0.5rem;
            }

            .language-toggle {
                right: 0.5rem;
            }

            .theme-toggle {
                left: 0.5rem;
            }
        }

        /* Landscape orientation on mobile */
        @media (max-width: 768px) and (orientation: landscape) {
            .hero {
                min-height: 60vh;
                padding: 1.5rem 1rem;
            }

            .hero h1 {
                font-size: 1.8rem;
            }

            .stats {
                flex-direction: row;
                flex-wrap: wrap;
                justify-content: center;
            }

            .stat-item {
                flex: 1;
                min-width: 150px;
                max-width: 200px;
            }
        }
    </style>
    <script>
        // Mobile menu toggle
        function toggleMobileMenu() {
            const navLinks = document.getElementById('navLinks');
            const toggle = document.querySelector('.mobile-menu-toggle');
            navLinks.classList.toggle('active');
            toggle.classList.toggle('active');
        }

        document.addEventListener('DOMContentLoaded', function() {
            const navLinks = document.getElementById('navLinks');
            const toggle = document.querySelector('.mobile-menu-toggle');
            
            document.addEventListener('click', function(event) {
                if (!navLinks.contains(event.target) && !toggle.contains(event.target)) {
                    if (navLinks.classList.contains('active')) {
                        toggleMobileMenu();
                    }
                }
            });
        });

        // Preferences functions
        function openPreferences() {
            const modal = document.getElementById('preferencesModal');
            if (modal) {
                modal.classList.add('show');
                document.body.style.overflow = 'hidden';
            }
        }

        function closePreferences() {
            const modal = document.getElementById('preferencesModal');
            if (modal) {
                modal.classList.remove('show');
                document.body.style.overflow = 'auto';
            }
        }

        function changeLanguage(lang) {
            // Use the URL-based language change system that already works
            window.location.href = '?lang=' + lang;
        }

        // Theme System
        (function() {
            const root = document.documentElement;
            const THEME_KEY = 'site-theme';

            function applyTheme(name, setUserFlag = false) {
                if (name === 'dark') {
                    root.setAttribute('data-theme', 'dark');
                } else {
                    root.removeAttribute('data-theme');
                }
                if (setUserFlag) {
                    root.setAttribute('data-user-theme', 'true');
                }
                const themeToggle = document.getElementById('themeToggle');
                if (themeToggle) {
                    themeToggle.checked = (name === 'dark');
                    themeToggle.setAttribute('aria-pressed', name === 'dark' ? 'true' : 'false');
                }
            }

            function initTheme() {
                const saved = localStorage.getItem(THEME_KEY);
                if (saved === 'dark' || saved === 'light') {
                    applyTheme(saved, true);
                    return;
                }
                const prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
                applyTheme(prefersDark ? 'dark' : 'light', false);
            }

            window.toggleTheme = function() {
                const isDark = root.getAttribute('data-theme') === 'dark';
                const next = isDark ? 'light' : 'dark';
                applyTheme(next, true);
                localStorage.setItem(THEME_KEY, next);
            };

            initTheme();

            if (window.matchMedia) {
                const mq = window.matchMedia('(prefers-color-scheme: dark)');
                const listener = function(e) {
                    if (!root.hasAttribute('data-user-theme')) {
                        applyTheme(e.matches ? 'dark' : 'light', false);
                    }
                };
                if (mq.addEventListener) {
                    mq.addEventListener('change', listener);
                } else if (mq.addListener) {
                    mq.addListener(listener);
                }
            }
        })();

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

        // Close modal when clicking outside
        document.addEventListener('click', function(event) {
            const modal = document.getElementById('preferencesModal');
            if (modal && event.target === modal) {
                closePreferences();
            }
        });

        // Close modal with Escape key
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                closePreferences();
            }
        });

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
</head>
<body>
    <!-- Animated Logo Background -->
    <div class="animated-logo-bg">
        <video autoplay muted loop playsinline>
            <source src="ZU SmartCampus Suite animated logo.MP4" type="video/mp4">
        </video>
    </div>

    <!-- Logo - Fixed Top Left -->
    <div class="logo-fixed">
        <a href="https://zu.edu.jo" target="_blank" title="ZU SmartCampus Suite">
            <img src="assets/website icon/light mode.jpeg" alt="ZU SmartCampus Suite" class="logo-light">
            <img src="assets/website icon/dark mode.jpeg" alt="ZU SmartCampus Suite" class="logo-dark">
        </a>
    </div>

    <!-- Signin Button - Fixed Top Right -->
    <div class="signin-btn-fixed">
        <a href="auth.php">
            <i class="fas fa-sign-in-alt"></i>
            <span><?php echo t('nav.login'); ?> / <?php echo t('nav.register'); ?></span>
        </a>
    </div>

    <!-- Preferences Button - Fixed Top Right -->
    <div class="preferences-toggle-fixed">
        <button class="preferences-btn-fixed" onclick="openPreferences()" title="<?php echo t('nav.preferences'); ?>">
            <img src="assets/animated logo/Wrench.gif" alt="Preferences" style="width: 100%; height: 100%; object-fit: cover; border-radius: 50%;">
        </button>
    </div>

    <!-- TEST: Animated Logo Background - BRIGHT VERSION FOR TESTING -->
    <div id="logo-container" style="position: fixed !important; top: 0 !important; left: 0 !important; width: 100vw !important; height: 100vh !important; z-index: -1 !important; background: linear-gradient(45deg, rgba(255, 0, 0, 0.3), rgba(0, 0, 255, 0.3)) !important; display: block !important; opacity: 1 !important;">
        <video 
            id="bg-video" 
            autoplay 
            muted 
            loop 
            playsinline 
            preload="auto"
            style="width: 100% !important; height: 100% !important; object-fit: cover !important; display: block !important;"
            onloadstart="console.log('🎬 Video load started'); document.getElementById('video-status').textContent='Loading started...';"
            oncanplay="console.log('🎬 Video can play'); this.play(); document.getElementById('video-status').textContent='Can play - attempting...';"
            onerror="console.log('❌ Video error:', this.error); document.getElementById('video-status').textContent='ERROR: ' + (this.error ? this.error.message : 'Unknown error');"
            onplay="console.log('✅ Video is playing'); document.getElementById('video-status').textContent='✅ PLAYING!';"
            onpause="console.log('⏸️ Video paused'); document.getElementById('video-status').textContent='⏸️ Paused';"
        >
            <source src="ZU SmartCampus Suite animated logo.MP4" type="video/mp4">
            <source src="./ZU SmartCampus Suite animated logo.MP4" type="video/mp4">
            Your browser does not support the video tag.
        </video>
        
        <!-- BRIGHT Debug Status - Should be VERY visible -->
        <div id="video-status" style="position: fixed !important; top: 10px !important; left: 10px !important; background: red !important; color: white !important; padding: 15px !important; border: 3px solid yellow !important; border-radius: 10px !important; font-family: Arial !important; font-size: 16px !important; font-weight: bold !important; z-index: 9999 !important; box-shadow: 0 0 20px rgba(0,0,0,0.8) !important;">
            🎬 TESTING: Container loaded, checking video...
        </div>
        
        <!-- Test if container is visible -->
        <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); background: rgba(255,255,255,0.9); padding: 20px; border-radius: 10px; text-align: center; font-size: 18px; color: black; z-index: 100;">
            📺 LOGO CONTAINER IS WORKING!<br>
            <small>If you see this, the container is visible</small>
        </div>
    </div>


    <main>
        <section class="hero">
            <h1><?php echo t('hero.title'); ?></h1>
            <p><?php echo t('hero.subtitle'); ?></p>
            
            <!-- Hero Stats -->
            <div class="hero-stats">
                <div class="stat-item">
                    <div class="stat-number"><?php echo count($doctorModel->getAllDoctors() ?: []); ?></div>
                    <div class="stat-label"><?php echo t('hero.stats.available_doctors'); ?></div>
                </div>
                <div class="stat-item">
                    <div class="stat-number"><?php echo count($welcomeDoctors); ?></div>
                    <div class="stat-label"><?php echo t('hero.stats.online_now'); ?></div>
                </div>
                <div class="stat-item">
                    <div class="stat-number">24/7</div>
                    <div class="stat-label"><?php echo t('hero.stats.support'); ?></div>
                </div>
            </div>
            
            <div class="cta-buttons">
                <?php if (isset($_SESSION['doctor_id']) || isset($_SESSION['student_id'])): ?>
                    <a href="index.php" class="btn-primary"><?php echo t('cta.enter'); ?></a>
                <?php else: ?>
                    <a href="auth.php?action=login" class="btn-primary"><?php echo t('nav.login'); ?></a>
                    <a href="#features" class="btn-secondary"><?php echo t('cta.explore'); ?></a>
                <?php endif; ?>
            </div>
        </section>


        <section class="features" id="features">
            <h2><?php echo t('features.title'); ?></h2>
            <div class="features-grid">
                <div class="feature-card">
                    <div class="feature-icon">👨‍🏫</div>
                    <h3><?php echo t('feature.faculty.title'); ?></h3>
                    <p><?php echo t('feature.faculty.desc'); ?></p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">💬</div>
                    <h3><?php echo t('feature.chat.title'); ?></h3>
                    <p><?php echo t('feature.chat.desc'); ?></p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">📅</div>
                    <h3><?php echo t('feature.schedule.title'); ?></h3>
                    <p><?php echo t('feature.schedule.desc'); ?></p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">🚌</div>
                    <h3><?php echo t('feature.bus.title'); ?></h3>
                    <p><?php echo t('feature.bus.desc'); ?></p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">📡</div>
                    <h3><?php echo t('feature.iot.title'); ?></h3>
                    <p><?php echo t('feature.iot.desc'); ?></p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">🌐</div>
                    <h3><?php echo t('feature.multilang.title'); ?></h3>
                    <p><?php echo t('feature.multilang.desc'); ?></p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">🔐</div>
                    <h3><?php echo t('feature.auth.title'); ?></h3>
                    <p><?php echo t('feature.auth.desc'); ?></p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">📚</div>
                    <h3><?php echo t('feature.bookdonation.title'); ?></h3>
                    <p><?php echo t('feature.bookdonation.desc'); ?></p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">🗺️</div>
                    <h3><?php echo t('feature.campusmap.title'); ?></h3>
                    <p><?php echo t('feature.campusmap.desc'); ?></p>
                </div>
            </div>
        </section>

        <section class="features" id="chat-start">
            <h2><?php echo t('doctors.available'); ?></h2>
            <div class="features-grid">
                <?php if(!empty($welcomeDoctors)): foreach($welcomeDoctors as $d): ?>
                    <div class="feature-card">
                        <div class="feature-icon" style="position:relative; display:flex; flex-direction:column; align-items:center; gap:10px;">
                            <?php 
                            // Determine doctor photo path with proper fallback
                            $doctorGender = strtolower($d['gender'] ?? 'male');
                            $defaultAvatar = $doctorGender === 'female' ? 'assets/avatars/female-avatar.svg' : 'assets/avatars/male-avatar.svg';
                            
                            // Check if doctor has an uploaded photo
                            if (!empty($d['photo']) && file_exists($d['photo'])) {
                                $photoPath = $d['photo'];
                                $isActualPhoto = true;
                            } else {
                                $photoPath = $defaultAvatar;
                                $isActualPhoto = false;
                            }
                            ?>
                            <div style="position: relative; display: inline-block;">
                                <img src="<?php echo htmlspecialchars($photoPath); ?>" 
                                     alt="<?php echo htmlspecialchars($d['name']); ?>" 
                                     style="width: 80px; height: 80px; border-radius: 50%; <?php echo $isActualPhoto ? 'object-fit: cover; background: #f0f0f0;' : 'object-fit: contain; background: var(--card-bg); padding: 8px;'; ?> border: 3px solid #5ee6b9; box-shadow: 0 4px 15px rgba(94, 230, 185, 0.3); transition: all 0.3s ease; display: block;"
                                     onerror="this.src='<?php echo $defaultAvatar; ?>'; this.style.objectFit='contain'; this.style.background='var(--card-bg)'; this.style.padding='8px';"
                                     loading="lazy">
                                <span title="<?php echo t('status.online'); ?>" style="position: absolute; bottom: 5px; right: 5px; display: inline-block; width: 16px; height: 16px; background: #22c55e; border-radius: 50%; border: 2px solid white; box-shadow: 0 0 0 2px rgba(34,197,94,.2);"></span>
                            </div>
                        </div>
                        <h3 style="margin-top: 10px;"><?php echo htmlspecialchars($d['name']); ?></h3>
                        <p><?php echo htmlspecialchars($d['specialization']); ?> • <?php echo t('doctors.office'); ?>: <?php echo htmlspecialchars($d['officeno']); ?></p>
                        <div style="margin-top:15px; display:flex; gap:10px; justify-content:center; flex-wrap:wrap;">
                            <?php if(isset($_SESSION['student_id'])): ?>
                                <button onclick="sendRequestWelcome(<?php echo (int)$d['id']; ?>)" class="btn-primary-common" style="border:none;cursor:pointer;"><?php echo t('doctors.request_chat'); ?></button>
                                <button onclick="openIfAcceptedWelcome(<?php echo (int)$d['id']; ?>)" class="btn-primary-common" style="background:#16a34a;"><?php echo t('doctors.open_chat_short'); ?></button>
                            <?php else: ?>
                                <a href="auth.php" class="btn-primary-common"><?php echo t('welcome.signin_to_chat'); ?></a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; else: ?>
                    <div class="feature-card"><?php echo t('doctors.none_available'); ?></div>
                <?php endif; ?>
            </div>
        </section>
    </main>

    <footer class="footer">
        <p><?php echo str_replace('%Y', date('Y'), t('footer.copy')); ?></p>
    </footer>

    <!-- Preferences Modal -->
    <div id="preferencesModal" class="preferences-modal">
        <div class="preferences-content">
            <div class="preferences-header">
                <h2 class="preferences-title">
                    <img src="assets/animated logo/Wrench.gif" alt="Preferences" style="width: 64px; height: 64px; object-fit: cover; border-radius: 12px;">
                    <?php echo t('nav.preferences'); ?>
                </h2>
                <button class="preferences-close" onclick="closePreferences()">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <!-- Language Section -->
            <div class="preference-section">
                <h3><i class="fas fa-language"></i> <?php echo t('preferences.language'); ?></h3>
                <div class="preference-item">
                    <div class="preference-info">
                        <div class="preference-label"><?php echo t('preferences.interface_language'); ?></div>
                        <div class="preference-description"><?php echo t('preferences.language_desc'); ?></div>
                    </div>
                    <div class="preference-control">
                        <div class="language-selector">
                            <div class="language-option <?php echo ($_SESSION['lang'] ?? 'en') === 'en' ? 'active' : ''; ?>" 
                                 onclick="changeLanguage('en')">
                                English
                            </div>
                            <div class="language-option <?php echo ($_SESSION['lang'] ?? 'en') === 'ar' ? 'active' : ''; ?>" 
                                 onclick="changeLanguage('ar')">
                                العربية
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Theme Section -->
            <div class="preference-section">
                <h3><i class="fas fa-palette"></i> <?php echo t('preferences.appearance'); ?></h3>
                <div class="preference-item">
                    <div class="preference-info">
                        <div class="preference-label"><?php echo t('preferences.dark_mode'); ?></div>
                        <div class="preference-description"><?php echo t('preferences.dark_mode_desc'); ?></div>
                    </div>
                    <div class="preference-control">
                        <label class="theme-switch" for="themeToggle">
                            <input type="checkbox" id="themeToggle" onchange="toggleTheme()" onclick="this.blur()" 
                                   <?php echo ($_SESSION['theme'] ?? 'light') === 'dark' ? 'checked' : ''; ?>>
                            <div class="switch-border"></div>
                            <div class="sunmoon">
                                <div class="darkside"></div>
                            </div>
                            <div class="switch-clouds"></div>
                        </label>
                    </div>
                </div>
            </div>

            <!-- About Section -->
            <div class="preference-section">
                <h3><i class="fas fa-info-circle"></i> <?php echo t('nav.about'); ?></h3>
                <div class="preference-item">
                    <div class="preference-info">
                        <div class="preference-label"><?php echo t('app.name'); ?></div>
                        <div class="preference-description"><?php echo t('app.description'); ?></div>
                    </div>
                </div>
                <div class="preference-item">
                    <div class="preference-info">
                        <div class="preference-label"><?php echo t('app.version'); ?></div>
                        <div class="preference-description">v2.0.0 - <?php echo t('app.build_date'); ?></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

<script>
    function sendRequestWelcome(doctorId){
        const fd = new FormData();
        fd.append('action','request');
        fd.append('doctor_id', doctorId);
        fetch('chat_api.php', { method:'POST', body: fd })
            .then(r=>r.json()).then(res=>{
                if(res.success){ alert('<?php echo t('chat.request_sent'); ?>'); } else { alert('<?php echo t('chat.request_failed'); ?>'); }
            });
    }
    function openIfAcceptedWelcome(doctorId){
        fetch('chat_api.php?action=check_accepted&doctor_id='+doctorId)
            .then(r=>r.json()).then(res=>{
                if(res.success && res.accepted){
                    window.location.href = 'chat.php?request_id=' + res.request_id;
                } else {
                    alert('<?php echo t('chat.not_accepted_yet'); ?>');
                }
            });
    }
</script>
</body>
</html>
