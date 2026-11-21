<script setup>
import { ref, computed, nextTick, watch } from 'vue';
import { Sparkles, X, Send, RotateCcw, Database, Mic, Square, Loader2 } from 'lucide-vue-next';
import { useAuthStore } from '../../stores/auth';
import { useCopilot, renderCopilotText } from '../../Composables/useCopilot';
import { useTrans } from '../../Composables/useTrans';
import { useVoiceInput } from '../../Composables/useVoiceInput';

// ERP Copilot (experimental): header button + side panel. Shown to report readers only; the
// server re-checks reports.view and answers with the caller's own permissions.
const authStore = useAuthStore();
const { t } = useTrans();
const { messages, isAsking, ask, reset } = useCopilot();

const canUse = computed(() => authStore.hasPermission('reports.view'));
const isOpen = ref(false);
const draft = ref('');
const scrollRef = ref(null);
const inputRef = ref(null);
const voiceReview = ref(false);

// Voice input: the transcript lands in the box for the user to check; it is never sent automatically.
const voice = useVoiceInput(async (text) => {
  draft.value = draft.value.trim() ? `${draft.value.trim()} ${text}` : text;
  voiceReview.value = true;
  await nextTick();
  inputRef.value?.focus();
});
const voiceStatus = computed(() => {
  if (voice.state.value === 'recording') return t('copilot.voice.recording', { seconds: voice.seconds.value });
  if (voice.state.value === 'transcribing') return t('copilot.voice.transcribing');
  if (voice.error.value) return voice.error.value;
  return voiceReview.value ? t('copilot.voice.review') : '';
});

const suggestions = computed(() =>
  ['sales_month', 'top_items', 'low_stock', 'debts'].map((key) => t(`copilot.suggestions.${key}`))
);

const toolsLabel = (tools) => tools.map((name) => t(`copilot.tools.${name}`)).join('، ');
const seconds = (ms) => (ms / 1000).toFixed(1);

const submit = async (text) => {
  const question = (text ?? draft.value).trim();
  if (!question) return;
  draft.value = '';
  voiceReview.value = false;
  voice.error.value = '';
  await ask(question);
};

const open = async () => {
  isOpen.value = true;
  await nextTick();
  inputRef.value?.focus();
};

watch(isOpen, (value) => {
  if (!value) voice.cancel();
});

watch(
  () => [messages.value.length, isAsking.value],
  async () => {
    await nextTick();
    if (scrollRef.value) scrollRef.value.scrollTop = scrollRef.value.scrollHeight;
  }
);
</script>

<template>
  <div v-if="canUse">
    <button
      type="button"
      class="min-h-[44px] px-2.5 py-1.5 bg-theme-light hover:brightness-95 border border-theme-border rounded-xl sm:rounded-2xl text-xs font-bold text-theme-primary flex items-center gap-1.5 transition cursor-pointer active:scale-95 shadow-2xs"
      :title="$t('copilot.open')"
      :aria-label="$t('copilot.open')"
      @click="open"
    >
      <Sparkles class="w-4 h-4" />
      <span class="hidden xl:inline font-tajawal">{{ $t('copilot.title') }}</span>
    </button>

    <Teleport to="body">
      <Transition name="fade">
        <div v-if="isOpen" class="fixed inset-0 z-[70] bg-slate-950/40" @click="isOpen = false"></div>
      </Transition>
      <Transition name="sidebar-drawer">
        <aside
          v-if="isOpen"
          class="fixed top-0 bottom-0 end-0 z-[71] w-full sm:w-[420px] bg-white dark:bg-slate-950 border-s border-slate-200 dark:border-slate-800 shadow-2xl flex flex-col font-tajawal"
          role="dialog"
          :aria-label="$t('copilot.title')"
        >
          <header class="flex items-center justify-between gap-2 p-3 border-b border-slate-200 dark:border-slate-800">
            <div class="flex items-center gap-2">
              <span class="p-1.5 rounded-xl bg-theme-light text-theme-primary"><Sparkles class="w-4 h-4" /></span>
              <span class="text-sm font-black text-slate-900 dark:text-white">{{ $t('copilot.title') }}</span>
              <span
                class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-500/10 text-amber-600 dark:text-amber-400"
              >
                {{ $t('copilot.beta') }}
              </span>
            </div>
            <div class="flex items-center gap-1">
              <button
                v-if="messages.length"
                type="button"
                class="min-h-[40px] min-w-[40px] p-2 rounded-xl text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-900 flex items-center justify-center"
                :title="$t('copilot.clear')"
                :aria-label="$t('copilot.clear')"
                @click="reset"
              >
                <RotateCcw class="w-4 h-4" />
              </button>
              <button
                type="button"
                class="min-h-[40px] min-w-[40px] p-2 rounded-xl text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-900 flex items-center justify-center"
                :title="$t('copilot.close')"
                :aria-label="$t('copilot.close')"
                @click="isOpen = false"
              >
                <X class="w-4 h-4" />
              </button>
            </div>
          </header>

          <div ref="scrollRef" class="flex-1 overflow-y-auto p-3 space-y-3 text-sm">
            <div v-if="!messages.length" class="space-y-3">
              <p class="text-xs leading-relaxed text-slate-500 dark:text-slate-400">{{ $t('copilot.intro') }}</p>
              <div class="grid gap-2">
                <button
                  v-for="(s, i) in suggestions"
                  :key="i"
                  type="button"
                  class="min-h-[44px] text-start px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-900/60 border border-slate-200 dark:border-slate-800 hover:border-theme-border text-xs font-bold text-slate-700 dark:text-slate-200 transition cursor-pointer"
                  :disabled="isAsking"
                  @click="submit(s)"
                >
                  {{ s }}
                </button>
              </div>
            </div>

            <template v-for="(m, i) in messages" :key="i">
              <div v-if="m.role === 'user'" class="flex justify-start">
                <div
                  class="max-w-[85%] px-3 py-2 rounded-2xl rounded-ss-md bg-theme-primary text-white text-sm font-bold"
                >
                  {{ m.text }}
                </div>
              </div>
              <div v-else class="flex justify-end">
                <div
                  class="max-w-[92%] px-3 py-2 rounded-2xl rounded-se-md border text-sm leading-relaxed space-y-1.5"
                  :class="
                    m.error
                      ? 'bg-rose-500/10 border-rose-500/30 text-rose-700 dark:text-rose-300'
                      : 'bg-slate-50 dark:bg-slate-900 border-slate-200 dark:border-slate-800 text-slate-800 dark:text-slate-100'
                  "
                >
                  <div v-if="m.error">{{ m.text }}</div>
                  <!-- renderCopilotText escapes all HTML before adding bold/list markup. -->
                  <!-- eslint-disable-next-line vue/no-v-html -->
                  <div v-else class="space-y-1.5" v-html="renderCopilotText(m.text)"></div>
                  <div
                    v-if="!m.error && (m.tools?.length || m.durationMs)"
                    class="pt-1.5 mt-1 border-t border-slate-200/70 dark:border-slate-800 flex items-center gap-1.5 text-[10px] text-slate-400"
                  >
                    <Database class="w-3 h-3 shrink-0" />
                    <span v-if="m.tools?.length">{{ $t('copilot.used_data', { tools: toolsLabel(m.tools) }) }}</span>
                    <span v-if="m.durationMs" class="ms-auto">{{
                      $t('copilot.seconds', { seconds: seconds(m.durationMs) })
                    }}</span>
                  </div>
                </div>
              </div>
              <div
                v-if="m.role === 'assistant' && m.suggestions?.length && i === messages.length - 1 && !isAsking"
                class="flex flex-wrap justify-end gap-1.5"
              >
                <button
                  v-for="(s, j) in m.suggestions"
                  :key="j"
                  type="button"
                  dir="auto"
                  class="min-h-[36px] px-3 py-1.5 rounded-full border border-theme-border bg-theme-light text-theme-primary text-xs font-bold hover:brightness-95 cursor-pointer active:scale-95 transition"
                  @click="submit(s)"
                >
                  {{ s }}
                </button>
              </div>
            </template>

            <div v-if="isAsking" class="flex justify-end" aria-live="polite">
              <div
                class="w-[80%] px-3 py-2.5 rounded-2xl rounded-se-md bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-800 space-y-2"
              >
                <div class="text-[11px] font-bold text-slate-400">{{ $t('copilot.thinking') }}</div>
                <div class="h-3 rounded bg-slate-200 dark:bg-slate-800 animate-pulse w-11/12"></div>
                <div class="h-3 rounded bg-slate-200 dark:bg-slate-800 animate-pulse w-8/12"></div>
                <div class="h-3 rounded bg-slate-200 dark:bg-slate-800 animate-pulse w-9/12"></div>
              </div>
            </div>
          </div>

          <div
            v-if="voiceStatus"
            class="px-3 pt-2 text-[11px] font-bold flex items-center gap-1.5"
            :class="
              voice.error.value
                ? 'text-rose-600 dark:text-rose-400'
                : voice.state.value === 'recording'
                  ? 'text-rose-600 dark:text-rose-400'
                  : 'text-slate-500 dark:text-slate-400'
            "
            aria-live="polite"
          >
            <span
              v-if="voice.state.value === 'recording'"
              class="w-2 h-2 rounded-full bg-rose-500 animate-pulse"
            ></span>
            {{ voiceStatus }}
          </div>
          <form
            class="p-3 border-t border-slate-200 dark:border-slate-800 flex items-end gap-2"
            :class="{ 'border-t-0 pt-2': voiceStatus }"
            @submit.prevent="submit()"
          >
            <textarea
              ref="inputRef"
              v-model="draft"
              rows="2"
              maxlength="500"
              class="flex-1 resize-none rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-900 dark:text-white p-2.5 focus:outline-none focus:border-theme-primary"
              :placeholder="$t('copilot.placeholder')"
              :disabled="isAsking || voice.state.value !== 'idle'"
              @input="voiceReview = false"
              @keydown.enter.exact.prevent="submit()"
            ></textarea>
            <button
              v-if="voice.isSupported"
              type="button"
              class="min-h-[44px] min-w-[44px] px-3 rounded-xl border font-bold flex items-center justify-center disabled:opacity-50 cursor-pointer active:scale-95 transition"
              :class="
                voice.state.value === 'recording'
                  ? 'bg-rose-500 border-rose-500 text-white'
                  : 'bg-theme-light border-theme-border text-theme-primary hover:brightness-95'
              "
              :disabled="isAsking || voice.state.value === 'transcribing'"
              :title="voice.state.value === 'recording' ? $t('copilot.voice.stop') : $t('copilot.voice.start')"
              :aria-label="voice.state.value === 'recording' ? $t('copilot.voice.stop') : $t('copilot.voice.start')"
              :aria-pressed="voice.state.value === 'recording'"
              @click="voice.toggle()"
            >
              <Loader2 v-if="voice.state.value === 'transcribing'" class="w-4 h-4 animate-spin" />
              <Square v-else-if="voice.state.value === 'recording'" class="w-4 h-4 fill-current" />
              <Mic v-else class="w-4 h-4" />
            </button>
            <button
              type="submit"
              class="min-h-[44px] min-w-[44px] px-3 rounded-xl bg-theme-primary text-white font-bold flex items-center justify-center gap-1 disabled:opacity-50 cursor-pointer active:scale-95"
              :disabled="isAsking || !draft.trim()"
              :aria-label="$t('copilot.send')"
            >
              <Send class="w-4 h-4 rtl:-scale-x-100" />
            </button>
          </form>
        </aside>
      </Transition>
    </Teleport>
  </div>
</template>
