<script setup>
import { AlertTriangle, Info, PackageX, TrendingUp } from 'lucide-vue-next';

defineProps({
  date: { type: String, default: '' },
  lines: { type: Array, required: true },
  isLoading: { type: Boolean, default: false },
});
defineEmits(['ask']);

const TONES = {
  good: { icon: TrendingUp, class: 'text-emerald-600 dark:text-emerald-400' },
  warn: { icon: AlertTriangle, class: 'text-amber-600 dark:text-amber-400' },
  bad: { icon: PackageX, class: 'text-rose-600 dark:text-rose-400' },
  info: { icon: Info, class: 'text-slate-400' },
};
const tone = (name) => TONES[name] || TONES.info;
</script>

<template>
  <section
    v-if="isLoading || lines.length"
    class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-900/60 p-3 space-y-2"
    :aria-busy="isLoading"
  >
    <template v-if="isLoading">
      <div v-for="n in 3" :key="n" class="h-3 rounded bg-slate-200 dark:bg-slate-800 animate-pulse"></div>
    </template>
    <template v-else>
      <header class="flex items-center justify-between gap-2">
        <h3 class="text-xs font-black text-slate-900 dark:text-white">{{ $t('copilot.brief.title') }}</h3>
        <span class="text-[10px] font-bold text-slate-400" dir="ltr">{{ date }}</span>
      </header>
      <button
        v-for="line in lines"
        :key="line.key"
        type="button"
        class="w-full min-h-[44px] text-start flex items-start gap-2 p-2 rounded-xl hover:bg-white dark:hover:bg-slate-900 transition cursor-pointer"
        :title="line.question"
        @click="$emit('ask', line.question)"
      >
        <component :is="tone(line.tone).icon" class="w-4 h-4 mt-0.5 shrink-0" :class="tone(line.tone).class" />
        <span class="space-y-0.5">
          <span class="block text-xs leading-relaxed font-bold text-slate-700 dark:text-slate-200" dir="auto">{{
            line.text
          }}</span>
          <span class="block text-[11px] font-bold text-theme-primary" dir="auto">{{ line.question }}</span>
        </span>
      </button>
    </template>
  </section>
</template>
