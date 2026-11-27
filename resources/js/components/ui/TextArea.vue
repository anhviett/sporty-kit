<script setup>
import { computed, nextTick, onMounted, ref, useAttrs, watch } from 'vue'
import { boxClass, useField } from './field'

// Ô nhập nhiều dòng: tự cao theo nội dung (trong khoảng minRows – maxRows), đếm dòng hoặc ký tự ở góc dưới.
defineOptions({ inheritAttrs: false })

const props = defineProps({
  modelValue: { type: String, default: '' },
  minRows: { type: Number, default: 4 },
  maxRows: { type: Number, default: 14 },
  maxlength: { type: [Number, String], default: undefined },
  showCount: { type: Boolean, default: false },
  footer: { type: String, default: '' }, // chữ nhỏ góc dưới bên trái, vd "Đã nhận 8 dòng"
  variant: { type: String, default: 'light' },
  disabled: { type: Boolean, default: false },
  invalid: { type: Boolean, default: false },
  id: { type: String, default: undefined },
})

const emit = defineEmits(['update:modelValue'])
const attrs = useAttrs()
const field = useField(props)
const textarea = ref(null)

const LINE_HEIGHT = 27 // text-base, leading-[1.7]
const PADDING = 24

const resize = () => {
  const el = textarea.value
  if (!el) return
  el.style.height = 'auto'
  const min = props.minRows * LINE_HEIGHT + PADDING
  const max = props.maxRows * LINE_HEIGHT + PADDING
  el.style.height = `${Math.min(Math.max(el.scrollHeight, min), max)}px`
}

watch(() => props.modelValue, () => nextTick(resize))
onMounted(resize)

const count = computed(() => (props.modelValue ?? '').length)
</script>

<template>
  <div :class="[boxClass(variant, field.invalid.value, disabled), 'flex-col items-stretch gap-0', attrs.class]">
    <textarea
      :id="field.id.value"
      ref="textarea"
      v-bind="{ ...attrs, class: undefined }"
      :value="modelValue"
      :maxlength="maxlength"
      :disabled="disabled"
      :aria-invalid="field.invalid.value || undefined"
      :aria-describedby="field.describedBy.value"
      class="w-full resize-none bg-transparent px-3.5 py-3 text-base leading-[1.7] outline-none transition-[height] duration-150 focus:transform-none focus:shadow-none"
      :class="variant === 'dark' ? 'placeholder:text-white/35' : 'placeholder:text-[#a3a3a3]'"
      @input="emit('update:modelValue', $event.target.value)"
    />
    <div v-if="footer || (showCount && maxlength)" class="flex items-center justify-between gap-3 px-3.5 pb-2 text-xs" :class="variant === 'dark' ? 'text-ash' : 'text-muted'">
      <span>{{ footer }}</span>
      <span v-if="showCount && maxlength" class="tabular-nums">{{ count }}/{{ maxlength }}</span>
    </div>
  </div>
</template>
