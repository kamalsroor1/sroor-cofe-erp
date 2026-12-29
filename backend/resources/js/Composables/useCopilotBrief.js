import { computed, ref } from 'vue';
import api from '../Services/api';
import { useFormatters } from './useFormatters';
import { useMoney } from './useMoney';
import { useTrans } from './useTrans';

// Unicode isolates: an English item name must not reorder the Arabic sentence around it.
const isolate = (text) => `\u2068${text}\u2069`;

const SEEN_KEY = 'copilot_brief_seen';

/**
 * The assistant's morning brief (GET /copilot/brief): figures come ready from the server, this only
 * words them. The dot on the header button shows until the brief of the day was opened once.
 */
export function useCopilotBrief() {
    const { t } = useTrans();
    const { formatMoney } = useMoney();
    const { currencyLabel } = useFormatters();
    const brief = ref(null);
    const isLoading = ref(false);
    const seen = ref(localStorage.getItem(SEEN_KEY) || '');
    let request = 0;

    const lines = computed(() =>
        (brief.value?.lines || []).map((line) => {
            const money = Object.fromEntries(
                Object.entries(line.money || {}).map(([name, amount]) => [
                    name,
                    `${formatMoney(amount)} ${currencyLabel.value}`,
                ])
            );
            const names = line.params?.names ? { names: isolate(line.params.names) } : {};
            return {
                key: line.key,
                tone: line.tone,
                text: t(`copilot.brief.${line.key}`, { ...line.params, ...names, ...money }),
                question: t(`copilot.brief.ask.${line.key}`),
            };
        })
    );
    const isNew = computed(() => lines.value.length > 0 && seen.value !== brief.value.date);

    const load = async () => {
        const mine = ++request;
        isLoading.value = true;
        try {
            const { data } = await api.get('/copilot/brief');
            if (mine === request) brief.value = data?.data || null;
        } catch {
            // The brief is an extra: without it the assistant still opens on its suggestions.
            if (mine === request) brief.value = null;
        } finally {
            if (mine === request) isLoading.value = false;
        }
    };

    const markSeen = () => {
        if (!brief.value) return;
        seen.value = brief.value.date;
        localStorage.setItem(SEEN_KEY, seen.value);
    };

    return { brief, lines, isLoading, isNew, load, markSeen };
}
