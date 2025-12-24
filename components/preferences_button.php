<?php
// Preferences Button Component - Can be included in any page
require_once __DIR__ . '/../i18n.php';
?>

<style>
    /* Preferences Modal Styles - Matching welcome.php */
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

    /* Mobile Preferences */
    @media (max-width: 768px) {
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
</style>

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
                        <input type="checkbox" id="themeToggle" onchange="toggleTheme()" onclick="this.blur()">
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

// Close modal when clicking outside
document.addEventListener('click', function(event) {
    const modal = document.getElementById('preferencesModal');
    if (modal && event.target === modal) {
        closePreferences();
    }
});

// Close modal on escape key
document.addEventListener('keydown', function(event) {
    if (event.key === 'Escape') {
        const modal = document.getElementById('preferencesModal');
        if (modal && modal.classList.contains('show')) {
            closePreferences();
        }
    }
});
</script>
