import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';
import puppeteer from 'puppeteer';

const source = (await readFile(new URL('../resources/js/admin-form-actions.js', import.meta.url), 'utf8'))
    .replace('export function', 'function');
const browser = await puppeteer.launch({ headless: true });
try {
    const page = await browser.newPage();
    await page.setRequestInterception(true);
    page.on('request', request => request.respond({ status: 200, contentType: 'text/html', body: '<html><body></body></html>' }));
    await page.goto('http://localhost/admin/finance');
    await page.setContent(`<body class="admin-panel"><form method="POST" action="/admin/finance/programs">
        <input name="title" required><div><button type="button">Batal</button><button type="submit">Simpan Program</button></div>
    </form></body>`);
    await page.evaluate(source + ';initAdminFormActions();');
    assert.deepEqual(await page.$$eval('button', buttons => buttons.map(button => button.textContent)), ['Batal', 'Simpan dan Tambah', 'Simpan']);
    await page.evaluate(() => {
        window.fetch = async (_url, options) => {
            window.submittedAction = options.body.get('_save_action');
            return new Response(JSON.stringify({ message: 'Berhasil' }), { headers: { 'Content-Type': 'application/json' } });
        };
    });
    await page.type('input', 'Program Baru');
    await page.click('button[value="add"]');
    await page.waitForFunction(() => document.querySelector('[role="status"]').textContent === 'Berhasil');
    assert.equal(await page.$eval('input', input => input.value), '');
    assert.equal(await page.evaluate(() => window.submittedAction), 'add');
    assert.equal(page.url(), 'http://localhost/admin/finance');
    await page.evaluate(() => {
        window.fetch = async () => new Response(JSON.stringify({ message: 'Nominal salah', errors: {} }), {
            status: 422, headers: { 'Content-Type': 'application/json' },
        });
    });
    await page.type('input', 'Jangan Hilang');
    await page.click('button[value="add"]');
    await page.waitForFunction(() => document.querySelector('[role="status"]').textContent === 'Nominal salah');
    assert.equal(await page.$eval('input', input => input.value), 'Jangan Hilang');
    assert.equal(await page.$eval('button[value="add"]', button => button.disabled), false);

    await page.goto('http://localhost/admin/tours/create');
    await page.setContent('<body class="admin-panel"><form method="POST"><button type="submit">Simpan Tour</button></form></body>');
    await page.evaluate(source + ';initAdminFormActions();');
    assert.equal(await page.$$eval('button', buttons => buttons.length), 1);
    console.log('PASS: urutan tombol, simpan dan tambah, reset form, validasi, dan pembatasan halaman Keuangan.');
} finally {
    await browser.close();
}
