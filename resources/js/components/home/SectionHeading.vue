<script setup>
// Tiêu đề section kiểu cửa hàng tối: dòng nhỏ lime có vạch + tiêu đề chữ nén in hoa. highlight = phần tô lime ở cuối tiêu đề.
defineProps({
  eyebrow: { type: String, required: true },
  title: { type: String, required: true },
  highlight: { type: String, default: '' },
})
</script>

<template>
  <div v-reveal class="flex flex-col gap-2">
    <span class="flex items-center gap-2 text-xs font-semibold tracking-[0.2em] text-lime uppercase md:text-sm">
      <span class="h-0.5 w-6 bg-lime" aria-hidden="true" />
      {{ eyebrow }}
    </span>
    <h2 class="sport-title text-4xl text-balance text-white md:text-5xl">
      {{ title }} <span v-if="highlight" class="text-lime">{{ highlight }}</span>
    </h2>
    <slot />
  </div>
</template>
