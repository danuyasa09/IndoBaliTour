// Keep the original numeric input as the source for Alpine, validation and submission.
// Only its visible companion uses Indonesian thousands/decimal separators.
export function formatMoney(raw) {
    if (raw === '' || raw == null) return '';
    const match = String(raw).match(/^(-?)(\d*)(?:\.(\d*))?$/);
    if (!match) return '';
    const integer = (match[2] || '0').replace(/^0+(?=\d)/, '');
    return match[1] + integer.replace(/\B(?=(\d{3})+(?!\d))/g, '.')
        + (match[3] !== undefined ? ',' + match[3] : '');
}

export function parseMoney(display) {
    const value = String(display).trim();
    const negative = value.startsWith('-') ? '-' : '';
    const parts = value.replace(/\./g, '').replace(/[^\d,]/g, '').split(',');
    if (!parts[0] && parts.length === 1) return '';
    return negative + (parts[0] || '0') + (parts.length > 1 ? '.' + parts.slice(1).join('').slice(0, 2) : '');
}

export function isMoneyField(name) {
    return /^(?:price|harga|amount|unit_price|paid_amount|opening_balance|price_per_pax|total_amount|payment_amount|custom_cost_amount|cost_[a-z_]+)(?:_display)?(?:\[\])?$/.test(name);
}

export function initMoneyInputs(root = document) {
    const connect = (original) => {
        if (original.dataset.moneyConnected || !isMoneyField(original.name)) return;
        if (!['number', 'text'].includes(original.type)) return;
        original.inputMode = 'decimal';
        // Existing formatted fields already have their own raw inputs and handlers.
        if (original.type !== 'number') return;
        original.dataset.moneyConnected = 'true';

        const display = document.createElement('input');
        display.type = 'text';
        display.inputMode = 'decimal';
        display.className = original.className;
        display.placeholder = original.placeholder ? original.placeholder.replace(/\d{4,}/g, formatMoney) : '0';
        display.autocomplete = 'off';
        display.dataset.moneyDisplay = 'true';
        display.setAttribute('aria-label', original.getAttribute('aria-label') || original.closest('label')?.childNodes[0]?.textContent?.trim() || original.name);
        original.insertAdjacentElement('afterend', display);
        original.style.display = 'none';
        original.tabIndex = -1;

        let editing = false;
        const sync = () => {
            if (!editing) display.value = formatMoney(original.value);
            display.disabled = original.disabled;
            display.readOnly = original.readOnly;
            display.required = original.required;
            display.setCustomValidity(original.validationMessage);
        };
        // Alpine writes to .value for x-model updates, including calculated amounts.
        const descriptor = Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, 'value');
        Object.defineProperty(original, 'value', {
            configurable: true,
            get() { return descriptor.get.call(this); },
            set(value) { descriptor.set.call(this, value); sync(); },
        });
        display.addEventListener('input', () => {
            const digitsBeforeCaret = display.value.slice(0, display.selectionStart).replace(/\./g, '').length;
            const raw = parseMoney(display.value);
            editing = true;
            original.value = raw.endsWith('.') ? raw.slice(0, -1) : raw;
            original.dispatchEvent(new Event('input', { bubbles: true }));
            editing = false;
            display.value = formatMoney(raw);
            let position = 0;
            let count = 0;
            while (position < display.value.length && count < digitsBeforeCaret) {
                if (display.value[position] !== '.') count++;
                position++;
            }
            display.setSelectionRange(position, position);
            display.setCustomValidity(original.validationMessage);
        });
        display.addEventListener('change', () => {
            original.dispatchEvent(new Event('change', { bubbles: true }));
            sync();
        });
        original.addEventListener('input', sync);
        original.addEventListener('change', sync);
        original.addEventListener('invalid', (event) => {
            event.preventDefault();
            display.setCustomValidity(original.validationMessage);
            display.reportValidity();
        });
        original.addEventListener('focus', () => display.focus());
        new MutationObserver(sync).observe(original, { attributes: true, attributeFilter: ['disabled', 'readonly', 'required', 'value', 'min', 'max'] });
        original.form?.addEventListener('reset', () => queueMicrotask(() => {
            display.setCustomValidity('');
            sync();
        }));
        sync();
    };

    root.querySelectorAll('input[name]').forEach(connect);
    new MutationObserver((mutations) => {
        for (const mutation of mutations) {
            for (const node of mutation.addedNodes) {
                if (!(node instanceof Element)) continue;
                if (node.matches('input[name]')) connect(node);
                node.querySelectorAll('input[name]').forEach(connect);
            }
        }
    }).observe(root.documentElement || root, { childList: true, subtree: true });
}
