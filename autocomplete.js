/**
 * Autocomplete - Provides autosuggest/autocomplete for search inputs
 * Features: Debounced API calls, keyboard navigation, click selection
 */

class Autocomplete {
    constructor(inputSelector, options = {}) {
        this.input = typeof inputSelector === 'string' 
            ? document.querySelector(inputSelector) 
            : inputSelector;
        
        if (!this.input) {
            console.error('Autocomplete: Input element not found');
            return;
        }

        this.options = {
            apiEndpoint: options.apiEndpoint || 'autocomplete_api.php',
            type: options.type || 'students',
            minChars: options.minChars || 2,
            maxResults: options.maxResults || 10,
            debounceDelay: options.debounceDelay || 300,
            onSelect: options.onSelect || null,
            ...options
        };

        this.debounceTimer = null;
        this.selectedIndex = -1;
        this.suggestions = [];
        this.container = null;
        this.isOpen = false;

        this.init();
    }

    /**
     * Initialize autocomplete
     */
    init() {
        // Create suggestions container
        this.createSuggestionsContainer();

        // Add event listeners
        this.input.addEventListener('input', (e) => this.handleInput(e));
        this.input.addEventListener('keydown', (e) => this.handleKeydown(e));
        this.input.addEventListener('focus', () => {
            if (this.suggestions.length > 0) {
                this.showSuggestions();
            }
        });

        // Close on blur (with small delay to allow click on suggestion)
        this.input.addEventListener('blur', () => {
            setTimeout(() => this.hideSuggestions(), 200);
        });

        // Close on escape
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && this.isOpen) {
                this.hideSuggestions();
                this.input.blur();
            }
        });

        // Close when clicking outside
        document.addEventListener('click', (e) => {
            if (!this.container.contains(e.target) && !this.input.contains(e.target)) {
                this.hideSuggestions();
            }
        });
    }

    /**
     * Create suggestions container
     */
    createSuggestionsContainer() {
        this.container = document.createElement('div');
        this.container.className = 'autocomplete-container';
        this.container.style.display = 'none';

        // Insert after input
        this.input.parentNode.insertBefore(this.container, this.input.nextSibling);
    }

    /**
     * Handle input event
     */
    handleInput(e) {
        const query = e.target.value.trim();

        // Clear debounce timer
        clearTimeout(this.debounceTimer);

        if (query.length < this.options.minChars) {
            this.hideSuggestions();
            return;
        }

        // Debounce API call
        this.debounceTimer = setTimeout(() => {
            this.fetchSuggestions(query);
        }, this.options.debounceDelay);
    }

    /**
     * Handle keyboard navigation
     */
    handleKeydown(e) {
        if (!this.isOpen || this.suggestions.length === 0) {
            if (e.key === 'Enter') {
                e.preventDefault();
            }
            return;
        }

        switch (e.key) {
            case 'ArrowDown':
                e.preventDefault();
                this.selectNext();
                break;
            case 'ArrowUp':
                e.preventDefault();
                this.selectPrev();
                break;
            case 'Enter':
                e.preventDefault();
                if (this.selectedIndex >= 0) {
                    this.selectSuggestion(this.suggestions[this.selectedIndex]);
                }
                break;
            case 'Escape':
                this.hideSuggestions();
                break;
        }
    }

    /**
     * Fetch suggestions from API
     */
    async fetchSuggestions(query) {
        try {
            const params = new URLSearchParams({
                q: query,
                type: this.options.type,
                limit: this.options.maxResults
            });

            const response = await fetch(`${this.options.apiEndpoint}?${params}`);
            
            if (!response.ok) {
                console.error('Autocomplete API error:', response.status);
                this.suggestions = [];
                this.hideSuggestions();
                return;
            }

            this.suggestions = await response.json();
            this.selectedIndex = -1;

            if (this.suggestions.length > 0) {
                this.renderSuggestions();
                this.showSuggestions();
            } else {
                this.hideSuggestions();
            }
        } catch (error) {
            console.error('Autocomplete fetch error:', error);
            this.suggestions = [];
            this.hideSuggestions();
        }
    }

    /**
     * Render suggestions in container
     */
    renderSuggestions() {
        this.container.innerHTML = '';

        const list = document.createElement('ul');
        list.className = 'autocomplete-list';

        this.suggestions.forEach((suggestion, index) => {
            const li = document.createElement('li');
            li.className = 'autocomplete-item';
            li.setAttribute('data-index', index);

            // Highlight matching text
            const display = this.highlightMatch(suggestion.display, this.input.value);

            li.innerHTML = `
                <div class="autocomplete-item-content">
                    <div class="autocomplete-item-label">${display}</div>
                    ${suggestion.meta ? `<div class="autocomplete-item-meta">${suggestion.meta}</div>` : ''}
                </div>
            `;

            li.addEventListener('click', () => this.selectSuggestion(suggestion));
            li.addEventListener('mouseenter', () => this.setSelected(index));

            list.appendChild(li);
        });

        this.container.appendChild(list);
    }

    /**
     * Highlight matching text in suggestion
     */
    highlightMatch(text, query) {
        const regex = new RegExp(`(${this.escapeRegex(query)})`, 'gi');
        return text.replace(regex, '<strong>$1</strong>');
    }

    /**
     * Escape regex special characters
     */
    escapeRegex(str) {
        return str.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
    }

    /**
     * Set selected suggestion
     */
    setSelected(index) {
        this.selectedIndex = index;
        this.updateSelection();
    }

    /**
     * Select next suggestion
     */
    selectNext() {
        if (this.selectedIndex < this.suggestions.length - 1) {
            this.selectedIndex++;
        } else {
            this.selectedIndex = 0;
        }
        this.updateSelection();
    }

    /**
     * Select previous suggestion
     */
    selectPrev() {
        if (this.selectedIndex > 0) {
            this.selectedIndex--;
        } else {
            this.selectedIndex = this.suggestions.length - 1;
        }
        this.updateSelection();
    }

    /**
     * Update visual selection
     */
    updateSelection() {
        const items = this.container.querySelectorAll('.autocomplete-item');
        items.forEach((item, index) => {
            item.classList.toggle('active', index === this.selectedIndex);
            
            // Scroll selected item into view
            if (index === this.selectedIndex) {
                item.scrollIntoView({ block: 'nearest' });
            }
        });
    }

    /**
     * Select a suggestion
     */
    selectSuggestion(suggestion) {
        this.input.value = suggestion.label;
        this.hideSuggestions();

        // Trigger custom callback if provided
        if (this.options.onSelect) {
            this.options.onSelect(suggestion);
        }

        // Trigger input event for form handlers
        this.input.dispatchEvent(new Event('autocomplete-select', { 
            detail: suggestion,
            bubbles: true 
        }));
    }

    /**
     * Show suggestions container
     */
    showSuggestions() {
        this.container.style.display = 'block';
        this.isOpen = true;
    }

    /**
     * Hide suggestions container
     */
    hideSuggestions() {
        this.container.style.display = 'none';
        this.isOpen = false;
        this.selectedIndex = -1;
    }

    /**
     * Clear suggestions
     */
    clear() {
        this.input.value = '';
        this.suggestions = [];
        this.hideSuggestions();
    }

    /**
     * Destroy autocomplete
     */
    destroy() {
        clearTimeout(this.debounceTimer);
        if (this.container && this.container.parentNode) {
            this.container.parentNode.removeChild(this.container);
        }
    }
}

/**
 * Helper function to initialize autocomplete on elements
 */
function initAutocomplete(selector, options = {}) {
    const elements = document.querySelectorAll(selector);
    const instances = [];

    elements.forEach(el => {
        const instance = new Autocomplete(el, options);
        instances.push(instance);
    });

    return instances.length === 1 ? instances[0] : instances;
}

// Auto-initialize if DOM is ready
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => {
        // Initialize autocomplete for elements with data-autocomplete attribute
        document.querySelectorAll('[data-autocomplete]').forEach(el => {
            const type = el.getAttribute('data-autocomplete');
            new Autocomplete(el, { type });
        });
    });
} else {
    document.querySelectorAll('[data-autocomplete]').forEach(el => {
        const type = el.getAttribute('data-autocomplete');
        new Autocomplete(el, { type });
    });
}

// Export for use in other modules
if (typeof module !== 'undefined' && module.exports) {
    module.exports = { Autocomplete, initAutocomplete };
}
