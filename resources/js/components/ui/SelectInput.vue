<script setup>
import { computed, useAttrs } from 'vue'
import { SelectContent, SelectIcon, SelectItem, SelectItemIndicator, SelectItemText, SelectPortal, SelectRoot, SelectTrigger, SelectValue, SelectViewport } from 'reka-ui'
import { Check, ChevronDown, X } from 'lucide-vue-next'
import { boxClass, iconClass, useField } from './field'

// Ô chọn có dropdown tự vẽ (Reka UI Select): mũi tên xoay khi mở, dấu ✓ ở lựa chọn hiện tại,
// dùng được bằng bàn phím (↑ ↓ Enter Esc, gõ chữ để nhảy tới lựa chọn).
// options: [{ value, label, hint? }] hoặc object { value: label } (như sports.config.roles).
// Thuộc tính khác (aria-label, aria-labelledby...) gắn vào nút mở; class gắn vào khung ngoài.
defineOptions({ inheritAttrs: false })

const props = defineProps({
  modelValue: { type: [String, Number], default: '' },
  options: { type: [Array, Object], default: () => [] },
  placeholder: { type: String, default: 'Chọn' },
  icon: { type: [Object, Function], default: null },
  clearable: { type: Boolean, default: false },
  variant: { type: String, default: 'light' }, // 'light' | 'dark' | 'ghost' (không khung, dùng trong thanh đặt nhanh)
  size: { type: String, default: 'md' },
  disabled: { type: Boolean, default: false },
  invalid: { type: Boolean, default: false },
  id: { type: String, default: undefined },
})

const emit = defineEmits(['update:modelValue'])
const field = useField(props)
const attrs = useAttrs()

const items = computed(() =>
  Array.isArray(props.options)
    ? props.options.map((o) => (typeof o === 'object' ? { ...o, value: String(o.value) } : { value: String(o), label: String(o) }))
    : Object.entries(props.options).map(([value, label]) => ({ value, label })),
)

// Reka không nhận giá trị rỗng, nên '' / null hiểu là "chưa chọn" (hiện placeholder).
const value = computed({
  get: () => (props.modelValue === '' || props.modelValue === null ? undefined : String(props.modelValue)),
  set: (v) => emit('update:modelValue', v ?? ''),
})

const dark = computed(() => props.variant !== 'light')
const triggerClass = computed(() =>
  props.variant === 'ghost'
    ? 'group/box flex w-full items-center gap-2 text-left text-sm font-semibold text-white outline-none'
    : [boxClass(props.variant, field.invalid.value, props.disabled), props.size === 'sm' ? 'min-h-11 px-3' : 'min-h-[50px] px-3.5', 'text-left text-base outline-none'],
)
</script>

<template>
  <div class="relative" :class="attrs.class" :style="attrs.style">
    <SelectRoot v-model="value" :disabled="disabled">
      <SelectTrigger
        v-bind="{ ...attrs, class: undefined, style: undefined }"
        :id="field.id.value"
        :class="triggerClass"
        :aria-invalid="field.invalid.value || undefined"
        :aria-describedby="field.describedBy.value"
      >
        <component :is="icon" v-if="icon" :class="iconClass(dark ? 'dark' : 'light', field.invalid.value)" aria-hidden="true" />
        <span class="min-w-0 flex-1 truncate" :class="dark ? 'group-data-placeholder/box:text-white/35' : 'group-data-placeholder/box:text-[#a3a3a3]'">
          <SelectValue :placeholder="placeholder" />
        </span>
        <SelectIcon as-child>
          <ChevronDown
            class="size-[18px] flex-none transition-transform duration-200 ease-(--ease-out-expo) group-data-[state=open]/box:rotate-180"
            :class="[dark ? 'text-ash' : 'text-muted', clearable && value !== undefined && 'opacity-0']"
            aria-hidden="true"
          />
        </SelectIcon>
      </SelectTrigger>

      <SelectPortal>
        <SelectContent
          position="popper"
          side="bottom"
          :side-offset="6"
          :collision-padding="12"
          class="ui-popper z-50 max-h-(--reka-select-content-available-height) min-w-(--reka-select-trigger-width) overflow-hidden"
          :class="dark ? 'border border-rim bg-panel text-white shadow-[0_12px_32px_rgb(0_0_0/0.55)]' : 'border-2 border-ink bg-white text-ink shadow-[4px_4px_0_0_var(--color-ink)]'"
        >
          <SelectViewport class="p-1">
            <SelectItem
              v-for="item in items"
              :key="item.value"
              :value="item.value"
              :disabled="item.disabled"
              class="relative flex min-h-10 cursor-pointer items-center gap-2 py-2 pr-9 pl-3 text-[15px] outline-none select-none transition-colors duration-150 data-disabled:cursor-not-allowed data-disabled:opacity-40 data-[state=checked]:font-bold"
              :class="dark ? 'data-highlighted:bg-white/8 data-[state=checked]:text-lime' : 'data-highlighted:bg-paper data-[state=checked]:bg-lime/25'"
            >
              <SelectItemText>{{ item.label }}</SelectItemText>
              <span v-if="item.hint" class="text-xs font-normal" :class="dark ? 'text-ash' : 'text-muted'">{{ item.hint }}</span>
              <SelectItemIndicator class="absolute right-3 inline-flex">
                <Check class="size-4" :class="dark ? 'text-lime' : 'text-ink'" aria-hidden="true" />
              </SelectItemIndicator>
            </SelectItem>
            <div v-if="!items.length" class="px-3 py-2.5 text-sm" :class="dark ? 'text-ash' : 'text-muted'">Không có lựa chọn</div>
          </SelectViewport>
        </SelectContent>
      </SelectPortal>
    </SelectRoot>

    <!-- Nút xoá nằm đè lên chỗ mũi tên, ngoài nút mở (không lồng button trong button). -->
    <Transition name="field-msg">
      <button
        v-if="clearable && value !== undefined && !disabled"
        type="button"
        aria-label="Bỏ chọn"
        class="absolute top-1/2 flex size-6 -translate-y-1/2 items-center justify-center rounded-full transition-colors"
        :class="[variant === 'ghost' ? 'right-0' : 'right-3', dark ? 'text-ash hover:bg-white/10 hover:text-white' : 'text-muted hover:bg-ink/10 hover:text-ink']"
        @click="value = undefined"
      >
        <X class="size-4" aria-hidden="true" />
      </button>
    </Transition>
  </div>
</template>
