import Alpine from 'alpinejs';

window.Alpine = Alpine;

const syncThemeToggle = () => {
    const isDark = document.documentElement.classList.contains('dark');
    document.querySelectorAll('[data-theme-toggle]').forEach((el) => el.setAttribute('aria-checked', String(isDark)));
};

window.toggleTheme = function () {
    const isDark = document.documentElement.classList.toggle('dark');
    try {
        localStorage.setItem('stegolab-theme', isDark ? 'dark' : 'light');
    } catch (e) { /* storage unavailable (shared hosting) — theme still toggles for this page */ }
    syncThemeToggle();
};

syncThemeToggle();

// Custom dropdown logic for <x-select-dropdown>: wraps the native <select>
// (kept in the DOM and in sync) so form submission/validation is unchanged.
window.selectDropdown = function () {
    return {
        open: false,
        label: '',
        placeholder: 'Pilih…',
        init() {
            this.placeholder = this.$el.dataset.placeholder || this.placeholder;
            this.syncLabel();
            const observer = new MutationObserver(() => {
                this.syncLabel();
                if (this.open) {
                    this.renderMenu();
                }
            });
            observer.observe(this.$refs.select, { childList: true, attributes: true, subtree: true });
        },
        escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text ?? '';
            return div.innerHTML;
        },
        syncLabel() {
            const sel = this.$refs.select;
            this.label = sel?.selectedOptions?.[0]?.textContent?.trim() ?? '';
        },
        renderMenu() {
            const sel = this.$refs.select;
            const menu = this.$refs.menu;
            if (!sel || !menu) {
                return;
            }
            const checkSvg = '<svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6L9 17l-5-5"/></svg>';
            menu.innerHTML = '';
            [...sel.options].forEach((opt) => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.setAttribute('role', 'option');
                btn.dataset.value = opt.value;
                if (opt.disabled) {
                    btn.disabled = true;
                }
                const selected = opt.value === sel.value;
                btn.className = 'flex w-full items-center gap-2 rounded-lg px-2.5 py-2 text-left text-sm transition '
                    + (selected
                        ? 'bg-indigo-50 font-semibold text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-200'
                        : 'text-slate-700 hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-slate-800')
                    + (opt.disabled ? ' opacity-50 cursor-not-allowed' : ' cursor-pointer');
                btn.innerHTML = '<span class="flex-1 truncate">' + this.escapeHtml(opt.text) + '</span>' + (selected ? checkSvg : '');
                menu.appendChild(btn);
            });
        },
        selectFromMenu(event) {
            const btn = event.target.closest('[data-value]');
            if (!btn || btn.disabled) {
                return;
            }
            const sel = this.$refs.select;
            sel.value = btn.dataset.value;
            sel.dispatchEvent(new Event('input', { bubbles: true }));
            sel.dispatchEvent(new Event('change', { bubbles: true }));
            this.syncLabel();
            this.open = false;
            this.$refs.trigger.focus();
        },
        moveFocus(direction) {
            if (!this.open) {
                this.renderMenu();
                this.open = true;
            }
            const items = [...this.$refs.menu.querySelectorAll('button:not([disabled])')];
            if (!items.length) {
                return;
            }
            const idx = items.indexOf(document.activeElement);
            const next = idx === -1 ? 0 : Math.min(items.length - 1, Math.max(0, idx + direction));
            items[next].focus();
        },
    };
};

Alpine.start();
