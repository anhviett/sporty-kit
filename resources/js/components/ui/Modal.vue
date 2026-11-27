<script setup>
import { DialogClose, DialogContent, DialogDescription, DialogOverlay, DialogPortal, DialogRoot, DialogTitle } from 'reka-ui'
import { X } from 'lucide-vue-next'

// Popup chung (Reka UI Dialog): nền mờ, khung hiện ra bằng phóng nhẹ, đóng bằng Esc / bấm ra ngoài / nút ✕.
// Dùng v-model:open. Nội dung đặt ở slot mặc định, nút hành động ở slot "footer".
const open = defineModel('open', { type: Boolean, default: false })

defineProps({
  title: { type: String, required: true },
  description: { type: String, default: '' },
  width: { type: String, default: 'max-w-lg' },
})
</script>

<template>
  <DialogRoot v-model:open="open">
    <DialogPortal>
      <DialogOverlay class="ui-overlay fixed inset-0 z-50 bg-ink/60 backdrop-blur-[2px]" />
      <DialogContent
        class="ui-dialog fixed top-1/2 left-1/2 z-50 flex max-h-[calc(100dvh-2rem)] w-[calc(100vw-2rem)] -translate-1/2 flex-col border-2 border-ink bg-white text-ink shadow-[6px_6px_0_0_var(--color-lime)] outline-none"
        :class="width"
      >
        <div class="flex items-start gap-3 border-b-2 border-ink px-5 py-4">
          <div class="min-w-0 flex-1">
            <DialogTitle class="sport-title text-2xl">{{ title }}</DialogTitle>
            <DialogDescription v-if="description" class="mt-1 text-sm leading-normal text-muted">{{ description }}</DialogDescription>
          </div>
          <DialogClose aria-label="Đóng" class="press -mt-1 -mr-2 flex size-9 flex-none items-center justify-center text-muted transition-colors hover:bg-paper hover:text-ink">
            <X class="size-5" aria-hidden="true" />
          </DialogClose>
        </div>

        <div class="overflow-y-auto px-5 py-4">
          <slot />
        </div>

        <div v-if="$slots.footer" class="flex flex-wrap justify-end gap-2 border-t border-line px-5 py-3.5">
          <slot name="footer" :close="() => (open = false)" />
        </div>
      </DialogContent>
    </DialogPortal>
  </DialogRoot>
</template>
