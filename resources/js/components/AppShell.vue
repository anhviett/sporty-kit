<script setup>
// background: ảnh nền tối của mọi trang khách (mặc định bg-2.png như trang Mẫu áo). Truyền '' để dùng nền sáng.
// Có ảnh nền thì chữ nằm thẳng trên nền phải dùng màu sáng (white / ash), thẻ trắng giữ nguyên.
defineProps({
  background: { type: String, default: '/images/home/bg-2.png' },
})
</script>

<template>
  <!-- Khung trang: tràn toàn màn hình. Nội dung từng trang tự căn giữa và co giãn theo mobile / tablet / PC. -->
  <div class="relative isolate flex w-full flex-col font-sans text-ink" :class="background ? 'bg-ink' : 'bg-paper'">
    <!-- Ảnh nền cố định khi cuộn, phủ lớp tối để chữ và thẻ dễ đọc -->
    <div
      v-if="background"
      aria-hidden="true"
      class="pointer-events-none fixed inset-0 -z-10 bg-cover bg-center"
      :style="{ backgroundImage: `url(${background})` }"
    >
      <div class="absolute inset-0 bg-ink/55" />
    </div>
    <slot />
  </div>
</template>
