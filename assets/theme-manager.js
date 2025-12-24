/**
 * Universal Theme Manager for ZU SmartCampus Suite
 * Handles theme persistence across all pages
 */

class ThemeManager {
    constructor() {
        this.init();
    }

    init() {
        // Apply saved theme immediately to prevent flash
        this.applySavedTheme();
        
        // Initialize theme when DOM is ready
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', () => this.setupTheme());
        } else {
            this.setupTheme();
        }
    }

    applySavedTheme() {
        // Get theme from PHP session via a quick fetch
        this.fetchSavedTheme().then(theme => {
            if (theme) {
                document.documentElement.setAttribute('data-theme', theme);
                // Update any theme toggle switches on the page
                this.updateThemeToggles(theme === 'dark');
            }
        }).catch(error => {
            console.log('Could not fetch saved theme, using default light theme');
            document.documentElement.setAttribute('data-theme', 'light');
        });
    }

    async fetchSavedTheme() {
        try {
            const response = await fetch('get_preferences.php');
            const data = await response.json();
            return data.success ? data.preferences.theme : 'light';
        } catch (error) {
            // Fallback: try to get from localStorage as backup
            return localStorage.getItem('zu_theme') || 'light';
        }
    }

    setupTheme() {
        // Find all theme toggle switches and add event listeners
        const themeToggles = document.querySelectorAll('#themeToggle, .theme-toggle');
        
        themeToggles.forEach(toggle => {
            toggle.addEventListener('change', (e) => {
                this.toggleTheme(e.target.checked);
            });
        });

        // Apply theme to body and html
        this.applyThemeClasses();
    }

    toggleTheme(isDark) {
        const theme = isDark ? 'dark' : 'light';
        
        // Apply theme immediately
        document.documentElement.setAttribute('data-theme', theme);
        this.applyThemeClasses();
        
        // Save theme preference
        this.saveTheme(theme);
        
        // Update all toggle switches on the page
        this.updateThemeToggles(isDark);
        
        // Show notification if available
        if (typeof showNotification === 'function') {
            showNotification(`${isDark ? '🌙 Dark' : '☀️ Light'} theme activated!`, 'success');
        }
    }

    async saveTheme(theme) {
        try {
            // Save to server session
            const response = await fetch('save_preferences.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ theme: theme })
            });
            
            const data = await response.json();
            
            if (!data.success) {
                throw new Error(data.message || 'Failed to save theme');
            }
            
            // Also save to localStorage as backup
            localStorage.setItem('zu_theme', theme);
            
        } catch (error) {
            console.error('Error saving theme:', error);
            // Fallback: save to localStorage only
            localStorage.setItem('zu_theme', theme);
        }
    }

    updateThemeToggles(isDark) {
        const themeToggles = document.querySelectorAll('#themeToggle, .theme-toggle');
        themeToggles.forEach(toggle => {
            if (toggle.checked !== isDark) {
                toggle.checked = isDark;
            }
        });
    }

    applyThemeClasses() {
        const theme = document.documentElement.getAttribute('data-theme') || 'light';
        
        // Apply theme to body for compatibility with different pages
        document.body.classList.toggle('dark-theme', theme === 'dark');
        document.body.classList.toggle('light-theme', theme === 'light');
        
        // Also support the body.dark class system used in some pages
        document.body.classList.toggle('dark', theme === 'dark');
    }

    // Public method to get current theme
    getCurrentTheme() {
        return document.documentElement.getAttribute('data-theme') || 'light';
    }

    // Public method to set theme programmatically
    setTheme(theme) {
        if (['light', 'dark'].includes(theme)) {
            this.toggleTheme(theme === 'dark');
        }
    }
}

// Initialize theme manager immediately
window.themeManager = new ThemeManager();

// Export for use in other scripts
if (typeof module !== 'undefined' && module.exports) {
    module.exports = ThemeManager;
}
