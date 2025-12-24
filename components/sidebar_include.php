<?php
/**
 * Sidebar Include Helper with RTL Support
 * 
 * Usage: Include this file in any page where you want the universal sidebar
 * 
 * Example:
 * <?php include 'components/sidebar_include.php'; ?>
 * 
 * Then wrap your page content in:
 * <div class="main-content">
 *   <!-- Your page content here -->
 * </div>
 */

// Detect language and set dir attribute
$current_lang = $_SESSION['lang'] ?? 'en';
$is_rtl = $current_lang === 'ar';

// Set dir attribute on body if not already set
if ($is_rtl && !isset($dir_set)) {
    echo '<script>document.documentElement.setAttribute("dir", "rtl");</script>';
    $dir_set = true;
} elseif (!$is_rtl && !isset($dir_set)) {
    echo '<script>document.documentElement.setAttribute("dir", "ltr");</script>';
    $dir_set = true;
}

// Only include sidebar if user is logged in
if (isset($_SESSION['doctor_id']) || isset($_SESSION['student_id'])) {
    include __DIR__ . '/universal_sidebar.php';
    $has_sidebar = true;
} else {
    $has_sidebar = false;
}
?>

<?php if ($has_sidebar): ?>
<style>
    /* Ensure proper spacing when sidebar is present */
    body {
        margin: 0;
        padding: 0;
    }
    
    .main-content {
        margin-right: 300px;
        transition: margin-right 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        min-height: 100vh;
    }
    
    .main-content.expanded {
        margin-right: 80px;
    }
    
    @media (max-width: 768px) {
        .main-content,
        .main-content.expanded {
            margin-right: 0 !important;
        }
    }
</style>
<?php endif; ?>
