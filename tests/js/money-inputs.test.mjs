import test from 'node:test';
import assert from 'node:assert/strict';
import { formatMoney, parseMoney, isMoneyField } from '../../resources/js/money-inputs.js';

test('money uses dots every three digits and comma for decimals', () => {
    assert.equal(formatMoney('200000'), '200.000');
    assert.equal(formatMoney('1500000'), '1.500.000');
    assert.equal(formatMoney('1234567.50'), '1.234.567,50');
    assert.equal(formatMoney('0'), '0');
    assert.equal(formatMoney(''), '');
    assert.equal(formatMoney('-200000'), '-200.000');
});

test('submitted amounts stay numeric without losing decimal amounts', () => {
    assert.equal(parseMoney('200.000'), '200000');
    assert.equal(parseMoney('Rp 1.234.567,50'), '1234567.50');
    assert.equal(parseMoney(''), '');
    assert.equal(parseMoney('0,25'), '0.25');
    assert.equal(parseMoney('-200.000'), '-200000');
});

test('only monetary fields are selected', () => {
    for (const name of ['unit_price', 'paid_amount', 'price', 'harga', 'opening_balance', 'cost_bbm_display', 'custom_cost_amount_display[]', 'price_per_pax_display']) {
        assert.equal(isMoneyField(name), true, name);
    }
    for (const name of ['volume', 'pax', 'customer_phone', 'transaction_date', 'harga_detail', 'custom_cost_name[]', 'password', 'hit']) {
        assert.equal(isMoneyField(name), false, name);
    }
});
