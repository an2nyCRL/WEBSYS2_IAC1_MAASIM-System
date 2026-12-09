import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.data('workspace', () => ({
    navOpen: false,
    isMobile: window.innerWidth <= 760,
    openNavigation() {
        this.navOpen = true;
        document.body.style.overflow = 'hidden';
        this.$nextTick(() => this.$refs.navFirstLink.focus());
    },
    closeNavigation() {
        const wasOpen = this.navOpen;
        this.navOpen = false;
        document.body.style.overflow = '';
        if (wasOpen && this.isMobile) {
            this.$nextTick(() => this.$refs.menuToggle.focus());
        }
    },
    resize() {
        this.isMobile = window.innerWidth <= 760;
        if (!this.isMobile) {
            this.navOpen = false;
            document.body.style.overflow = '';
        }
    },
    trapNavigation(event) {
        if (!this.isMobile || !this.navOpen || event.key !== 'Tab') return;
        const links = [...this.$refs.navigation.querySelectorAll('a[href], button:not([disabled])')]
            .filter(element => element.getClientRects().length);
        const first = links[0];
        const last = links.at(-1);
        if (event.shiftKey && document.activeElement === first) {
            event.preventDefault();
            last?.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault();
            first?.focus();
        }
    },
}));

Alpine.data('preferences', () => ({
    prefs: { theme: 'light', textSize: 'normal', density: 'comfortable', contrast: 'standard', motion: 'standard' },
    highContrast: false,
    reduceMotion: false,
    message: '',
    init() {
        try {
            Object.assign(this.prefs, JSON.parse(localStorage.getItem('maasim.prefs') || '{}'));
        } catch {}
        this.highContrast = this.prefs.contrast === 'more';
        this.reduceMotion = this.prefs.motion === 'reduce';
        window.matchMedia?.('(prefers-color-scheme: dark)').addEventListener?.('change', () => {
            if (this.prefs.theme === 'system') this.apply();
        });
    },
    apply() {
        const root = document.documentElement;
        const set = (name, value, on) => on ? root.setAttribute(name, value) : root.removeAttribute(name);
        const dark = this.prefs.theme === 'dark'
            || (this.prefs.theme === 'system' && window.matchMedia?.('(prefers-color-scheme: dark)').matches);
        set('data-theme', 'dark', dark);
        set('data-contrast', 'more', this.prefs.contrast === 'more');
        set('data-motion', 'reduce', this.prefs.motion === 'reduce');
        set('data-text', this.prefs.textSize, ['large', 'larger'].includes(this.prefs.textSize));
        set('data-density', 'compact', this.prefs.density === 'compact');
    },
    save() {
        this.prefs.contrast = this.highContrast ? 'more' : 'standard';
        this.prefs.motion = this.reduceMotion ? 'reduce' : 'standard';
        this.apply();
        try {
            localStorage.setItem('maasim.prefs', JSON.stringify(this.prefs));
            this.message = 'Saved on this device.';
        } catch {
            this.message = 'Applied for this visit. This browser would not let us save it.';
        }
    },
    reset() {
        this.prefs = { theme: 'light', textSize: 'normal', density: 'comfortable', contrast: 'standard', motion: 'standard' };
        this.highContrast = false;
        this.reduceMotion = false;
        this.save();
        this.message = 'Settings reset to defaults.';
    },
}));

Alpine.data('assetLibrary', () => ({
    view: 'grid',
    init() {
        try {
            this.view = localStorage.getItem('maasim.libraryView') === 'list' ? 'list' : 'grid';
        } catch {}
    },
    setView(value) {
        this.view = value === 'list' ? 'list' : 'grid';
        try {
            localStorage.setItem('maasim.libraryView', this.view);
        } catch {}
    },
}));

Alpine.data('filePicker', () => ({
    fileName: '',
    fileSize: '',
    dragging: false,
    error: '',
    previewUrl: '',
    update(files) {
        this.resetPreview();
        this.error = '';
        this.$refs.fileInput.setCustomValidity('');
        const file = files?.[0];
        if (!file) {
            this.fileName = '';
            this.fileSize = '';
            return;
        }
        const extension = file.name.split('.').pop().toLowerCase();
        if (!['jpg', 'jpeg', 'png', 'webp', 'gif', 'pdf', 'mp4', 'mov'].includes(extension)) {
            this.error = 'Choose a JPG, PNG, WEBP, GIF, PDF, MP4, or MOV file.';
        } else if (file.size > 50 * 1024 * 1024) {
            this.error = 'This file is larger than 50 MiB. Choose a smaller file.';
        } else if (file.size === 0) {
            this.error = 'This file is empty. Choose another file.';
        }
        if (this.error) {
            this.fileName = '';
            this.fileSize = '';
            this.$refs.fileInput.value = '';
            this.$refs.fileInput.setCustomValidity(this.error);
            return;
        }
        this.fileName = file.name;
        this.fileSize = file.size < 1024 * 1024
            ? `${Math.max(1, Math.round(file.size / 1024))} KiB`
            : `${(file.size / 1024 / 1024).toFixed(1)} MiB`;
        if (['jpg', 'jpeg', 'png', 'webp', 'gif'].includes(extension)) {
            this.previewUrl = URL.createObjectURL(file);
        }
    },
    drop(event) {
        this.dragging = false;
        const file = event.dataTransfer?.files?.[0];
        if (!file) return;
        const transfer = new DataTransfer();
        transfer.items.add(file);
        this.$refs.fileInput.files = transfer.files;
        this.$refs.fileInput.dispatchEvent(new Event('change', { bubbles: true }));
    },
    resetPreview() {
        if (this.previewUrl) URL.revokeObjectURL(this.previewUrl);
        this.previewUrl = '';
    },
    clear() {
        this.resetPreview();
        this.fileName = '';
        this.fileSize = '';
        this.error = '';
        this.$refs.fileInput.value = '';
        this.$refs.fileInput.setCustomValidity('');
        this.$refs.browseFiles.focus();
    },
    destroy() {
        this.resetPreview();
    },
}));

Alpine.data('clipboard', () => ({
    copied: false,
    error: '',
    async copy(value) {
        this.copied = false;
        this.error = '';
        try {
            await navigator.clipboard.writeText(value.trim());
            this.copied = true;
        } catch {
            this.error = 'Select the text and copy it with Ctrl+C or Command+C.';
        }
    },
}));

Alpine.start();

function revealPanel(target, focus = true) {
    if (!target) return;
    let current = target;
    while (current) {
        if (current instanceof HTMLDetailsElement) current.open = true;
        current = current.parentElement;
    }
    requestAnimationFrame(() => {
        target.scrollIntoView({ block: 'nearest' });
        if (!focus) return;
        const field = [...target.querySelectorAll('input:not([type="hidden"]), select, textarea')]
            .find(element => !element.disabled && element.getClientRects().length);
        const destination = field || target.querySelector('summary') || target;
        if (!destination.matches('a, button, input, select, textarea, summary, [tabindex]')) {
            destination.setAttribute('tabindex', '-1');
        }
        destination.focus({ preventScroll: true });
    });
}

function revealHash() {
    if (!window.location.hash) return;
    try {
        revealPanel(document.getElementById(decodeURIComponent(window.location.hash.slice(1))));
    } catch {}
}

document.addEventListener('click', event => {
    const opener = event.target.closest('[data-open-panel]');
    if (opener) {
        const panel = document.getElementById(opener.dataset.openPanel);
        if (panel) {
            event.preventDefault();
            revealPanel(panel);
        }
        return;
    }
    const closer = event.target.closest('[data-close-panel]');
    if (closer) {
        const panel = closer.closest('details');
        if (panel) {
            panel.open = false;
            panel.querySelector('summary')?.focus();
        }
        return;
    }
    const anchor = event.target.closest('a[href^="#"]');
    if (anchor && anchor.hash.length > 1) {
        try {
            revealPanel(document.getElementById(decodeURIComponent(anchor.hash.slice(1))));
        } catch {}
    }
});

document.addEventListener('invalid', event => {
    let parent = event.target.parentElement;
    while (parent) {
        if (parent instanceof HTMLDetailsElement) parent.open = true;
        parent = parent.parentElement;
    }
}, true);

window.addEventListener('hashchange', revealHash);
if (!document.getElementById('form-errors')) revealHash();

const submittingForms = new Map();

document.addEventListener('submit', event => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || event.defaultPrevented) return;
    if (form.dataset.confirm && !window.confirm(form.dataset.confirm)) {
        event.preventDefault();
        return;
    }
    if (form.method.toLowerCase() !== 'post') return;
    if (submittingForms.has(form)) {
        event.preventDefault();
        return;
    }
    const buttons = [...form.querySelectorAll('button[type="submit"], button:not([type]), input[type="submit"]')];
    submittingForms.set(form, buttons);
    form.setAttribute('aria-busy', 'true');
    buttons.forEach(button => button.setAttribute('aria-disabled', 'true'));
    const status = document.createElement('p');
    status.className = 'submit-status';
    status.setAttribute('role', 'status');
    status.textContent = form.querySelector('input[type="file"]')?.files?.length
        ? 'Uploading your file. Keep this page open.'
        : 'Saving. Please wait…';
    form.append(status);
});

window.addEventListener('pageshow', () => {
    submittingForms.forEach((buttons, form) => {
        form.removeAttribute('aria-busy');
        form.querySelector('.submit-status')?.remove();
        buttons.forEach(button => button.removeAttribute('aria-disabled'));
    });
    submittingForms.clear();
});
