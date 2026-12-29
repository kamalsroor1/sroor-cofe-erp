// The assistant's open page and drafts: only a code and an id go out, and a draft only fills a form in.
import { test } from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { URL } from 'node:url';
import { copilotScreen } from '../../resources/js/helpers/copilotScreen.js';
import { openDraft, takeDraft } from '../../resources/js/helpers/copilotDraft.js';

test('sends the page and the open record, nothing else', () => {
    assert.deepEqual(copilotScreen({ name: 'customers.statement', params: { id: '7' }, query: { q: 'x' } }), {
        name: 'customers_statement',
        record: { type: 'customer', id: 7 },
    });
    assert.deepEqual(copilotScreen({ name: 'activity-logs.index', params: {} }), { name: 'activity_logs_index' });
    assert.deepEqual(copilotScreen({ name: 'invoices.show', params: { id: 'abc' } }), { name: 'invoices_show' });
    assert.equal(copilotScreen({ name: undefined }), null);
});

const fakeRouter = (name, lands = true) => {
    const router = { currentRoute: { value: { name } }, pushed: 0 };
    router.push = async (to) => {
        router.pushed++;
        if (lands) router.currentRoute.value = { name: to.name };
    };
    return router;
};

test('a draft goes to its own form, once', async () => {
    const draft = { kind: 'expense', title: 'x', amount: '500' };
    const router = fakeRouter('dashboard');
    await openDraft(draft, router);
    assert.equal(router.currentRoute.value.name, 'expenses.index');
    assert.equal(takeDraft('purchase'), null);
    assert.deepEqual(takeDraft('expense'), draft);
    assert.equal(takeDraft('expense'), null);
});

test('an open form is filled in place: navigating would remount it and lose what was typed', async () => {
    const router = fakeRouter('purchases.create');
    await openDraft({ kind: 'purchase', items: [] }, router);
    assert.equal(router.pushed, 0);
    assert.ok(takeDraft('purchase'));
});

test('a draft whose page could not open does not wait for a later visit', async () => {
    await openDraft({ kind: 'purchase', items: [] }, fakeRouter('dashboard', false));
    assert.equal(takeDraft('purchase'), null);
});

test('smart reorder reads the fields the server sends', () => {
    const service = readFileSync(new URL('../../app/Services/ReorderAssistantService.php', import.meta.url), 'utf8');
    const read = (path) => readFileSync(new URL(`../../resources/js/${path}`, import.meta.url), 'utf8');
    const used = [
        ...read('Composables/useSmartReorder.js').matchAll(/\bit\.([a-z_]+)/g),
        ...read('Components/SmartReorder/SmartReorderTable.vue').matchAll(/\brow\.([a-z_]+)/g),
    ].map((m) => m[1]);
    assert.ok(used.includes('suggested_quantity'));
    for (const field of new Set(used))
        assert.ok(service.includes(`'${field}' =>`), `${field} is not sent by the server`);
});
