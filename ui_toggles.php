<?php
// Simple session-based theme and language toggles
if (session_status() === PHP_SESSION_NONE) { session_start(); }

if (isset($_GET['toggle_theme'])) {
    $_SESSION['theme'] = ($_SESSION['theme'] ?? 'light') === 'light' ? 'dark' : 'light';
    header('Location: ' . strtok($_SERVER['REQUEST_URI'], '?'));
    exit();
}

if (isset($_GET['lang'])) {
    $_SESSION['lang'] = $_GET['lang'] === 'ar' ? 'ar' : 'en';
    header('Location: ' . strtok($_SERVER['REQUEST_URI'], '?'));
    exit();
}

$theme = $_SESSION['theme'] ?? 'light';
$lang = $_SESSION['lang'] ?? 'en';
?>
<link rel="stylesheet" href="assets/unified.css">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;900&display=swap">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
<style>
</style>
<script>
    document.documentElement.setAttribute('lang', '<?php echo $lang; ?>');
    document.documentElement.setAttribute('dir', '<?php echo $lang === 'ar' ? 'rtl' : 'ltr'; ?>');
    document.documentElement.setAttribute('data-theme', '<?php echo $theme; ?>');
</script>



