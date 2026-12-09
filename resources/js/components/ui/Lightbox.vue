<script setup>
import { computed, ref, watch } from 'vue'
import { DialogClose, DialogContent, DialogDescription, DialogOverlay, DialogPortal, DialogRoot, DialogTitle } from 'reka-ui'
import { ChevronLeft, ChevronRight, X } from 'lucide-vue-next'
import Spinner from '@/components/Spinner.vue'

// Xem ảnh phóng to (Reka UI Dialog, không thêm thư viện): nền tối, Esc / bấm ra ngoài / nút ✕ để đóng.
// Nhiều ảnh thì chuyển bằng nút, phím ← → hoặc vuốt ngang trên điện thoại.
// Dùng: <Lightbox v-model:open="open" v-model:index="i" :images="[{ src, alt, caption }]" />
const open = defineModel('open', { type: Boolean, default: false })
const index = defineModel('index', { type: Number, default: 0 })

const props = defineProps({
  images: { type: Array, required: true },
})

const current = computed(() => props.images[index.value] ?? props.images[0])
const many = computed(() => props.images.length > 1)
const loading = ref(true)

watch([open, () => current.value?.src], () => (loading.value = true))

const go = (step) => {
  if (!many.value) return
  index.value = (index.value + step + props.images.length) % props.images.length
}

const onKey = (e) => {
  if (e.key === 'ArrowLeft') go(-1)
  if (e.key === 'ArrowRight') go(1)
}

// Vuốt ngang trên 50px thì đổi ảnh; vuốt dọc thì bỏ qua để không lẫn với cuộn.
let startX = 0
let startY = 0
const onTouchStart = (e) => {
  startX = e.touches[0].clientX
  startY = e.touches[0].clientY
}
const onTouchEnd = (e) => {
  const dx = e.changedTouches[0].clientX - startX
  const dy = e.changedTouches[0].clientY - startY
  if (Math.abs(dx) > 50 && Math.abs(dx) > Math.abs(dy)) go(dx < 0 ? 1 : -1)
}
</script>

<template>
  <DialogRoot v-model:open="open">
    <DialogPortal>
      <DialogOverlay class="ui-overlay fixed inset-0 z-50 bg-black/90 backdrop-blur-sm" />
      <DialogContent
        class="ui-dialog fixed inset-0 z-50 flex flex-col text-white outline-none"
        @keydown="onKey"
        @touchstart.passive="onTouchStart"
        @touchend="onTouchEnd"
      >
        <DialogTitle class="sr-only">{{ current?.alt || 'Xem ảnh' }}</DialogTitle>
        <DialogDescription class="sr-only">Bấm Esc hoặc nút đóng để quay lại. Dùng phím mũi tên để chuyển ảnh.</DialogDescription>

        <div class="flex flex-none items-center gap-3 px-4 py-3">
          <div class="flex-1 text-sm font-semibold text-ash">
            <span v-if="many">{{ index + 1 }} / {{ images.length }}</span>
          </div>
          <DialogClose aria-label="Đóng" class="press flex size-11 items-center justify-center bg-white/10 transition-colors hover:bg-lime hover:text-ink">
            <X class="size-6" aria-hidden="true" />
          </DialogClose>
        </div>

        <!-- Bấm vào vùng trống quanh ảnh cũng đóng -->
        <div class="relative flex min-h-0 flex-1 items-center justify-center px-4" @click.self="open = false">
          <Spinner v-if="loading" class="absolute text-lime" />
          <Transition name="swap" mode="out-in">
            <img
              v-if="current"
              :key="current.src"
              :src="current.src"
              :alt="current.alt || ''"
              class="max-h-full max-w-full object-contain transition-opacity duration-200 select-none"
              :class="loading ? 'opacity-0' : 'opacity-100'"
              draggable="false"
              @load="loading = false"
              @error="loading = false"
            />
          </Transition>

          <template v-if="many">
            <button type="button" aria-label="Ảnh trước" class="press absolute left-2 flex size-11 items-center justify-center bg-white/10 transition-colors hover:bg-lime hover:text-ink md:left-6" @click="go(-1)">
              <ChevronLeft class="size-6" aria-hidden="true" />
            </button>
            <button type="button" aria-label="Ảnh sau" class="press absolute right-2 flex size-11 items-center justify-center bg-white/10 transition-colors hover:bg-lime hover:text-ink md:right-6" @click="go(1)">
              <ChevronRight class="size-6" aria-hidden="true" />
            </button>
          </template>
        </div>

        <div class="flex-none px-4 pt-3 pb-[max(1rem,env(safe-area-inset-bottom))] text-center text-sm leading-normal text-[#d4d4d4]">
          <slot name="caption" :image="current">{{ current?.caption }}</slot>
        </div>
      </DialogContent>
    </DialogPortal>
  </DialogRoot>
</template>
