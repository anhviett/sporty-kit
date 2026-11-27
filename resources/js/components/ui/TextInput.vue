<script setup>
import { computed, ref, useAttrs } from 'vue'
import { X } from 'lucide-vue-next'
import { boxClass, iconClass, useField } from './field'

// Ô nhập một dòng: icon đầu ô, đơn vị cuối ô (cm, kg), nút xoá nhanh, đếm ký tự.
// Thuộc tính khác (type, inputmode, placeholder, autocomplete...) truyền thẳng xuống <input>.
defineOptions({ inheritAttrs: false })

const props = defineProps({
  modelValue: { type: [String, Number], default: '' },
  icon: { type: [Object, Function], default: null }, // component icon của lucide-vue-next
  suffix: { type: String, default: '' },
  clearable: { type: Boolean, default: false },
  maxlength: { type: [Number, String], default: undefined },
  showCount: { type: Boolean, default: false },
  uppercase: { type: Boolean, default: false },
  variant: { type: String, default: 'light' }, // 'light' | 'dark'
  size: { type: String, default: 'md' }, // 'md' 50px | 'sm' 44px
  disabled: { type: Boolean, default: false },
  invalid: { type: Boolean, default: false },
  id: { type: String, default: undefined },
})

const emit = defineEmits(['update:modelValue', 'clear'])
const attrs = useAttrs()
const field = useField(props)
const input = ref(null)

const text = computed(() => (props.modelValue ?? '').toString())
const showClear = computed(() => props.clearable && !props.disabled && text.value !== '')

const clear = () => {
  emit('update:modelValue', '')
  emit('clear')
  input.value?.focus()
}

// Bấm vào phần đệm quanh ô (icon, lề) cũng focus vào ô nhập, giống bấm thẳng vào chữ.
const focusFromBox = (event) => {
  if (event.target === input.value || props.disabled) return
  event.preventDefault()
  input.value?.focus()
}

defineExpose({ focus: () => input.value?.focus() })
</script>

<template>
  <div
    :class="[boxClass(variant, field.invalid.value, disabled), size === 'sm' ? 'min-h-11 px-3' : 'min-h-[50px] px-3.5', attrs.class]"
    @mousedown="focusFromBox"
  >
    <component :is="icon" v-if="icon" :class="iconClass(variant, field.invalid.value)" aria-hidden="true" />

    <input
      :id="field.id.value"
      ref="input"
      v-bind="{ ...attrs, class: undefined }"
      :value="modelValue"
      :maxlength="maxlength"
      :disabled="disabled"
      :aria-invalid="field.invalid.value || undefined"
      :aria-describedby="field.describedBy.value"
      class="peer min-w-0 flex-1 bg-transparent py-2 text-base outline-none focus:transform-none focus:shadow-none disabled:cursor-not-allowed"
      :class="[uppercase && 'uppercase placeholder:normal-case', variant === 'dark' ? 'placeholder:text-white/35' : 'placeholder:text-[#a3a3a3]']"
      @input="emit('update:modelValue', $event.target.value)"
    />

    <Transition name="field-msg">
      <button
        v-if="showClear"
        type="button"
        tabindex="-1"
        aria-label="Xoá"
        class="flex size-6 flex-none items-center justify-center rounded-full transition-colors"
        :class="variant === 'dark' ? 'text-ash hover:bg-white/10 hover:text-white' : 'text-muted hover:bg-ink/10 hover:text-ink'"
        @click="clear"
      >
        <X class="size-4" aria-hidden="true" />
      </button>
    </Transition>

    <span v-if="showCount && maxlength" class="flex-none text-xs tabular-nums" :class="variant === 'dark' ? 'text-ash' : 'text-muted'">{{ text.length }}/{{ maxlength }}</span>
    <span v-if="suffix" class="flex-none text-sm font-semibold" :class="variant === 'dark' ? 'text-ash' : 'text-muted'">{{ suffix }}</span>
  </div>
</template>
