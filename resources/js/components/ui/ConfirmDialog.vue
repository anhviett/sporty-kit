<script setup>
import { AlertDialogAction, AlertDialogCancel, AlertDialogContent, AlertDialogDescription, AlertDialogOverlay, AlertDialogPortal, AlertDialogRoot, AlertDialogTitle } from 'reka-ui'
import { CircleAlert, TriangleAlert } from 'lucide-vue-next'
import Spinner from '@/components/Spinner.vue'

// Hộp xác nhận thay window.confirm (Reka UI AlertDialog): không đóng khi bấm ra ngoài, focus sẵn vào nút Huỷ.
// danger: nút xác nhận màu đỏ cho thao tác xoá.
const open = defineModel('open', { type: Boolean, default: false })

defineProps({
  title: { type: String, required: true },
  description: { type: String, default: '' },
  confirmLabel: { type: String, default: 'Đồng ý' },
  cancelLabel: { type: String, default: 'Huỷ' },
  danger: { type: Boolean, default: false },
  loading: { type: Boolean, default: false },
})

const emit = defineEmits(['confirm'])
</script>

<template>
  <AlertDialogRoot v-model:open="open">
    <AlertDialogPortal>
      <AlertDialogOverlay class="ui-overlay fixed inset-0 z-50 bg-ink/60 backdrop-blur-[2px]" />
      <AlertDialogContent
        class="ui-dialog fixed top-1/2 left-1/2 z-50 w-[calc(100vw-2rem)] max-w-sm -translate-1/2 border-2 border-ink bg-white p-5 text-ink outline-none"
        :class="danger ? 'shadow-[6px_6px_0_0_rgb(220_38_38)]' : 'shadow-[6px_6px_0_0_var(--color-lime)]'"
      >
        <div class="flex gap-3">
          <div class="flex size-10 flex-none items-center justify-center" :class="danger ? 'bg-red-50 text-red-600' : 'bg-lime/30 text-ink'">
            <TriangleAlert v-if="danger" class="size-5" aria-hidden="true" />
            <CircleAlert v-else class="size-5" aria-hidden="true" />
          </div>
          <div class="min-w-0 flex-1">
            <AlertDialogTitle class="sport-title text-2xl">{{ title }}</AlertDialogTitle>
            <AlertDialogDescription v-if="description" class="mt-1 text-sm leading-normal text-muted">{{ description }}</AlertDialogDescription>
          </div>
        </div>

        <div class="mt-5 flex justify-end gap-2">
          <AlertDialogCancel class="sport-title press min-h-11 border-2 border-ink px-4 text-lg transition-colors hover:bg-paper">{{ cancelLabel }}</AlertDialogCancel>
          <AlertDialogAction
            :disabled="loading"
            class="sport-title press flex min-h-11 items-center gap-2 px-5 text-lg transition-colors disabled:opacity-60"
            :class="danger ? 'bg-red-600 text-white hover:bg-red-700' : 'bg-ink text-lime hover:bg-[#2a2a2a]'"
            @click="emit('confirm')"
          >
            <Spinner v-if="loading" />
            {{ confirmLabel }}
          </AlertDialogAction>
        </div>
      </AlertDialogContent>
    </AlertDialogPortal>
  </AlertDialogRoot>
</template>
