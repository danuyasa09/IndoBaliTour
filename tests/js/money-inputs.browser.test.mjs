import test from 'node:test';
import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';
import puppeteer from 'puppeteer';

test('formatted input retains raw values, events, validation and dynamic fields', async () => {
    const browser = await puppeteer.launch({ headless: true });
    try {
        const page = await browser.newPage();
        await page.setContent('<form><input type="number" name="unit_price" min="0.01" max="999999999999" step="0.01" required value="200000"><input type="number" name="volume" value="2"></form>');
        const source = await readFile(new URL('../../resources/js/money-inputs.js', import.meta.url), 'utf8');
        await page.addScriptTag({ content: source.replaceAll('export ', '') + '\ninitMoneyInputs();' });
        assert.equal(await page.$eval('[data-money-display]', el => el.value), '200.000');
        await page.$eval('[data-money-display]', el => {
            el.value = '1.234.567,50';
            el.dispatchEvent(new Event('input', { bubbles: true }));
        });
        assert.equal(await page.$eval('[name="unit_price"]', el => el.value), '1234567.50');
        assert.equal(await page.$eval('form', el => new FormData(el).get('unit_price')), '1234567.50');
        assert.equal(await page.$eval('[name="volume"]', el => el.type), 'number');
        await page.$eval('[name="unit_price"]', el => { el.value = '500000'; });
        assert.equal(await page.$eval('[data-money-display]', el => el.value), '500.000');
        await page.$eval('[data-money-display]', el => {
            el.value = '0';
            el.dispatchEvent(new Event('input', { bubbles: true }));
        });
        assert.equal(await page.$eval('form', el => el.checkValidity()), false);
        await page.$eval('form', el => el.insertAdjacentHTML('beforeend', '<input type="number" name="paid_amount" value="100000">'));
        await page.waitForFunction(() => document.querySelectorAll('[data-money-display]').length === 2);
        assert.equal(await page.$$eval('[data-money-display]', els => els[1].value), '100.000');
    } finally {
        await browser.close();
    }
});
