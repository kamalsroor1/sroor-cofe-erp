import { ref } from 'vue';
import api from '../Services/api';
import { useTrans } from './useTrans';

/**
 * ERP Copilot (experimental): chat state for POST /copilot/ask. The server answers with the
 * caller's own permissions; nothing here decides what the user may see.
 */
export function useCopilot() {
    const { t } = useTrans();
    const messages = ref([]);
    const isAsking = ref(false);

    const ask = async (question) => {
        const text = (question || '').trim();
        if (!text || isAsking.value) return;

        messages.value.push({ role: 'user', text });
        isAsking.value = true;
        try {
            // The copilot runs a tool loop over the reports: allow more than the default 30 s.
            const { data } = await api.post('/copilot/ask', { question: text }, { timeout: 90000 });
            const answer = data?.data || {};
            messages.value.push({
                role: 'assistant',
                text: answer.answer || '',
                tools: (answer.tool_calls || []).map((call) => call.name),
                suggestions: answer.suggestions || [],
                durationMs: answer.duration_ms ?? null,
            });
        } catch (error) {
            messages.value.push({
                role: 'assistant',
                error: true,
                text: error?.response?.data?.message || t('copilot.error'),
            });
        } finally {
            isAsking.value = false;
        }
    };

    const reset = () => {
        messages.value = [];
    };

    return { messages, isAsking, ask, reset };
}

const escapeHtml = (value) =>
    value
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');

/**
 * Minimal, safe rendering of the model's Markdown-ish answer: everything is HTML-escaped first,
 * then only **bold**, `code` and "* " / "- " / "1. " list lines are turned into markup.
 */
export function renderCopilotText(text) {
    const lines = escapeHtml(text || '').split('\n');
    const html = [];
    let list = null;
    const inline = (line) =>
        line
            .replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>')
            .replace(
                /`([^`]+)`/g,
                '<code class="px-1 rounded bg-slate-200/60 dark:bg-slate-800 text-[11px]">$1</code>'
            );

    for (const raw of lines) {
        const line = raw.trimEnd();
        const bullet = line.match(/^\s*[*-]\s+(.*)$/);
        const numbered = line.match(/^\s*\d+[.)]\s+(.*)$/);
        const item = bullet || numbered;
        const type = bullet ? 'ul' : 'ol';
        if (item) {
            if (list !== type) {
                if (list) html.push(`</${list}>`);
                html.push(
                    type === 'ul'
                        ? '<ul class="list-disc ps-5 space-y-0.5">'
                        : '<ol class="list-decimal ps-5 space-y-0.5">'
                );
                list = type;
            }
            html.push(`<li dir="auto">${inline(item[1])}</li>`);
            continue;
        }
        if (list) {
            html.push(`</${list}>`);
            list = null;
        }
        if (line.trim()) html.push(`<p dir="auto">${inline(line)}</p>`);
    }
    if (list) html.push(`</${list}>`);
    return html.join('');
}
