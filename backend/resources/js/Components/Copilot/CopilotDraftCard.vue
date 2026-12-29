<script setup>
import { computed } from 'vue';
import { useRouter } from 'vue-router';
import { FilePen } from 'lucide-vue-next';
import { useFormatters } from '../../Composables/useFormatters';
import { openDraft } from '../../helpers/copilotDraft';

// A form the assistant filled in. This card saves nothing: it opens the normal screen for review.
const props = defineProps({ draft: { type: Object, required: true } });
const emit = defineEmits(['open']);

const router = useRouter();
const { formatDate, formatQty, formatMoney, currencyLabel } = useFormatters();

const SHOWN = 5;
const lines = computed(() => (props.draft.items || []).slice(0, SHOWN));
const hidden = computed(() => (props.draft.items || []).length - lines.value.length);

const review = async () => {
  await openDraft(props.draft, router);
  emit('open');
};
</script>

<template>
  <div class="mt-2 p-2.5 rounded-xl border border-theme-border bg-white dark:bg-slate-950 space-y-2">
    <div class="flex items-center justify-between gap-2">
      <span class="text-xs font-black text-slate-900 dark:text-white">{{ $t(`copilot.draft.${draft.kind}`) }}</span>
      <span
        class="shrink-0 px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-500/10 text-amber-600 dark:text-amber-400"
      >
        {{ $t('copilot.draft.not_saved') }}
      </span>
    </div>

    <div v-if="draft.supplier_name" class="text-xs font-bold" dir="auto">{{ draft.supplier_name }}</div>
    <ul v-if="draft.kind === 'purchase'" class="text-xs space-y-1">
      <li v-for="line in lines" :key="line.item_id" class="flex justify-between gap-3">
        <span dir="auto" class="min-w-0 truncate">{{ line.name }}</span>
        <span class="font-mono font-bold shrink-0">{{ formatQty(line.quantity) }}</span>
      </li>
      <li v-if="hidden > 0" class="text-slate-500 dark:text-slate-400">
        {{ $t('copilot.draft.more', { count: hidden }) }}
      </li>
    </ul>
    <div v-else class="text-xs space-y-1">
      <div class="flex justify-between gap-3">
        <span dir="auto" class="min-w-0 truncate">{{ draft.title }}</span>
        <span class="font-bold shrink-0">{{ formatMoney(draft.amount) }} {{ currencyLabel }}</span>
      </div>
      <div class="text-slate-500 dark:text-slate-400">
        {{ $t(`expenses.cc_${draft.cost_center}`) }}{{ draft.date ? ` · ${formatDate(draft.date)}` : '' }}
      </div>
    </div>

    <button
      type="button"
      class="w-full min-h-[44px] px-3 rounded-xl bg-theme-primary text-white text-xs font-bold flex items-center justify-center gap-1.5 cursor-pointer active:scale-95 transition"
      @click="review"
    >
      <FilePen class="w-4 h-4" />
      {{ $t('copilot.draft.open') }}
    </button>
  </div>
</template>
