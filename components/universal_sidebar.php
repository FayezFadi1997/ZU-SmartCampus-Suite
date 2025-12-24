<?php
// Universal Sidebar Component - Works for both lecturers and students
require_once __DIR__ . '/../i18n.php';

$current_page = basename($_SERVER['PHP_SELF']);
$user_type = '';
$user_name = '';
$current_lang = $_SESSION['lang'] ?? 'en';
$is_rtl = $current_lang === 'ar';

// Determine user type and get user info
if (isset($_SESSION['doctor_id'])) {
    $user_type = 'doctor';
    $user_name = $_SESSION['doctor_name'] ?? ($is_rtl ? 'محاضر' : 'Lecturer');
} elseif (isset($_SESSION['student_id'])) {
    $user_type = 'student';
    $user_name = $_SESSION['student_name'] ?? ($is_rtl ? 'طالب' : 'Student');
}

// Menu items with translations
$menu_items = [
    'doctor' => [
        'main' => [
            'title' => $is_rtl ? 'الرئيسية' : 'Main',
            'items' => [
                ['url' => 'index.php', 'icon' => 'animated-home-icon', 'text' => $is_rtl ? 'الصفحة الرئيسية' : 'Home']
            ]
        ],
        'tools' => [
            'title' => $is_rtl ? 'أدوات المحاضر' : 'Lecturer Tools',
            'items' => [
                ['url' => 'doctor_profile.php', 'icon' => 'animated-lecturer-icon', 'text' => $is_rtl ? 'الملف الشخصي' : 'Profile'],
                ['url' => 'doctor_requests.php', 'icon' => 'animated-mail-icon', 'text' => $is_rtl ? 'طلبات التواصل' : 'Chat Requests', 'badge' => true],
                ['url' => 'chat.php?request_id=9', 'icon' => 'animated-chat-icon', 'text' => $is_rtl ? 'المحادثات النشطة' : 'Active Chats'],
                ['url' => 'device_management.php', 'icon' => 'animated-chip-icon', 'text' => $is_rtl ? 'إدارة الأجهزة' : 'Device Management'],
                ['url' => 'virtual_switch.php', 'icon' => 'animated-power-icon', 'text' => $is_rtl ? 'المفتاح الذكي' : 'Smart Switch'],
                ['url' => 'doctor_public_profile.php?doctor_id=' . ($_SESSION['doctor_id'] ?? ''), 'icon' => 'animated-profile-icon', 'text' => $is_rtl ? 'الملف العام' : 'Public Profile']
            ]
        ],
        'settings' => [
            'title' => $is_rtl ? 'الإعدادات' : 'Settings',
            'items' => [
                ['url' => 'ui_toggles.php', 'icon' => 'animated-settings-icon', 'text' => $is_rtl ? 'التفضيلات' : 'Preferences']
            ]
        ]
    ],
    'student' => [
        'main' => [
            'title' => $is_rtl ? 'الرئيسية' : 'Main',
            'items' => [
                ['url' => 'index.php', 'icon' => 'animated-home-icon', 'text' => $is_rtl ? 'الصفحة الرئيسية' : 'Home']
            ]
        ],
        'tools' => [
            'title' => $is_rtl ? 'أدوات الطالب' : 'Student Tools',
            'items' => [
                ['url' => 'student_profile.php', 'icon' => 'animated-student-profile-icon', 'text' => $is_rtl ? 'الملف الشخصي' : 'Profile'],
                ['url' => 'student_chats.php', 'icon' => 'animated-student-chats-icon', 'text' => $is_rtl ? 'محادثاتي' : 'My Chats'],
                ['url' => 'book_donations.php', 'icon' => 'animated-book-donations-icon', 'text' => $is_rtl ? 'تبرعات الكتب' : 'Book Donations'],
                ['url' => 'book_conversations.php', 'icon' => 'animated-book-messages-icon', 'text' => $is_rtl ? 'رسائل الكتب' : 'Book Messages'],
                ['url' => 'schedule.php', 'icon' => 'animated-schedule-icon', 'text' => $is_rtl ? 'مولد الجدول' : 'Schedule Generator'],
                ['url' => 'student_map.php', 'icon' => 'animated-bus-map-icon', 'text' => $is_rtl ? 'خريطة الباصات' : 'Bus Map'],
                ['url' => 'buildings.php', 'icon' => 'animated-university-buildings-icon', 'text' => $is_rtl ? 'مباني الجامعة' : 'University Buildings']
            ]
        ],
        'settings' => [
            'title' => $is_rtl ? 'الإعدادات' : 'Settings',
            'items' => [
                ['url' => 'ui_toggles.php', 'icon' => 'animated-settings-icon', 'text' => $is_rtl ? 'التفضيلات' : 'Preferences']
            ]
        ]
    ]
];
?>

<style>
    /* Font Integration - Cairo */
    @import url('https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;900&display=swap');

    /* Light Mode - Soft and comfortable */
    :root {
        --sidebar-bg: #ffffff;
        --sidebar-text: #1a202c;
        --sidebar-muted: #64748b;
        --sidebar-accent: #0d6efd;
        --sidebar-border: rgba(0,0,0,0.1);
        --sidebar-hover: rgba(13, 110, 253, 0.05);
        --sidebar-active: rgba(13, 110, 253, 0.1);
    }

    /* Dark Mode - Comfortable dark */
    [data-theme="dark"] {
        --sidebar-bg: #252932;
        --sidebar-text: #e2e8f0;
        --sidebar-muted: #94a3b8;
        --sidebar-accent: #0d6efd;
        --sidebar-border: rgba(255,255,255,0.12);
        --sidebar-hover: rgba(13, 110, 253, 0.15);
        --sidebar-active: rgba(13, 110, 253, 0.2);
    }

    .universal-sidebar {
        position: fixed;
        top: 0;
        left: 0;
        width: 300px;
        height: 100vh;
        background: var(--sidebar-bg);
        box-shadow: 0 0 0 1px var(--sidebar-border), 2px 0 8px rgba(0, 0, 0, 0.04);
        z-index: 1000;
        overflow-y: auto;
        overflow-x: hidden;
        transition: all 180ms ease;
        border-right: 1px solid var(--sidebar-border);
        font-family: 'Cairo', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        -webkit-font-smoothing: antialiased;
    }

    [dir="rtl"] .universal-sidebar {
        left: auto;
        right: 0;
        box-shadow: 0 0 0 1px var(--sidebar-border), -2px 0 8px rgba(0, 0, 0, 0.04);
        border-right: none;
        border-left: 1px solid var(--sidebar-border);
    }

    .universal-sidebar.collapsed {
        transform: translateX(-100%);
    }

    [dir="rtl"] .universal-sidebar.collapsed {
        transform: translateX(100%);
    }

    .sidebar-header {
        padding: 2rem 1.5rem 1.5rem;
        text-align: center;
        background: var(--sidebar-bg);
        color: var(--sidebar-text);
        position: relative;
        border-bottom: 1px solid var(--sidebar-border);
    }

    .sidebar-toggle {
        position: absolute;
        top: 1rem;
        right: 1rem;
        background: transparent;
        border: 1px solid var(--sidebar-border);
        color: var(--sidebar-muted);
        padding: 0.5rem;
        border-radius: 6px;
        cursor: pointer;
        transition: all 180ms ease;
        width: 36px;
        height: 36px;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .sidebar-toggle:hover {
        background: var(--sidebar-hover);
        color: var(--sidebar-accent);
        border-color: var(--sidebar-accent);
        transform: translateY(-2px);
    }

    .sidebar-toggle:active {
        transform: translateY(0);
    }

    .sidebar-logo {
        width: 60px;
        height: 60px;
        margin: 0 auto 1rem;
        transition: all 180ms ease;
        border-radius: 12px;
        object-fit: contain;
    }

    .universal-sidebar.collapsed .sidebar-logo {
        width: 0;
        height: 0;
        margin-bottom: 0;
        opacity: 0;
        visibility: hidden;
    }

    /* Logo theme switching */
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

    .sidebar-title {
        font-size: 1.125rem;
        font-weight: 700;
        margin: 0 0 0.25rem 0;
        transition: all 180ms ease;
        letter-spacing: -0.01em;
        color: var(--sidebar-text);
    }

    .universal-sidebar.collapsed .sidebar-title {
        font-size: 0;
        opacity: 0;
        margin: 0;
    }

    .sidebar-subtitle {
        font-size: 0.875rem;
        color: var(--sidebar-muted);
        margin: 0;
        transition: all 180ms ease;
        font-weight: 400;
    }

    .universal-sidebar.collapsed .sidebar-subtitle {
        font-size: 0;
        opacity: 0;
    }

    .user-info {
        background: var(--sidebar-hover);
        padding: 1rem;
        border-radius: 12px;
        margin-top: 1rem;
        transition: all 180ms ease;
        border: 1px solid var(--sidebar-border);
        display: flex;
        flex-direction: column;
        gap: 0.75rem;
    }

    .universal-sidebar.collapsed .user-info {
        opacity: 0;
        height: 0;
        padding: 0;
        margin: 0;
        overflow: hidden;
    }

    .user-details {
        display: flex;
        flex-direction: column;
        gap: 0.25rem;
    }

    .user-info .user-name {
        font-size: 0.95rem;
        font-weight: 600;
        margin: 0;
        color: var(--sidebar-text);
        line-height: 1.3;
    }

    .user-info .user-type {
        font-size: 0.75rem;
        color: var(--sidebar-muted);
        margin: 0;
        text-transform: capitalize;
        font-weight: 500;
    }

    /* Status Indicator Styles for Sidebar */
    .status-indicator-sidebar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 10px 14px;
        border-radius: 8px;
        background: rgba(231, 76, 60, 0.08);
        border: 1px solid rgba(231, 76, 60, 0.2);
        transition: all 0.3s ease;
    }

    .status-indicator-sidebar.online {
        background: rgba(46, 204, 113, 0.08);
        border-color: rgba(46, 204, 113, 0.2);
    }

    .status-indicator-sidebar .status-text {
        font-size: 0.7rem;
        font-weight: 700;
        color: #e74c3c;
        text-transform: uppercase;
        letter-spacing: 0.8px;
        flex: 1;
    }

    .status-indicator-sidebar.online .status-text {
        color: #2ecc71;
    }

    .status-dot {
        width: 8px;
        height: 8px;
        min-width: 8px;
        min-height: 8px;
        border-radius: 50%;
        background: #e74c3c;
        box-shadow: 0 0 0 2px rgba(231, 76, 60, 0.2), 0 0 8px rgba(231, 76, 60, 0.4);
        animation: statusPulse 2s infinite;
    }

    .status-indicator-sidebar.online .status-dot {
        background: #2ecc71;
        box-shadow: 0 0 0 2px rgba(46, 204, 113, 0.2), 0 0 8px rgba(46, 204, 113, 0.4);
    }

    @keyframes statusPulse {
        0%, 100% {
            opacity: 1;
            transform: scale(1);
        }
        50% {
            opacity: 0.8;
            transform: scale(1.15);
        }
    }

    /* Dark theme support for status indicator */
    [data-theme="dark"] .status-indicator-sidebar {
        background: rgba(231, 76, 60, 0.12);
        border-color: rgba(231, 76, 60, 0.3);
    }

    [data-theme="dark"] .status-indicator-sidebar.online {
        background: rgba(46, 204, 113, 0.12);
        border-color: rgba(46, 204, 113, 0.3);
    }

    /* Hide status indicator when sidebar is collapsed */
    .universal-sidebar.collapsed .status-indicator-sidebar {
        display: none;
    }

    .sidebar-menu {
        padding: 1.5rem 0;
        list-style: none;
        margin: 0;
    }

    .menu-section {
        margin-bottom: 2rem;
    }

    .menu-section-title {
        padding: 0 1.5rem 0.5rem;
        font-size: 0.75rem;
        font-weight: 600;
        color: var(--sidebar-muted);
        text-transform: uppercase;
        letter-spacing: 0.05em;
        transition: all 180ms ease;
    }

    .universal-sidebar.collapsed .menu-section-title {
        opacity: 0;
        height: 0;
        padding: 0;
        overflow: hidden;
    }

    .menu-item {
        margin: 0.3rem 0;
    }

    .menu-link {
        display: flex;
        align-items: center;
        padding: 0.75rem 1.5rem;
        color: var(--sidebar-text);
        text-decoration: none;
        transition: all 180ms ease;
        border-left: 3px solid transparent;
        position: relative;
        margin: 0.125rem 0.75rem;
        border-radius: 8px;
    }

    [dir="rtl"] .menu-link {
        border-left: none;
        border-right: 3px solid transparent;
    }

    .menu-link:hover {
        background: var(--sidebar-hover);
        border-left-color: var(--sidebar-accent);
        color: var(--sidebar-accent);
        transform: translateY(-1px);
    }

    .menu-link.active {
        background: var(--sidebar-active);
        border-left-color: var(--sidebar-accent);
        color: var(--sidebar-accent);
        font-weight: 600;
    }

    [dir="rtl"] .menu-link:hover {
        border-left-color: transparent;
        border-right-color: var(--sidebar-accent);
    }

    [dir="rtl"] .menu-link.active {
        border-left-color: transparent;
        border-right-color: var(--sidebar-accent);
    }

    .menu-icon {
        width: 20px;
        height: 20px;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-right: 0.75rem;
        font-size: 1.125rem;
        transition: all 180ms ease;
    }

    .menu-link:hover .menu-icon {
        transform: scale(1.1);
    }

    .universal-sidebar.collapsed .menu-icon {
        margin-right: 0;
    }

    [dir="rtl"] .menu-icon {
        margin-right: 0;
        margin-left: 0.75rem;
    }

    [dir="rtl"] .universal-sidebar.collapsed .menu-icon {
        margin-left: 0;
    }

    .menu-text {
        flex: 1;
        font-size: 0.9375rem;
        font-weight: 500;
        transition: all 180ms ease;
    }

    .universal-sidebar.collapsed .menu-text {
        opacity: 0;
        width: 0;
        overflow: hidden;
    }

    .menu-badge {
        background: var(--sidebar-accent);
        color: #ffffff;
        padding: 0.125rem 0.5rem;
        border-radius: 12px;
        font-size: 0.75rem;
        font-weight: 600;
        transition: all 180ms ease;
        min-width: 20px;
        text-align: center;
    }

    .universal-sidebar.collapsed .menu-badge {
        opacity: 0;
        width: 0;
        padding: 0;
        overflow: hidden;
    }

    .sidebar-footer {
        padding: 1.5rem;
        border-top: 1px solid var(--sidebar-border);
        margin-top: auto;
        display: flex;
        flex-direction: column;
        gap: 1rem;
    }

    .sidebar-control {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
    }

    .control-label {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        color: var(--sidebar-text);
        font-size: 0.9rem;
        font-weight: 500;
    }

    .control-label i {
        color: var(--sidebar-accent);
        font-size: 1.1rem;
    }

    .control-text {
        white-space: nowrap;
    }

    .language-switch {
        display: flex;
        gap: 0.5rem;
        background: var(--sidebar-bg);
        border: 1px solid var(--sidebar-border);
        border-radius: 8px;
        padding: 4px;
    }

    .lang-btn {
        background: transparent;
        border: none;
        color: var(--sidebar-muted);
        padding: 0.4rem 0.8rem;
        border-radius: 6px;
        cursor: pointer;
        transition: all 180ms ease;
        font-weight: 600;
        font-size: 0.85rem;
        min-width: 40px;
    }

    .lang-btn:hover {
        background: var(--sidebar-hover);
        color: var(--sidebar-text);
    }

    .lang-btn.active {
        background: var(--sidebar-accent);
        color: #ffffff;
        box-shadow: 0 2px 8px rgba(13, 110, 253, 0.3);
    }

    /* Toggle Switch */
    .switch {
        position: relative;
        display: inline-block;
        width: 50px;
        height: 26px;
    }

    .switch input {
        opacity: 0;
        width: 0;
        height: 0;
    }

    .slider {
        position: absolute;
        cursor: pointer;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background-color: #ccc;
        transition: .4s;
        border-radius: 34px;
    }

    .slider:before {
        position: absolute;
        content: "";
        height: 18px;
        width: 18px;
        left: 4px;
        bottom: 4px;
        background-color: white;
        transition: .4s;
        border-radius: 50%;
    }

    input:checked + .slider {
        background-color: #2196F3;
    }

    input:focus + .slider {
        box-shadow: 0 0 1px #2196F3;
    }

    input:checked + .slider:before {
        transform: translateX(24px);
    }

    /* Rounded sliders */
    .slider.round {
        border-radius: 34px;
    }

    .slider.round:before {
        border-radius: 50%;
    }

    [data-theme="dark"] .slider {
        background-color: #555;
    }

    [data-theme="dark"] input:checked + .slider {
        background-color: #4dabf5;
    }

    /* Collapsed sidebar - hide text labels */
    .universal-sidebar.collapsed .control-text {
        display: none;
    }

    .universal-sidebar.collapsed .sidebar-control {
        justify-content: center;
    }

    .universal-sidebar.collapsed .control-label {
        justify-content: center;
    }

    .universal-sidebar.collapsed .sidebar-footer {
        padding: 1rem;
    }

    .main-content {
        margin-left: 300px;
        transition: all 180ms ease;
        min-height: 100vh;
        width: calc(100% - 300px);
        position: relative;
    }

    .main-content.expanded {
        margin-left: 0;
        width: 100%;
    }

    [dir="rtl"] .main-content {
        margin-left: 0;
        margin-right: 300px;
    }

    [dir="rtl"] .main-content.expanded {
        margin-left: 0;
        margin-right: 0;
    }

    @media (max-width: 768px) {
        .universal-sidebar {
            width: 100%;
            left: -100%;
            border-right: none;
            transition: all 0.4s cubic-bezier(0.25, 0.8, 0.25, 1);
        }

        .universal-sidebar.mobile-open {
            left: 0;
            box-shadow: 0 0 50px rgba(0, 0, 0, 0.3);
        }

        /* RTL Support for mobile */
        [dir="rtl"] .universal-sidebar {
            left: auto;
            right: -100%;
            border-left: none;
        }

        [dir="rtl"] .universal-sidebar.mobile-open {
            right: 0;
            left: auto;
        }

        .main-content,
        .main-content.expanded {
            margin-left: 0 !important;
            margin-right: 0 !important;
            width: 100% !important;
        }

        .mobile-menu-btn {
            display: block !important;
        }
    }

    .mobile-menu-btn {
        display: none;
        position: fixed;
        top: 1rem;
        left: 1rem;
        z-index: 999;
        background: var(--sidebar-bg);
        color: var(--sidebar-text);
        border: 1px solid var(--sidebar-border);
        padding: 0.75rem;
        border-radius: 8px;
        cursor: pointer;
        box-shadow: 0 0 0 1px var(--sidebar-border), 0 2px 8px rgba(0, 0, 0, 0.1);
        transition: all 180ms ease;
        width: 44px;
        height: 44px;
        display: none;
        align-items: center;
        justify-content: center;
    }

    .mobile-menu-btn:hover {
        background: var(--sidebar-hover);
        border-color: var(--sidebar-accent);
        color: var(--sidebar-accent);
        transform: translateY(-2px);
    }

    .mobile-menu-btn:active {
        transform: translateY(0);
    }

    /* Reopen Sidebar Button - appears when sidebar is collapsed */
    .reopen-sidebar-btn {
        position: fixed;
        top: 1rem;
        left: 1rem;
        z-index: 9999;
        background: var(--sidebar-bg);
        color: var(--sidebar-text);
        border: 1px solid var(--sidebar-border);
        padding: 0.75rem;
        border-radius: 8px;
        cursor: pointer;
        box-shadow: 0 0 0 1px var(--sidebar-border), 0 2px 8px rgba(0, 0, 0, 0.1);
        transition: all 300ms ease;
        width: 44px;
        height: 44px;
        display: flex;
        align-items: center;
        justify-content: center;
        opacity: 0;
        pointer-events: none;
        transform: translateX(-20px);
    }

    .reopen-sidebar-btn.show {
        opacity: 1;
        pointer-events: auto;
        transform: translateX(0);
    }

    .reopen-sidebar-btn:hover {
        background: var(--sidebar-hover);
        border-color: var(--sidebar-accent);
        color: var(--sidebar-accent);
        transform: translateY(-2px);
    }

    .reopen-sidebar-btn:active {
        transform: translateY(0);
    }

    [dir="rtl"] .reopen-sidebar-btn {
        left: auto;
        right: 1rem;
        transform: translateX(20px);
    }

    [dir="rtl"] .reopen-sidebar-btn.show {
        transform: translateX(0);
    }

    @media (max-width: 768px) {
        .reopen-sidebar-btn {
            display: none !important;
        }
    }

    /* Fix icon visibility in dark mode */
    [data-theme="dark"] .menu-icon img {
        mix-blend-mode: normal !important;
        filter: brightness(1.2) contrast(1.1);
    }

    /* Smooth scrollbar */
    .universal-sidebar::-webkit-scrollbar {
        width: 6px;
    }

    .universal-sidebar::-webkit-scrollbar-track {
        background: transparent;
    }

    .universal-sidebar::-webkit-scrollbar-thumb {
        background: var(--sidebar-border);
        border-radius: 3px;
        transition: all 180ms ease;
    }

    .universal-sidebar::-webkit-scrollbar-thumb:hover {
        background: var(--sidebar-muted);
    }


    /* Mobile Optimization */
    @media (max-width: 768px) {
        .universal-sidebar {
            transform: translateX(-100%);
            width: 280px;
            z-index: 9999;
        }

        [dir="rtl"] .universal-sidebar {
            transform: translateX(100%);
        }

        .universal-sidebar.mobile-open {
            transform: translateX(0);
        }



        .sidebar-header {
            padding: 1.5rem 1rem;
        }

        .sidebar-logo {
            font-size: 1.2rem;
        }

        .sidebar-user {
            font-size: 0.9rem;
            margin-top: 0.8rem;
        }

        .sidebar-toggle {
            display: none;
        }

        .sidebar-content {
            padding: 1rem;
        }

        .sidebar-section {
            margin-bottom: 1.5rem;
        }

        .sidebar-section-title {
            font-size: 0.9rem;
            padding: 0.6rem 0.8rem;
        }

        .sidebar-item {
            margin-bottom: 0.3rem;
        }

        .sidebar-link,
        .menu-link {
            padding: 0.75rem 1rem;
            font-size: 0.9rem;
        }

        .sidebar-link i {
            font-size: 1.1rem;
            width: 20px;
        }

        .sidebar-link .animated-icon {
            width: 20px;
            height: 20px;
        }

        .sidebar-link-text {
            margin-left: 0.8rem;
        }

        [dir="rtl"] .sidebar-link-text {
            margin-left: 0;
            margin-right: 0.8rem;
        }

        .mobile-menu-btn {
            display: flex !important;
        }

        [dir="rtl"] .mobile-menu-btn {
            left: auto;
            right: 1rem;
        }

        /* Mobile overlay */
        .mobile-sidebar-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.4);
            z-index: 9998;
            opacity: 0;
            transition: opacity 180ms ease;
        }

        .mobile-sidebar-overlay.active {
            display: block;
            opacity: 1;
        }

        /* Adjust main content for mobile menu button */
        .main-content {
            padding-top: 4rem;
        }

        /* Better touch targets */
        .sidebar-link {
            min-height: 44px;
            display: flex;
            align-items: center;
        }

        .universal-sidebar {
            transition: transform 180ms ease;
        }
    }

    /* Extra small screens */
    @media (max-width: 480px) {
        .universal-sidebar {
            width: 260px;
        }

        .sidebar-header {
            padding: 1.5rem 1rem;
        }

        .sidebar-logo {
            width: 50px;
            height: 50px;
        }

        .menu-link {
            padding: 0.65rem 1rem;
            font-size: 0.875rem;
        }

        .menu-icon {
            width: 18px;
            height: 18px;
            font-size: 1rem;
        }

        .menu-icon img {
            width: 18px !important;
            height: 18px !important;
        }

        .mobile-menu-btn {
            width: 40px;
            height: 40px;
            font-size: 1rem;
        }
    }
</style>

<!-- Mobile Menu Button -->
<button class="mobile-menu-btn" onclick="toggleMobileSidebar()" id="mobileMenuBtn">
    <i class="fas fa-bars"></i>
</button>

<!-- Reopen Sidebar Button (Desktop) -->
<button class="reopen-sidebar-btn" onclick="toggleSidebar()" id="reopenSidebarBtn">
    <i class="fas fa-bars"></i>
</button>

<!-- Mobile Sidebar Overlay -->
<div class="mobile-sidebar-overlay" id="mobileSidebarOverlay" onclick="closeMobileSidebar()"></div>

<!-- Universal Sidebar -->
<aside class="universal-sidebar" id="universalSidebar">
    <div class="sidebar-header">
        <button class="sidebar-toggle" onclick="toggleSidebar()" title="Toggle Sidebar">
            <i class="fas fa-bars"></i>
        </button>
        <img src="assets/website icon/light mode.jpeg" alt="ZU Logo" class="sidebar-logo logo-light">
        <img src="assets/website icon/dark mode.jpeg" alt="ZU Logo" class="sidebar-logo logo-dark">
        <h2 class="sidebar-title">
            <?php 
            if ($user_type === 'doctor') {
                echo $is_rtl ? 'بوابة المحاضرين' : 'Lecturer Portal';
            } else {
                echo $is_rtl ? 'بوابة الطلاب' : 'Student Portal';
            }
            ?>
        </h2>
        <p class="sidebar-subtitle">
            <?php 
            if ($user_type === 'doctor') {
                echo $is_rtl ? 'Lecturer Portal' : 'بوابة المحاضرين';
            } else {
                echo $is_rtl ? 'Student Portal' : 'بوابة الطلاب';
            }
            ?>
        </p>
        
        <div class="user-info">
            <div class="user-details">
                <p class="user-name"><?php echo htmlspecialchars($user_name); ?></p>
                <p class="user-type"><?php echo ucfirst($user_type); ?></p>
            </div>
            
            <?php if ($user_type === 'doctor' && isset($_SESSION['doctor_id'])): ?>
                <?php 
                    require_once __DIR__ . '/../models/Doctor.php';
                    $doctorModel = new Doctor();
                    $current_doctor = $doctorModel->getDoctorById($_SESSION['doctor_id']);
                    $is_online = $current_doctor && $current_doctor['status'] === 'online';
                    $status_class = $is_online ? 'online' : 'offline';
                    $status_text = $is_online ? 'ONLINE' : 'OFFLINE';
                ?>
                <div class="status-indicator-sidebar <?php echo $status_class; ?>">
                    <span class="status-text"><?php echo $status_text; ?></span>
                    <div class="status-dot"></div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <ul class="sidebar-menu">
        <?php if ($user_type && isset($menu_items[$user_type])): ?>
            <?php foreach ($menu_items[$user_type] as $section_key => $section): ?>
                <li class="menu-section">
                    <div class="menu-section-title"><?php echo $section['title']; ?></div>
                    
                    <?php foreach ($section['items'] as $item): ?>
                        <div class="menu-item">
                            <?php if ($item['url'] === 'ui_toggles.php'): ?>
                                <a href="javascript:void(0);" onclick="openPreferencesModal()" class="menu-link">
                            <?php else: ?>
                                <a href="<?php echo $item['url']; ?>" class="menu-link <?php echo $current_page == basename($item['url'], '?id=' . ($_SESSION['doctor_id'] ?? '')) ? 'active' : ''; ?>">
                            <?php endif; ?>
                                <span class="menu-icon">
                                    <?php if ($item['icon'] === 'animated-home-icon'): ?>
                                        <img src="assets/animated logo/Home Icon Loading.gif" alt="Home" style="width: 24px; height: 24px; object-fit: contain;">
                                    <?php elseif ($item['icon'] === 'animated-lecturer-icon'): ?>
                                        <img src="assets/animated logo/user.gif" alt="Profile" style="width: 32px; height: 32px; object-fit: cover; border-radius: 50%; background: transparent; mix-blend-mode: multiply;">
                                    <?php elseif ($item['icon'] === 'animated-mail-icon'): ?>
                                        <img src="assets/animated logo/sent-mail.gif" alt="Chat Requests" style="width: 32px; height: 32px; object-fit: cover; border-radius: 50%; background: transparent; mix-blend-mode: multiply;">
                                    <?php elseif ($item['icon'] === 'animated-chat-icon'): ?>
                                        <img src="assets/animated logo/speech-bubble.gif" alt="Active Chats" style="width: 32px; height: 32px; object-fit: cover; border-radius: 50%; background: transparent; mix-blend-mode: multiply;">
                                    <?php elseif ($item['icon'] === 'animated-chip-icon'): ?>
                                        <img src="assets/animated logo/chip.gif" alt="Device Management" style="width: 32px; height: 32px; object-fit: cover; border-radius: 50%; background: transparent; mix-blend-mode: multiply;">
                                    <?php elseif ($item['icon'] === 'animated-power-icon'): ?>
                                        <img src="assets/animated logo/power.gif" alt="Smart Switch" style="width: 32px; height: 32px; object-fit: cover; border-radius: 50%; background: transparent; mix-blend-mode: multiply;">
                                    <?php elseif ($item['icon'] === 'animated-profile-icon'): ?>
                                        <img src="assets/animated logo/profile.png" alt="Public Profile" style="width: 32px; height: 32px; object-fit: cover; border-radius: 50%; background: transparent; mix-blend-mode: multiply;">
                                    <?php elseif ($item['icon'] === 'animated-student-profile-icon'): ?>
                                        <img src="assets/animated logo/user.gif" alt="Profile" style="width: 32px; height: 32px; object-fit: cover; border-radius: 50%; background: transparent; mix-blend-mode: multiply;">
                                    <?php elseif ($item['icon'] === 'animated-student-chats-icon'): ?>
                                        <img src="assets/animated logo/speech-bubble.gif" alt="My Chats" style="width: 32px; height: 32px; object-fit: cover; border-radius: 50%; background: transparent; mix-blend-mode: multiply;">
                                    <?php elseif ($item['icon'] === 'animated-book-donations-icon'): ?>
                                        <img src="assets/animated logo/books.gif" alt="Book Donations" style="width: 32px; height: 32px; object-fit: cover; border-radius: 50%; background: transparent; mix-blend-mode: multiply;">
                                    <?php elseif ($item['icon'] === 'animated-book-messages-icon'): ?>
                                        <img src="assets/animated logo/idea.gif" alt="Book Messages" style="width: 32px; height: 32px; object-fit: cover; border-radius: 50%; background: transparent; mix-blend-mode: multiply;">
                                    <?php elseif ($item['icon'] === 'animated-schedule-icon'): ?>
                                        <img src="assets/animated logo/schedule.gif" alt="Schedule Generator" style="width: 32px; height: 32px; object-fit: cover; border-radius: 50%; background: transparent; mix-blend-mode: multiply;">
                                    <?php elseif ($item['icon'] === 'animated-bus-map-icon'): ?>
                                        <img src="assets/animated logo/location.gif" alt="Bus Map" style="width: 32px; height: 32px; object-fit: cover; border-radius: 50%; background: transparent; mix-blend-mode: multiply;">
                                    <?php elseif ($item['icon'] === 'animated-university-buildings-icon'): ?>
                                        <img src="assets/animated logo/campus.gif" alt="University Buildings" style="width: 32px; height: 32px; object-fit: cover; border-radius: 50%; background: transparent; mix-blend-mode: multiply;">
                                    <?php elseif ($item['icon'] === 'animated-settings-icon'): ?>
                                        <i class="fas fa-cog" style="font-size: 20px;"></i>
                                    <?php else: ?>
                                        <i class="<?php echo $item['icon']; ?>"></i>
                                    <?php endif; ?>
                                </span>
                                <span class="menu-text"><?php echo $item['text']; ?></span>
                                <?php if (isset($item['badge']) && $item['badge'] && $user_type === 'doctor' && isset($_SESSION['doctor_id'])): ?>
                                    <?php
                                    try {
                                        if (class_exists('Chat')) {
                                            $chatModel = new Chat();
                                            $pending_count = $chatModel->getPendingRequestsCount($_SESSION['doctor_id']);
                                            if ($pending_count > 0) {
                                                echo '<span class="menu-badge">' . $pending_count . '</span>';
                                            }
                                        }
                                    } catch (Exception $e) {
                                        // Silently handle error
                                    }
                                    ?>
                                <?php endif; ?>
                            </a>
                        </div>
                    <?php endforeach; ?>
                </li>
            <?php endforeach; ?>
        <?php endif; ?>

        <!-- Account Section -->
        <li class="menu-section">
            <div class="menu-section-title"><?php echo $is_rtl ? 'الحساب' : 'Account'; ?></div>
            
            <div class="menu-item">
                <a href="logout.php" class="menu-link" style="color: #e74c3c;">
                    <span class="menu-icon">
                        <img src="assets/animated logo/log-out.gif" alt="Logout" style="width: 32px; height: 32px; object-fit: cover; border-radius: 50%; background: transparent; mix-blend-mode: multiply;">
                    </span>
                    <span class="menu-text"><?php echo $is_rtl ? 'تسجيل الخروج' : 'Logout'; ?></span>
                </a>
            </div>
        </li>
    </ul>

    <div class="sidebar-footer" style="display: none;">
    </div>
</aside>

<script>
    function toggleSidebar() {
        const sidebar = document.getElementById('universalSidebar');
        const mainContent = document.querySelector('.main-content');
        const toggleBtn = document.querySelector('.sidebar-toggle');
        const reopenBtn = document.getElementById('reopenSidebarBtn');
        
        // Add smooth transition class
        sidebar.style.transition = 'all 0.6s cubic-bezier(0.25, 0.8, 0.25, 1)';
        
        sidebar.classList.toggle('collapsed');
        if (mainContent) {
            mainContent.classList.toggle('expanded');
        }
        
        // Show/hide reopen button
        if (reopenBtn) {
            if (sidebar.classList.contains('collapsed')) {
                setTimeout(() => {
                    reopenBtn.classList.add('show');
                }, 300);
            } else {
                reopenBtn.classList.remove('show');
            }
        }
        
        // Animate toggle button
        if (toggleBtn) {
            toggleBtn.style.transform = sidebar.classList.contains('collapsed') 
                ? 'scale(1.15) rotate(180deg)' 
                : 'scale(1.15) rotate(0deg)';
            
            setTimeout(() => {
                toggleBtn.style.transform = '';
            }, 400);
        }
        
        // Stagger menu item animations when expanding
        if (!sidebar.classList.contains('collapsed')) {
            const menuItems = sidebar.querySelectorAll('.menu-item');
            menuItems.forEach((item, index) => {
                item.style.animation = 'none';
                setTimeout(() => {
                    item.style.animation = `slideInFromLeft 0.6s cubic-bezier(0.25, 0.8, 0.25, 1) forwards`;
                    item.style.animationDelay = `${0.1 + (index * 0.05)}s`;
                }, 50);
            });
        }
        
        localStorage.setItem('sidebarCollapsed', sidebar.classList.contains('collapsed'));
    }

    function toggleMobileSidebar() {
        const sidebar = document.getElementById('universalSidebar');
        const mobileBtn = document.querySelector('.mobile-menu-btn');
        
        sidebar.classList.toggle('mobile-open');
        
        // Animate mobile button
        if (mobileBtn) {
            mobileBtn.style.transform = sidebar.classList.contains('mobile-open') 
                ? 'scale(1.15) rotate(90deg)' 
                : 'scale(1.15) rotate(0deg)';
            
            setTimeout(() => {
                if (!sidebar.classList.contains('mobile-open')) {
                    mobileBtn.style.transform = '';
                }
            }, 400);
        }
        
        // Add backdrop blur effect when mobile sidebar is open
        if (sidebar.classList.contains('mobile-open')) {
            document.body.style.overflow = 'hidden';
            const backdrop = document.createElement('div');
            backdrop.className = 'mobile-sidebar-backdrop';
            backdrop.style.cssText = `
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background: rgba(0, 0, 0, 0.5);
                backdrop-filter: blur(5px);
                z-index: 999;
                opacity: 0;
                transition: opacity 0.3s ease;
            `;
            document.body.appendChild(backdrop);
            
            setTimeout(() => backdrop.style.opacity = '1', 10);
            
            backdrop.addEventListener('click', () => {
                toggleMobileSidebar();
            });
        } else {
            document.body.style.overflow = '';
            const backdrop = document.querySelector('.mobile-sidebar-backdrop');
            if (backdrop) {
                backdrop.style.opacity = '0';
                setTimeout(() => backdrop.remove(), 300);
            }
        }
    }

    function openPreferencesModal() {
        const modal = document.getElementById('preferencesModal');
        if (modal) {
            modal.classList.add('show');
            document.body.style.overflow = 'hidden';
        }
    }

    function closePreferencesModal() {
        const modal = document.getElementById('preferencesModal');
        if (modal) {
            modal.classList.remove('show');
            document.body.style.overflow = 'auto';
        }
    }

    function changeLanguage(lang) {
        // Redirect to current page with language parameter
        const url = new URL(window.location.href);
        url.searchParams.set('lang', lang);
        window.location.href = url.toString();
    }



    function updateThemeIcon() {
        const currentTheme = document.documentElement.getAttribute('data-theme');
        if (themeButton) {
            themeButton.className = currentTheme === 'dark' ? 'fas fa-sun' : 'fas fa-moon';
        }
    }

    // Initialize sidebar and theme
    document.addEventListener('DOMContentLoaded', function() {

        const isCollapsed = localStorage.getItem('sidebarCollapsed') === 'true';
        const sidebar = document.getElementById('universalSidebar');
        const mainContent = document.querySelector('.main-content');
        const reopenBtn = document.getElementById('reopenSidebarBtn');
        
        if (isCollapsed && window.innerWidth > 768) {
            sidebar.classList.add('collapsed');
            if (mainContent) {
                mainContent.classList.add('expanded');
            }
            // Show reopen button if sidebar is collapsed on load
            if (reopenBtn) {
                reopenBtn.classList.add('show');
            }
        }

        // Initialize theme
        if (window.themeManager) {
            window.themeManager.initTheme();
            updateThemeIcon();
        }
    });

    // Mobile sidebar functions
    function toggleMobileSidebar() {
        const sidebar = document.getElementById('universalSidebar');
        const overlay = document.getElementById('mobileSidebarOverlay');
        const menuBtn = document.getElementById('mobileMenuBtn');
        
        if (sidebar && overlay && menuBtn) {
            const isOpen = sidebar.classList.contains('mobile-open');
            
            if (isOpen) {
                closeMobileSidebar();
            } else {
                sidebar.classList.add('mobile-open');
                overlay.classList.add('active');
                menuBtn.classList.add('active');
                document.body.style.overflow = 'hidden';
            }
        }
    }

    function closeMobileSidebar() {
        const sidebar = document.getElementById('universalSidebar');
        const overlay = document.getElementById('mobileSidebarOverlay');
        const menuBtn = document.getElementById('mobileMenuBtn');
        
        if (sidebar && overlay && menuBtn) {
            sidebar.classList.remove('mobile-open');
            overlay.classList.remove('active');
            menuBtn.classList.remove('active');
            document.body.style.overflow = '';
        }
    }

    // Make functions globally available
    window.toggleMobileSidebar = toggleMobileSidebar;
    window.closeMobileSidebar = closeMobileSidebar;

    // Close mobile sidebar when clicking outside
    document.addEventListener('click', function(event) {
        const sidebar = document.getElementById('universalSidebar');
        const mobileBtn = document.querySelector('.mobile-menu-btn');
        
        if (window.innerWidth <= 768 && mobileBtn) {
            if (!sidebar.contains(event.target) && !mobileBtn.contains(event.target)) {
                closeMobileSidebar();
            }
        }
    });

    // Handle window resize
    window.addEventListener('resize', function() {
        if (window.innerWidth > 768) {
            closeMobileSidebar();
        }
    });

    // Close mobile sidebar on escape key
    document.addEventListener('keydown', function(event) {
        if (event.key === 'Escape' && window.innerWidth <= 768) {
            closeMobileSidebar();
        }
    });
</script>


<?php 
// Include preferences modal on all pages with sidebar
include __DIR__ . '/preferences_button.php'; 
?>
