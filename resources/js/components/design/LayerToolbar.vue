<script setup>
import { Pencil, Trash2 } from 'lucide-vue-next'
import { printColors } from '@/lib/colors'

// Thanh công cụ nhỏ nổi trên lớp đang chọn của JerseyEditor: màu chữ, sửa chữ (chỉ với chữ) và xoá.
// Vị trí do JerseyEditor đặt qua style. Chặn mousedown / touchstart để bấm nút không bỏ chọn lớp.
defineProps({
  layer: { type: Object, required: true }, // { id, type: 'text' | 'image', fill? }
})

defineEmits(['color', 'edit', 'remove'])
</script>

<template>
  <div
    class="absolute z-10 flex -translate-x-1/2 items-center gap-1 border-2 border-ink bg-white p-1 shadow-[3px_3px_0_0_var(--color-lime)]"
    @mousedown.stop
    @touchstart.stop
  >
    <template v-if="layer.type === 'text'">
      <button
        v-for="color in printColors"
        :key="color"
        type="button"
        class="size-5 flex-none rounded-full ring-1 ring-ink/30"
        :class="{ 'ring-2 ring-ink ring-offset-1': layer.fill === color }"
        :style="{ backgroundColor: color }"
        :aria-label="`Đổi màu chữ ${color}`"
        :aria-pressed="layer.fill === color"
        @click="$emit('color', color)"
      />
      <button type="button" class="ml-1 flex size-7 items-center justify-center hover:bg-lime/40" aria-label="Sửa chữ" @click="$emit('edit')">
        <Pencil class="size-4" aria-hidden="true" />
      </button>
    </template>
    <button type="button" class="flex size-7 items-center justify-center text-red-600 hover:bg-red-100" aria-label="Xoá" @click="$emit('remove')">
      <Trash2 class="size-4" aria-hidden="true" />
    </button>
  </div>
</template>
