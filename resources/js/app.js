import Alpine from 'alpinejs';

window.Alpine = Alpine;

function formatBrazilianDate(event) {
    if (event.inputType?.startsWith('delete')) return;
    const digits = event.target.value.replace(/\D/g, '').slice(0, 8);
    const parts = [digits.slice(0, 2), digits.slice(2, 4), digits.slice(4)].filter(Boolean);
    event.target.value = parts.join('/');
}

function formatBrazilianPhone(field) {
    const original = field.value;
    let digits = original.replace(/\D/g, '');
    if (digits.startsWith('55') && digits.length > 11) digits = digits.slice(2);
    if (digits.startsWith('0') && digits.length > 11) digits = digits.slice(1);
    digits = digits.slice(0, 11);

    const oldCaret = field.selectionStart ?? original.length;
    const digitsBeforeCaret = original.slice(0, oldCaret).replace(/\D/g, '').length;
    let formatted = digits ? `(${digits.slice(0, 2)}` : '';
    if (digits.length > 2) {
        const local = digits.slice(2);
        const firstGroup = local.startsWith('9') ? 5 : 4;
        formatted += `) ${local.slice(0, firstGroup)}`;
        if (local.length > firstGroup) formatted += `-${local.slice(firstGroup)}`;
    }
    field.value = formatted;

    if (document.activeElement === field) {
        let position = 0;
        let count = 0;
        while (position < formatted.length && count < Math.min(digitsBeforeCaret, digits.length)) {
            if (/\d/.test(formatted[position])) count++;
            position++;
        }
        field.setSelectionRange(position, position);
    }
}

Alpine.data('eventCatalog', () => ({
    search: '',
    category: '',
    normalize(value) {
        return String(value ?? '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
    },
    matches(title, category) {
        return (!this.category || category === this.category)
            && this.normalize(title).includes(this.normalize(this.search));
    },
    get matchingCount() {
        return [...document.querySelectorAll('.event-card[data-title]')]
            .filter((card) => this.matches(card.dataset.title, card.dataset.category)).length;
    },
}));

Alpine.data('eventEditor', (initialSchedule, initialWindows, initialBanner, initialStatus) => ({
    status: initialStatus,
    scheduleRows: (initialSchedule ?? []).map((row, index) => ({ ...row, key: `schedule-${index}` })),
    windowRows: (initialWindows ?? []).map((row, index) => ({ ...row, confirmed: String(row.confirmed), key: `window-${index}` })),
    nextKey: 1000,
    bannerPreview: initialBanner,
    bannerName: '',
    formatDate: formatBrazilianDate,
    addSchedule() {
        this.scheduleRows.push({ key: `schedule-${this.nextKey++}`, day: '', time: '', activity: '' });
    },
    addWindow() {
        this.windowRows.push({ key: `window-${this.nextKey++}`, label: '', starts_on: '', ends_on: '', confirmed: '1' });
    },
    bannerChanged(event) {
        const file = event.target.files?.[0];
        if (this.bannerPreview?.startsWith('blob:')) URL.revokeObjectURL(this.bannerPreview);
        this.bannerPreview = initialBanner;
        this.bannerName = '';
        event.target.setCustomValidity('');
        if (!file) return;

        if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
            event.target.setCustomValidity('Escolha uma imagem JPG, PNG ou WebP.');
        } else if (file.size > 5 * 1024 * 1024) {
            event.target.setCustomValidity('A arte deve ter no máximo 5 MB.');
        } else {
            this.bannerPreview = URL.createObjectURL(file);
            const removeBanner = this.$el.querySelector('[name="remove_banner"]');
            if (removeBanner) removeBanner.checked = false;
        }
        this.bannerName = event.target.validationMessage || file.name;
    },
}));

Alpine.data('registrationWizard', (initialStep, shirtPrice) => ({
    step: initialStep,
    submitting: false,
    photoStates: {},
    shirtRequested: document.getElementById('shirt_requested')?.value ?? '',
    shirtQuantity: Number(document.getElementById('shirt_quantity')?.value ?? 1),
    shirtPrice,
    init() {
        this.$nextTick(() => {
            this.$el.querySelectorAll('[data-phone-mask]').forEach((field) => this.formatPhone(field));
        });
    },
    get shirtTotal() {
        const amount = this.shirtPrice * (Number(this.shirtQuantity) || 0);
        return amount.toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });
    },
    formatBirthDate(event) {
        formatBrazilianDate(event);
    },
    formatPhone: formatBrazilianPhone,
    photoChanged(event, key) {
        const previous = this.photoStates[key];
        if (previous?.preview) URL.revokeObjectURL(previous.preview);

        const file = event.target.files?.[0];
        if (!file) {
            event.target.setCustomValidity('');
            this.photoStates[key] = null;
            return;
        }

        let error = '';
        if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
            error = 'Escolha uma imagem JPG, PNG ou WebP.';
        } else if (file.size > 5 * 1024 * 1024) {
            error = 'A foto deve ter no máximo 5 MB.';
        }
        event.target.setCustomValidity(error);
        this.photoStates[key] = {
            name: file.name,
            size: file.size >= 1024 * 1024
                ? `${(file.size / 1024 / 1024).toFixed(1)} MB`
                : `${Math.max(1, Math.round(file.size / 1024))} KB`,
            preview: error ? null : URL.createObjectURL(file),
            error,
        };
    },
    next(event) {
        const section = event.target.closest('form').querySelectorAll('.registration-step')[this.step];
        const fields = section.querySelectorAll('input, select, textarea');
        for (const field of fields) {
            if (field.offsetParent !== null && !field.checkValidity()) {
                field.reportValidity();
                return;
            }
        }
        this.step = Math.min(this.step + 1, 5);
        window.scrollTo({ top: 0, behavior: 'smooth' });
    },
}));

Alpine.data('paymentEditor', (initialStatus) => ({
    status: initialStatus,
    receiptName: '',
    formatDate: formatBrazilianDate,
    onReceiptChange(event) {
        const receipt = event.target.files?.[0];
        this.receiptName = receipt?.name ?? '';
        if (receipt) this.status = 'paid';
    },
    onStatusChange(event) {
        this.status = event.target.value;
        if (this.status !== 'paid') {
            this.receiptName = '';
            this.$refs.receipt.value = '';
        }
    },
}));

Alpine.data('trackingLookup', () => ({
    formatPhone: formatBrazilianPhone,
}));

Alpine.data('copyTrackingCode', () => ({
    copied: false,
    copyError: false,
    async copy() {
        const code = this.$refs.code.textContent.trim();
        let success = false;
        try {
            if (navigator.clipboard?.writeText) {
                await navigator.clipboard.writeText(code);
                success = true;
            }
        } catch {
            // Alguns navegadores bloqueiam a API de clipboard fora de HTTPS.
        }
        if (!success) {
            const selection = window.getSelection();
            const range = document.createRange();
            range.selectNodeContents(this.$refs.code);
            selection.removeAllRanges();
            selection.addRange(range);
            success = document.execCommand('copy');
            if (success) selection.removeAllRanges();
        }
        this.copied = success;
        this.copyError = !success;
    },
}));

Alpine.start();
