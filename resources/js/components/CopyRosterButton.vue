<script setup>
import { ref } from 'vue'
import { Check, Copy } from 'lucide-vue-next'
import Button from '@/components/ui/Button.vue'
import { copyText, rosterText } from '@/lib/roster-text'

// Nút "Sao chép danh sách": chép đoạn chữ (lib/roster-text) để đội trưởng dán vào nhóm chat cho cả đội soát.
// roster: { team, code, printMode, printColor, sizes, members: [{ number, name, size }] }
const props = defineProps({
  roster: { type: Object, required: true },
  variant: { type: String, default: 'outline-lime' },
  size: { type: String, default: 'sm' },
})

const state = ref('idle') // 'idle' | 'done' | 'failed'
let timer

const copy = async () => {
  state.value = (await copyText(rosterText(props.roster))) ? 'done' : 'failed'
  clearTimeout(timer)
  timer = setTimeout(() => (state.value = 'idle'), 2500)
}

const labels = { idle: 'Sao chép danh sách', done: 'Đã sao chép, dán vào nhóm', failed: 'Không sao chép được' }
</script>

<template>
  <Button :variant="state === 'done' ? 'lime' : variant" :size="size" class="gap-1.5" :disabled="!roster.members.length" @click="copy">
    <Transition name="swap" mode="out-in">
      <span :key="state" class="inline-flex items-center gap-1.5">
        <Check v-if="state === 'done'" class="size-4" aria-hidden="true" />
        <Copy v-else class="size-4" aria-hidden="true" />
        {{ labels[state] }}
      </span>
    </Transition>
  </Button>
</template>
