import assert from 'node:assert/strict';
import fs from 'node:fs';
import test from 'node:test';
import vm from 'node:vm';

const source = fs.readFileSync(new URL('../../resources/views/admin/categories/partials/edit-form.blade.php', import.meta.url), 'utf8');
const script = source.match(/<script>([\s\S]*?)<\/script>/)[1];

function node(attributes = {}) {
    const events = new Map();
    const classes = new Set();
    return {
        dataset: {}, value: '', checked: false, disabled: false, hidden: false,
        textContent: '', open: false,
        classList: {
            add: (...names) => names.forEach(name => classes.add(name)),
            remove: (...names) => names.forEach(name => classes.delete(name)),
            toggle: (name, enabled) => enabled ? classes.add(name) : classes.delete(name),
            contains: name => classes.has(name),
        },
        addEventListener(name, listener) {
            if (!events.has(name)) events.set(name, []);
            events.get(name).push(listener);
        },
        fire(name, event = {}) { events.get(name)?.forEach(listener => listener(event)); },
        listenerCount: name => events.get(name)?.length ?? 0,
        getAttribute: name => attributes[name] ?? null,
        setAttribute: (name, value) => { attributes[name] = value; },
        removeAttribute: name => { delete attributes[name]; },
        checkValidity: () => true,
        showModal() { this.open = true; },
        close() { this.open = false; this.fire('close'); },
        focus() {},
    };
}

function modal({ onLoad = false, root = false, ancestorsActive = true, oldStatus = 'active', savedStatus = 'active' } = {}) {
    const dialog = node();
    dialog.dataset = {
        openOnLoad: String(onLoad), editingIsRoot: String(root),
        editingAncestorsActive: String(ancestorsActive), editingCategoryId: '1', editingSavedStatus: savedStatus,
    };
    const active = Object.assign(node(), { value: 'active', checked: oldStatus === 'active' });
    const inactive = Object.assign(node(), { value: 'inactive', checked: oldStatus === 'inactive' });
    const form = node({ action: '/admin/categories/1' });
    const rootNote = node();
    const ancestorNote = node();
    const inactiveLabel = node();
    const description = Object.assign(node(), { value: 'Mô tả đã nhập' });
    const submit = node();
    const saved = Object.assign(node(), { value: savedStatus, disabled: true });
    const elements = new Map([
        ['[data-category-edit-form]', form], ['[data-edit-category-id]', node()],
        ['[data-edit-category-name]', node()], ['[data-edit-category-path]', node()],
        ['[data-edit-status-group]', node()], ['#edit-category-status-active', active],
        ['#edit-category-status-inactive', inactive], ['[data-edit-status-inactive-label]', inactiveLabel],
        ['[data-edit-root-note]', rootNote], ['[data-edit-ancestor-note]', ancestorNote],
        ['[data-edit-category-description]', description], ['[data-edit-description-count]', node()],
        ['[data-category-edit-submit]', submit], ['[data-edit-category-saved-status]', saved],
    ]);
    dialog.querySelector = selector => elements.get(selector) ?? null;
    dialog.querySelectorAll = selector => selector === '[data-edit-category-status]' ? [active, inactive] : [];
    const document = node();
    document.getElementById = id => id === 'edit-category-dialog' ? dialog : null;
    document.querySelectorAll = () => [];
    document.contains = () => true;
    const window = node();
    vm.runInNewContext(script, { document, window });
    document.fire('DOMContentLoaded');
    function open({ root = false, ancestorsActive = true, status = 'active' } = {}) {
        const trigger = node({
            'data-category-id': '2', 'data-category-name': 'Danh mục', 'data-category-path': 'Giày / Danh mục',
            'data-update-url': '/admin/categories/2', 'data-description': 'Mô tả danh mục',
            'data-is-root': String(root), 'data-ancestors-active': String(ancestorsActive), 'data-status': status,
        });
        document.fire('click', { target: { closest: () => trigger } });
    }
    const successfulStatuses = () => [
        ...[active, inactive].filter(input => !input.disabled && input.checked),
        ...[saved].filter(input => !input.disabled),
    ].map(input => input.value);
    return { document, dialog, active, inactive, rootNote, ancestorNote, inactiveLabel, description, submit, saved, successfulStatuses, open };
}

test('opening a root locks only its inactive choice and preserves description editing', () => {
    const ui = modal();
    ui.open({ root: true, status: 'inactive' });
    assert.equal(ui.dialog.open, true);
    assert.equal(ui.active.checked, true);
    assert.equal(ui.active.disabled, false);
    assert.equal(ui.inactive.checked, false);
    assert.equal(ui.inactive.disabled, true);
    assert.equal(ui.description.disabled, false);
    assert.equal(ui.submit.disabled, false);
    assert.equal(ui.rootNote.hidden, false);
    assert.equal(ui.ancestorNote.hidden, true);
});

test('switching root to child re-enables its controls and restores its own saved choice', () => {
    const ui = modal();
    ui.open({ root: true });
    ui.dialog.close();
    ui.open({ status: 'inactive' });
    assert.equal(ui.inactive.disabled, false);
    assert.equal(ui.inactive.checked, true);
    assert.equal(ui.active.checked, false);
    assert.equal(ui.rootNote.hidden, true);
    assert.equal(ui.inactiveLabel.classList.contains('cursor-pointer'), true);
});

test('ancestor restriction shows stopped while submitting only the original saved status', () => {
    const ui = modal();
    for (const status of ['active', 'inactive']) {
        ui.open({ ancestorsActive: false, status });
        assert.equal(ui.ancestorNote.hidden, false);
        assert.equal(ui.active.checked, false);
        assert.equal(ui.inactive.checked, true);
        assert.equal(ui.active.disabled, true);
        assert.equal(ui.inactive.disabled, true);
        assert.equal(ui.saved.disabled, false);
        assert.equal(ui.saved.value, status);
        assert.deepEqual(ui.successfulStatuses(), [status]);
        assert.equal(ui.description.disabled, false);
        ui.dialog.close();
    }
    ui.open({ ancestorsActive: true });
    assert.equal(ui.ancestorNote.hidden, true);
    assert.equal(ui.saved.disabled, true);
    assert.deepEqual(ui.successfulStatuses(), ['active']);
});

test('root, inherited child and unrestricted child transitions never leak disabled or submitted states', () => {
    const ui = modal();
    ui.open({ root: true });
    assert.deepEqual(ui.successfulStatuses(), ['active']);
    ui.dialog.close();
    ui.open({ ancestorsActive: false, status: 'active' });
    assert.deepEqual(ui.successfulStatuses(), ['active']);
    assert.equal(ui.inactive.checked, true);
    ui.dialog.close();
    ui.open({ status: 'inactive' });
    assert.deepEqual(ui.successfulStatuses(), ['inactive']);
    assert.equal(ui.active.disabled, false);
    assert.equal(ui.inactive.disabled, false);
    assert.equal(ui.saved.disabled, true);
    ui.dialog.close();
    ui.open({ root: true });
    assert.equal(ui.active.checked, true);
    assert.equal(ui.active.disabled, false);
    assert.equal(ui.inactive.disabled, true);
    assert.deepEqual(ui.successfulStatuses(), ['active']);
});

test('server-error root modal forces active and keeps the entered description', () => {
    const ui = modal({ onLoad: true, root: true, oldStatus: 'inactive' });
    assert.equal(ui.active.checked, true);
    assert.equal(ui.inactive.checked, false);
    assert.equal(ui.inactive.disabled, true);
    assert.equal(ui.rootNote.hidden, false);
    assert.equal(ui.description.value, 'Mô tả đã nhập');
});

test('server-error inherited child shows stopped and submits the saved record status', () => {
    const ui = modal({ onLoad: true, ancestorsActive: false, oldStatus: 'invalid' });
    assert.equal(ui.active.checked, false);
    assert.equal(ui.inactive.checked, true);
    assert.equal(ui.active.disabled, true);
    assert.equal(ui.inactive.disabled, true);
    assert.equal(ui.saved.disabled, false);
    assert.deepEqual(ui.successfulStatuses(), ['active']);
    assert.equal(ui.ancestorNote.hidden, false);
    assert.equal(ui.rootNote.hidden, true);
});

test('unrestricted child keeps old status input after a validation error', () => {
    for (const oldStatus of ['inactive', 'invalid']) {
        const ui = modal({ onLoad: true, oldStatus, savedStatus: 'active' });
        assert.equal(ui.active.checked, false);
        assert.equal(ui.inactive.checked, oldStatus === 'inactive');
        assert.equal(ui.active.disabled, false);
        assert.equal(ui.inactive.disabled, false);
        assert.equal(ui.saved.disabled, true);
        assert.deepEqual(ui.successfulStatuses(), oldStatus === 'inactive' ? ['inactive'] : []);
    }
});

test('repeated initialization does not add duplicate dialog listeners', () => {
    const ui = modal();
    ui.document.fire('DOMContentLoaded');
    assert.equal(ui.document.listenerCount('click'), 1);
});
