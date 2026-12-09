<script setup>
import { computed } from 'vue'
import { inkOn, swatch } from '@/lib/colors'

// Hình áo phẳng đơn giản dùng làm ảnh giữ chỗ. Thay bằng ảnh mẫu thật khi có.
const props = defineProps({
  color: { type: String, default: '#97FB57' }, // tên nhóm màu ("green") hoặc mã hex
  ink: { type: String, default: '' },          // màu chữ tên, số; để trống thì tự chọn theo màu áo
  size: { type: Number, default: 96 },
  kind: { type: String, default: 'shirt' }, // 'shirt' | 'basketball'
  number: { type: String, default: '' },    // hiện số áo ở giữa nếu có
  name: { type: String, default: '' },      // hiện tên in phía trên số (mặt sau áo)
})

const fill = computed(() => swatch(props.color))
const textFill = computed(() => props.ink || inkOn(props.color))
</script>

<template>
  <svg viewBox="0 0 100 100" :width="size" :height="size" aria-hidden="true">
    <path
      v-if="kind === 'shirt'"
      d="M30 10 L10 24 L20 42 L28 38 L28 90 L72 90 L72 38 L80 42 L90 24 L70 10 Q50 24 30 10 Z"
      :fill="fill"
    />
    <path
      v-else
      d="M32 8 L40 8 Q50 28 60 8 L68 8 L74 40 L72 92 L28 92 L26 40 Z"
      :fill="fill"
    />
    <text
      v-if="name"
      x="50"
      y="34"
      text-anchor="middle"
      font-size="8"
      font-weight="800"
      :fill="textFill"
      font-family="Barlow Condensed, sans-serif"
      :textLength="name.length > 9 ? 40 : undefined"
      lengthAdjust="spacingAndGlyphs"
    >{{ name }}</text>
    <text
      v-if="number"
      x="50"
      y="62"
      text-anchor="middle"
      font-size="24"
      font-weight="800"
      font-style="italic"
      :fill="textFill"
      font-family="Barlow Condensed, sans-serif"
    >{{ number }}</text>
  </svg>
</template>
