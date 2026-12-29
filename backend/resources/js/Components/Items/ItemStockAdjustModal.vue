<template>
  <AppModal
    :show="show"
    :title="`${$t('inventory.adjust_stock')}: ${targetItem?.name || ''}`"
    :icon="Sliders"
    max-width="lg"
    @close="$emit('close')"
  >
    <form @submit.prevent="$emit('submit')" class="space-y-4 font-tajawal">
      <!-- The branch whose stock changes: only branches the user works in -->
      <BaseSelect
        v-if="stores.length > 1"
        :model-value="adjustForm.store_id"
        @update:model-value="updateAdjustForm('store_id', $event)"
        :label="$t('inventory.store')"
        :required="true"
        :options="storeOptions"
        :searchable="false"
      />

      <!-- Current Stock Live Info Tile -->
      <div
        class="p-3.5 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl flex items-center justify-between"
      >
        <span class="text-xs font-bold text-slate-500 dark:text-slate-400">
          {{ $t('inventory.current_stock') }}<template v-if="storeName"> ({{ storeName }})</template>:
        </span>
        <span class="text-base font-black text-theme-primary font-mono">
          {{ formatQty(stockInStore(targetItem, adjustForm.store_id)) }} {{ targetItem?.unit || '' }}
        </span>
      </div>

      <!-- Movement Type Select -->
      <BaseSelect
        :model-value="adjustForm.movement_type"
        @update:model-value="updateAdjustForm('movement_type', $event)"
        :label="$t('inventory.movement_type')"
        :required="true"
        :options="movementTypeOptions"
        :searchable="false"
      />

      <!-- Quantity Input -->
      <BaseNumberInput
        :model-value="adjustForm.quantity"
        @update:model-value="updateAdjustForm('quantity', $event)"
        :label="$t('inventory.quantity')"
        :required="true"
        :min="0.001"
        :step="0.001"
        placeholder="0.000"
      />

      <!-- Reason / Notes Input -->
      <BaseInput
        :model-value="adjustForm.notes"
        @update:model-value="updateAdjustForm('notes', $event)"
        :label="$t('inventory.adjust_reason_prompt')"
        :placeholder="$t('inventory.adjust_reason_placeholder')"
      />

      <!-- Modal Footer Actions -->
      <div class="flex items-center justify-end gap-2 pt-4 border-t border-slate-200 dark:border-slate-800">
        <BaseButton type="button" variant="ghost" size="md" :label="$t('common.cancel')" @click="$emit('close')" />

        <BaseButton
          type="submit"
          variant="gradient"
          size="md"
          :loading="isSubmitting"
          :label="$t('inventory.confirm_stock_adjustment')"
        />
      </div>
    </form>
  </AppModal>
</template>

<script setup>
import { computed } from 'vue';
import { Sliders } from 'lucide-vue-next';
import AppModal from '../Common/AppModal.vue';
import BaseSelect from '../Form/BaseSelect.vue';
import BaseNumberInput from '../Form/BaseNumberInput.vue';
import BaseInput from '../Form/BaseInput.vue';
import BaseButton from '../Common/BaseButton.vue';
import { useFormatters } from '../../Composables/useFormatters';
import { stockInStore } from '../../helpers/stockAdjust';
import { trans } from '../../helpers/trans';

const { formatQty } = useFormatters();

const props = defineProps({
  show: { type: Boolean, default: false },
  targetItem: { type: Object, default: null },
  adjustForm: { type: Object, required: true },
  stores: { type: Array, default: () => [] },
  isSubmitting: { type: Boolean, default: false },
});

const emit = defineEmits(['close', 'submit', 'update:adjustForm']);

// Never mutate the prop: emit a patched shallow copy and let the parent apply it.
const updateAdjustForm = (key, value) => emit('update:adjustForm', { ...props.adjustForm, [key]: value });

const storeOptions = computed(() => props.stores.map((store) => ({ value: store.id, label: store.name })));
const storeName = computed(
  () => props.stores.find((store) => String(store.id) === String(props.adjustForm.store_id))?.name || ''
);

const movementTypeOptions = computed(() => [
  { value: 'stock_adjustment_in', label: trans('inventory.movement_adj_in') },
  { value: 'stock_adjustment_out', label: trans('inventory.movement_adj_out') },
  { value: 'waste_out', label: trans('inventory.movement_waste') },
  { value: 'stock_deposit_in', label: trans('inventory.movement_deposit') },
]);
</script>
