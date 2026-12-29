/** How many earlier turns the assistant gets, as many as the API accepts. */
export const COPILOT_HISTORY = 2;

/**
 * The `context` of the last answers, oldest first. An answer without one (an error, or figures that
 * could not be verified) breaks the chain: a follow-up must not build on it, nor skip over it.
 */
export function copilotHistory(messages) {
    const history = [];
    for (let i = messages.length - 1; i >= 0 && history.length < COPILOT_HISTORY; i--) {
        if (messages[i].role !== 'assistant') continue;
        if (!messages[i].context) break;
        history.unshift(messages[i].context);
    }
    return history;
}
