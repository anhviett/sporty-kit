<script setup>
import { onMounted, ref } from 'vue'

/**
 * Ảnh có khung giữ chỗ: nếu file chưa có (lỗi tải), hiện ô xám ghi đường dẫn cần thêm.
 * Vị trí (relative/absolute) do nơi dùng truyền qua class, component không tự đặt để tránh xung đột.
 * Ảnh đặt trong public/, ví dụ src="/images/home/hero.jpg" → public/images/home/hero.jpg.
 * Slot "fallback": nội dung thay cho ô xám khi chưa có ảnh.
 */
defineProps({
  src: { type: String, required: true },
  alt: { type: String, default: '' },
  dark: { type: Boolean, default: false },
})

const missing = ref(false)
const img = ref(null)

// Ảnh có thể lỗi trước khi Vue gắn @error (trang render sẵn từ server): kiểm tra lại khi mount.
onMounted(() => {
  if (img.value?.complete && img.value.naturalWidth === 0) {
    missing.value = true
  }
})
</script>

<template>
  <div class="overflow-hidden" :class="missing && !$slots.fallback ? (dark ? 'bg-white/5' : 'bg-edge') : ''">
    <img v-if="!missing" ref="img" :src="src" :alt="alt" loading="lazy" class="size-full object-cover" @error="missing = true" />
    <slot v-else-if="$slots.fallback" name="fallback" />
    <div v-else class="flex size-full items-center justify-center p-3 text-center text-xs" :class="dark ? 'text-white/40' : 'text-subtle'">
      [Ảnh] public{{ src }}
    </div>
    <slot />
  </div>
</template>
