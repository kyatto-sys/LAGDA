// ============================================================
// JS: FORM ENHANCEMENTS — searchable dropdowns + phone masks.
//
// SEARCHABLE SELECT
//   Replaces every native <select> that carries
//   [data-searchable-select] with a text input + scrollable
//   dropdown list.  The student can TYPE to narrow the options
//   or SCROLL and click.  A hidden native <select> still holds
//   the value so the form submission is unchanged.
//
// PHONE MASK
//   Every input carrying [data-phone-mask] gets a visual "+63"
//   prefix and an auto-formatted display (9XX XXX XXXX).  A
//   hidden sibling input named after the original carries the
//   11-digit value (09XXXXXXXXX) so the server never sees a
//   different format.
// ============================================================

/* ─── Searchable Select ──────────────────────────────────────── */

class SearchableSelect {
    constructor(originalSelect) {
        this.select = originalSelect;
        this.options = Array.from(originalSelect.options)
            .filter(o => !o.disabled && o.value !== '')
            .map(o => ({ value: o.value, label: o.textContent.trim() }));
        this.placeholder = originalSelect.querySelector('option[disabled]')?.textContent?.trim() || 'Select…';
        this.selectedIndex = originalSelect.selectedIndex;
        this.activeIndex = -1;

        this._build();
        this._bind();
        this._syncFromSelect();
    }

    _build() {
        // Wrapper
        this.container = document.createElement('div');
        this.container.className = 'search-select';

        // Visible text input
        this.input = document.createElement('input');
        this.input.type = 'text';
        this.input.className = 'search-select__input';
        this.input.placeholder = this.placeholder;
        this.input.autocomplete = 'off';
        this.input.setAttribute('role', 'combobox');
        this.input.setAttribute('aria-expanded', 'false');
        this.input.setAttribute('aria-haspopup', 'listbox');

        // Chevron icon
        this.chevron = document.createElement('span');
        this.chevron.className = 'search-select__chevron';
        this.chevron.innerHTML = '<svg width="12" height="8" viewBox="0 0 14 8" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M1 1l6 6 6-6" stroke="currentColor" stroke-width="2" fill="none"/></svg>';

        // Dropdown list
        this.dropdown = document.createElement('div');
        this.dropdown.className = 'search-select__dropdown';
        this.dropdown.setAttribute('role', 'listbox');

        // Build option elements
        this.optionEls = this.options.map((opt, i) => {
            const div = document.createElement('div');
            div.className = 'search-select__option';
            div.textContent = opt.label;
            div.dataset.index = i;
            div.setAttribute('role', 'option');
            div.addEventListener('mousedown', (e) => {
                e.preventDefault(); // keep focus on input
                this._select(i);
            });
            this.dropdown.appendChild(div);
            return div;
        });

        this.container.appendChild(this.input);
        this.container.appendChild(this.chevron);
        this.container.appendChild(this.dropdown);

        // Hide the original select (still submits the form)
        this.select.style.display = 'none';
        this.select.parentNode.insertBefore(this.container, this.select);
    }

    _bind() {
        // Open on focus / click
        this.input.addEventListener('focus', () => this._open());

        // Filter as the student types
        this.input.addEventListener('input', () => {
            this._open();
            this._filter(this.input.value);
        });

        // Keyboard navigation
        this.input.addEventListener('keydown', (e) => {
            const visible = this._visibleIndices();
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                this.activeIndex = visible.length ? visible[Math.min(this._activeVisiblePos(visible) + 1, visible.length - 1)] : -1;
                this._highlightActive(visible);
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                this.activeIndex = visible.length ? visible[Math.max(this._activeVisiblePos(visible) - 1, 0)] : -1;
                this._highlightActive(visible);
            } else if (e.key === 'Enter') {
                e.preventDefault();
                if (this.activeIndex >= 0) {
                    this._select(this.activeIndex);
                } else if (visible.length === 1) {
                    this._select(visible[0]);
                }
            } else if (e.key === 'Escape') {
                this._close();
                this.input.blur();
            }
        });

        // Close on outside click
        document.addEventListener('click', (e) => {
            if (!this.container.contains(e.target) && e.target !== this.select) {
                this._close();
            }
        });

        // Re-sync when the native select changes programmatically
        this.select.addEventListener('change', () => {
            this._refreshOptions();
            this._syncFromSelect();
        });

        // Watch for option changes (e.g. city select repopulated after a
        // province is chosen — the change event fires on the province, not
        // the city, so we need a MutationObserver to catch it).
        this._observer = new MutationObserver(() => {
            this._refreshOptions();
            this._syncFromSelect();
        });
        this._observer.observe(this.select, { childList: true, subtree: true });
    }

    _refreshOptions() {
        this.options = Array.from(this.select.options)
            .filter(o => !o.disabled && o.value !== '')
            .map(o => ({ value: o.value, label: o.textContent.trim() }));

        // Rebuild the dropdown option elements
        this.dropdown.querySelectorAll('.search-select__option').forEach(el => el.remove());
        this.optionEls = this.options.map((opt, i) => {
            const div = document.createElement('div');
            div.className = 'search-select__option';
            div.textContent = opt.label;
            div.dataset.index = i;
            div.setAttribute('role', 'option');
            div.addEventListener('mousedown', (e) => {
                e.preventDefault();
                this._select(i);
            });
            this.dropdown.appendChild(div);
            return div;
        });
    }

    _open() {
        this.container.classList.add('search-select--open');
        this.input.setAttribute('aria-expanded', 'true');
        this._filter(this.input.value);
    }

    _close() {
        this.container.classList.remove('search-select--open');
        this.input.setAttribute('aria-expanded', 'false');
        this.activeIndex = -1;
        this.optionEls.forEach(el => el.classList.remove('search-select__option--active'));
        // Restore the display text to the selected label
        this._syncFromSelect();
    }

    _filter(query) {
        const q = query.toLowerCase().trim();
        let hasVisible = false;
        this.optionEls.forEach((el, i) => {
            const match = !q || this.options[i].label.toLowerCase().includes(q);
            el.style.display = match ? '' : 'none';
            if (match) hasVisible = true;
        });
        // No-results message
        if (!this.noResultsEl) {
            this.noResultsEl = document.createElement('div');
            this.noResultsEl.className = 'search-select__no-results';
            this.noResultsEl.textContent = 'No matches found';
            this.dropdown.appendChild(this.noResultsEl);
        }
        this.noResultsEl.style.display = hasVisible ? 'none' : '';
        this.activeIndex = -1;
        this.optionEls.forEach(el => el.classList.remove('search-select__option--active'));
    }

    _visibleIndices() {
        return this.optionEls
            .map((el, i) => el.style.display !== 'none' ? i : -1)
            .filter(i => i >= 0);
    }

    _activeVisiblePos(visible) {
        const pos = visible.indexOf(this.activeIndex);
        return pos >= 0 ? pos : -1;
    }

    _highlightActive(visible) {
        this.optionEls.forEach(el => el.classList.remove('search-select__option--active'));
        if (this.activeIndex >= 0 && this.optionEls[this.activeIndex]) {
            this.optionEls[this.activeIndex].classList.add('search-select__option--active');
            this.optionEls[this.activeIndex].scrollIntoView({ block: 'nearest' });
        }
    }

    _select(index) {
        const opt = this.options[index];
        if (!opt) return;
        this.select.value = opt.value;
        this.select.dispatchEvent(new Event('change', { bubbles: true }));
        this.input.value = opt.label;
        this.optionEls.forEach(el => el.classList.remove('search-select__option--selected'));
        this.optionEls[index].classList.add('search-select__option--selected');
        this._close();
    }

    _syncFromSelect() {
        const val = this.select.value;
        const opt = this.options.find(o => o.value === val);
        if (opt) {
            this.input.value = opt.label;
            this.input.placeholder = this.placeholder;
        } else {
            this.input.value = '';
            this.input.placeholder = this.placeholder;
        }
        // Mark the selected option in the list
        this.optionEls.forEach((el, i) => {
            el.classList.toggle('search-select__option--selected', this.options[i].value === val);
        });
    }
}

/* ─── Phone Mask ─────────────────────────────────────────────── */

function applyPhoneMask(originalInput) {
    const wrapper = document.createElement('div');
    wrapper.className = 'phone-input';

    const prefix = document.createElement('span');
    prefix.className = 'phone-input__prefix';
    prefix.textContent = '+63';

    const display = document.createElement('input');
    display.type = 'text';
    display.className = 'phone-input__field';
    display.placeholder = '9XX XXX XXXX';
    display.inputMode = 'numeric';
    display.autocomplete = 'off';
    display.maxLength = 14; // "917 123 4567" = 13 chars + 1 buffer

    // Carry over validation attributes
    if (originalInput.required) display.required = true;

    wrapper.appendChild(prefix);
    wrapper.appendChild(display);

    // Replace the original input with the wrapper + hidden input
    const hidden = document.createElement('input');
    hidden.type = 'hidden';
    hidden.name = originalInput.name;
    hidden.value = originalInput.value || '';

    originalInput.parentNode.insertBefore(wrapper, originalInput);
    originalInput.parentNode.insertBefore(hidden, wrapper);
    originalInput.remove();

    // Format on input
    display.addEventListener('input', () => {
        // Keep only digits (max 10 for the local part after +63)
        let digits = display.value.replace(/\D/g, '').slice(0, 10);

        // Format: 9XX XXX XXXX
        let formatted = '';
        if (digits.length > 0) formatted += digits.slice(0, 3);
        if (digits.length > 3) formatted += ' ' + digits.slice(3, 6);
        if (digits.length > 6) formatted += ' ' + digits.slice(6, 10);
        display.value = formatted;

        // Store the 11-digit value (0 + 10 digits) in the hidden input
        hidden.value = digits.length === 10 ? '0' + digits : digits;
    });

    // Restore display from the hidden value on load
    if (hidden.value) {
        const digits = hidden.value.replace(/\D/g, '').replace(/^0/, '').slice(0, 10);
        let formatted = '';
        if (digits.length > 0) formatted += digits.slice(0, 3);
        if (digits.length > 3) formatted += ' ' + digits.slice(3, 6);
        if (digits.length > 6) formatted += ' ' + digits.slice(6, 10);
        display.value = formatted;
    }

    return { wrapper, display, hidden };
}

/* ─── Initialise everything ──────────────────────────────────── */

function initFormEnhancements() {
    // Searchable selects
    document.querySelectorAll('select[data-searchable-select]').forEach(sel => {
        // Avoid double-init
        if (sel.dataset.ssInit) return;
        sel.dataset.ssInit = '1';
        new SearchableSelect(sel);
    });

    // Phone masks
    document.querySelectorAll('input[data-phone-mask]').forEach(inp => {
        if (inp.dataset.pmInit) return;
        inp.dataset.pmInit = '1';
        applyPhoneMask(inp);
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initFormEnhancements);
} else {
    initFormEnhancements();
}
