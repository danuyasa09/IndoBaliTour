// Enhance data-entry forms only; filters, deletes, login and status actions are untouched.
export function initAdminFormActions() {
    if (!document.body.classList.contains('admin-panel') || !/\/admin\/finance(?:\/|$)/.test(window.location.pathname)) return;

    function enhance(form) {
        if (form.dataset.saveActionsReady || (form.method || 'get').toLowerCase() !== 'post') return;
        const save = [...form.querySelectorAll('button')].find(button =>
            button.type === 'submit' && /\bsimpan\b/i.test(button.textContent));
        if (!save) return;
        form.dataset.saveActionsReady = 'true';

        const footer = save.parentElement;
        footer.classList.add('flex', 'flex-wrap', 'items-center', 'justify-end', 'gap-3');
        let cancel = [...footer.querySelectorAll('a, button')].find(button => /\bbatal\b/i.test(button.textContent));
        if (!cancel) {
            cancel = document.createElement('button');
            cancel.type = 'button';
            cancel.textContent = 'Batal';
            cancel.className = 'px-5 py-2.5 rounded-lg border border-gray-300 text-gray-700 text-sm font-medium hover:bg-gray-50';
            cancel.addEventListener('click', () => { window.location.href = window.location.pathname.replace(/\/(create|[^/]+\/edit)\/?$/, ''); });
        }

        save.textContent = 'Simpan';
        save.name = '_save_action';
        save.value = 'close';
        const add = document.createElement('button');
        add.type = 'submit';
        add.name = '_save_action';
        add.value = 'add';
        add.textContent = 'Simpan dan Tambah';
        add.className = 'px-5 py-2.5 rounded-lg border border-brand-red text-brand-red hover:bg-red-50 text-sm font-semibold transition-colors';
        footer.append(cancel, add, save);

        const notice = document.createElement('div');
        notice.className = 'text-sm whitespace-pre-line';
        notice.setAttribute('role', 'status');
        notice.setAttribute('aria-live', 'polite');
        footer.before(notice);
        let saving = false;
        form.addEventListener('submit', async event => {
            if (saving) { event.preventDefault(); return; }
            if (event.submitter !== add) return;
            event.preventDefault();
            const data = new FormData(form);
            data.set('_save_action', 'add');
            saving = true;
            add.disabled = save.disabled = true;
            notice.textContent = 'Menyimpan…';
            try {
                const response = await fetch(form.action, {
                    method: 'POST', body: data,
                    redirect: 'error',
                    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                });
                if (!(response.headers.get('content-type') || '').includes('application/json')) {
                    throw new Error('Sesi mungkin telah berakhir. Muat ulang halaman sebelum mencoba lagi.');
                }
                const result = await response.json();
                if (!response.ok) {
                    const errors = Object.values(result.errors || {}).flat().join('\n');
                    throw new Error(errors || result.message || 'Data gagal disimpan.');
                }
                notice.classList.remove('text-red-600');
                notice.classList.add('text-emerald-700');
                notice.textContent = result.message || 'Data berhasil disimpan. Silakan tambah data berikutnya.';
                // Updates retain the current record; only new-entry forms reset for another entry.
                if (!['PUT', 'PATCH'].includes(String(data.get('_method')).toUpperCase())) {
                    form.reset();
                    form.querySelectorAll('input:not([type="hidden"]):not([type="file"]), select, textarea').forEach(input => {
                        input.dispatchEvent(new Event('input', { bubbles: true }));
                        input.dispatchEvent(new Event('change', { bubbles: true }));
                    });
                    if (window.jQuery?.fn?.summernote) {
                        window.jQuery(form).find('textarea').each(function () {
                            if (window.jQuery(this).next('.note-editor').length) window.jQuery(this).summernote('code', this.value);
                        });
                    }
                }
            } catch (error) {
                notice.classList.remove('text-emerald-700');
                notice.classList.add('text-red-600');
                notice.textContent = error.message || 'Koneksi bermasalah. Periksa apakah data sudah tersimpan sebelum mencoba lagi.';
            } finally {
                saving = false;
                add.disabled = save.disabled = false;
            }
        });
    }

    document.querySelectorAll('form').forEach(enhance);
    // Alpine templates (for example the payment modal) may insert forms later.
    new MutationObserver(records => {
        records.forEach(record => record.addedNodes.forEach(node => {
            if (!(node instanceof Element)) return;
            if (node.matches('form')) enhance(node);
            node.querySelectorAll('form').forEach(enhance);
        }));
    }).observe(document.body, { childList: true, subtree: true });
}
