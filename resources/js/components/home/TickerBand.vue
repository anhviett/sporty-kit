<script setup>
// Dải chữ chạy ngang giữa hero và phần ước tính giá. Lặp danh sách 2 lần để chạy liền mạch.
const words = ['Áo bóng đá', 'Áo cầu lông', 'Áo bóng rổ', 'In tên số', 'Giá công khai', 'Giao đúng hẹn']
</script>

<template>
  <div class="overflow-hidden py-3" aria-hidden="true">
    <div class="-mx-4 -rotate-1 overflow-hidden bg-lime py-3 text-ink">
      <div class="flex w-max animate-marquee motion-reduce:animate-none">
        <span v-for="(w, i) in [...words, ...words]" :key="i" class="sport-title flex items-center gap-6 pr-6 text-xl md:text-2xl">
          {{ w }}
          <span class="size-2 rotate-45 bg-ink" />
        </span>
      </div>
    </div>
  </div>
</template>
