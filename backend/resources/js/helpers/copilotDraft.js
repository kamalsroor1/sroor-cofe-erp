import { ref } from 'vue';

/** The normal screen where each draft of the assistant is reviewed. Only the user saves it there. */
const FORM_ROUTES = { purchase: 'purchases.create', expense: 'expenses.index' };

// Kept in memory, not in the address bar: a page remounts when its query changes, which would close the
// form again or lose what the user had typed in it.
const pending = ref(null);

export const pendingDraft = pending;

/** The waiting draft of this kind, handed over once: a refresh or a second visit starts empty. */
export function takeDraft(kind) {
    const draft = pending.value;
    if (draft?.kind !== kind) return null;
    pending.value = null;
    return draft;
}

/** Opens the draft's form filled in. An open form is filled in place, so nothing typed in it is lost. */
export async function openDraft(draft, router) {
    const name = FORM_ROUTES[draft.kind];
    if (!name) return;
    pending.value = draft;
    if (router.currentRoute.value.name !== name) await router.push({ name });
    // Sent elsewhere (no permission, signed out): it must not pop up on a later visit.
    if (router.currentRoute.value.name !== name) pending.value = null;
}
