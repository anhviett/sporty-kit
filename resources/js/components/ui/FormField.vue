<script setup>
import { computed, provide, ref, useId, watch } from 'vue'
import { CircleAlert } from 'lucide-vue-next'
import { fieldKey } from './field'

// Khung một trường: nhãn, ô nhập (slot), gợi ý, lỗi. Lỗi mới thì ô rung nhẹ và dòng lỗi trượt xuống.
const props = defineProps({
  label: { type: String, default: '' },
  hint: { type: String, default: '' },
  error: { type: String, default: '' },
  optional: { type: Boolean, default: false }, // hiện "(không bắt buộc)" sau nhãn
  dark: { type: Boolean, default: false }, // nhãn chữ trắng khi đặt trên nền tối
  id: { type: String, default: undefined },
})

const id = props.id ?? `f-${useId()}`
const messageId = `${id}-msg`

provide(fieldKey, {
  id,
  invalid: computed(() => Boolean(props.error)),
  describedBy: computed(() => (props.error || props.hint ? messageId : undefined)),
})

const shaking = ref(false)
watch(
  () => props.error,
  (error, previous) => {
    if (error && error !== previous) {
      shaking.value = false
      requestAnimationFrame(() => (shaking.value = true))
    }
  },
)
</script>

<template>
  <div class="flex flex-col gap-1.5">
    <div v-if="label || $slots.aside" class="flex items-baseline justify-between gap-3">
      <label v-if="label" :for="id" class="text-sm font-bold" :class="dark ? 'text-white' : 'text-ink'">
        {{ label }}<span v-if="optional" class="font-normal" :class="dark ? 'text-ash' : 'text-muted'"> (không bắt buộc)</span>
      </label>
      <slot name="aside" />
    </div>

    <div :class="{ 'animate-shake': shaking }" @animationend="shaking = false">
      <slot />
    </div>

    <Transition name="field-msg" mode="out-in">
      <p v-if="error" :id="messageId" :key="error" role="alert" class="flex items-start gap-1.5 text-[13px] leading-snug font-semibold" :class="dark ? 'text-red-400' : 'text-red-600'">
        <CircleAlert class="mt-px size-4 flex-none" aria-hidden="true" />
        {{ error }}
      </p>
      <p v-else-if="hint" :id="messageId" class="text-[13px] leading-snug" :class="dark ? 'text-ash' : 'text-muted'">{{ hint }}</p>
    </Transition>
  </div>
</template>
