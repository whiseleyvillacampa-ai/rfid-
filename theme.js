/**
 * Theme Switcher for CPNHS Portal
 * Manages dark/light mode with localStorage persistence
 */

const THEME_KEY = 'cpnhs_theme_preference';
const DARK_THEME = 'dark';
const LIGHT_THEME = 'light';

class ThemeSwitcher {
    constructor() {
        this.theme = this.getStoredTheme() || this.getSystemPreference() || LIGHT_THEME;
        this.applyTheme();
        this.setupEventListeners();
    }

    /**
     * Get the stored theme preference from localStorage
     */
    getStoredTheme() {
        return localStorage.getItem(THEME_KEY);
    }

    /**
     * Get system preference for dark mode
     */
    getSystemPreference() {
        if (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) {
            return DARK_THEME;
        }
        return LIGHT_THEME;
    }

    /**
     * Apply theme to the document
     */
    applyTheme() {
        document.documentElement.setAttribute('data-theme', this.theme);
        document.body.setAttribute('data-theme', this.theme);
        
        // Update all theme toggle elements
        this.updateToggleElements();
    }

    /**
     * Switch between themes with smooth transition
     */
    toggleTheme() {
        this.theme = this.theme === LIGHT_THEME ? DARK_THEME : LIGHT_THEME;
        this.saveTheme();
        
        // Add transition class for smooth effect
        document.documentElement.classList.add('theme-transition');
        this.applyTheme();
        
        // Remove transition class after animation
        setTimeout(() => {
            document.documentElement.classList.remove('theme-transition');
        }, 300);
    }

    /**
     * Save theme preference to localStorage
     */
    saveTheme() {
        localStorage.setItem(THEME_KEY, this.theme);
    }

    /**
     * Update all theme toggle elements to reflect current theme
     */
    updateToggleElements() {
        const toggles = document.querySelectorAll('[data-theme-toggle]');
        toggles.forEach(toggle => {
            if (toggle.type === 'checkbox') {
                toggle.checked = this.theme === DARK_THEME;
            }
        });
    }

    /**
     * Setup event listeners for theme toggles
     */
    setupEventListeners() {
        const toggles = document.querySelectorAll('[data-theme-toggle]');
        toggles.forEach(toggle => {
            toggle.addEventListener('change', () => this.toggleTheme());
        });

        // Listen for system theme changes
        if (window.matchMedia) {
            window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', (e) => {
                // Only update if user hasn't set a preference
                if (!localStorage.getItem(THEME_KEY)) {
                    this.theme = e.matches ? DARK_THEME : LIGHT_THEME;
                    this.applyTheme();
                }
            });
        }
    }

    /**
     * Get current theme
     */
    getCurrentTheme() {
        return this.theme;
    }

    /**
     * Check if dark mode is active
     */
    isDarkMode() {
        return this.theme === DARK_THEME;
    }
}

// Initialize theme switcher when DOM is ready
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => {
        window.themeSwitcher = new ThemeSwitcher();
    });
} else {
    window.themeSwitcher = new ThemeSwitcher();
}
