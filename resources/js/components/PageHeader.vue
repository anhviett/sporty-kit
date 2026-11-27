<script setup>
import { Link } from '@inertiajs/vue3'

// Thanh đầu trang đen. progress = số bước đã xong (0 = không hiện thanh tiến độ).
defineProps({
  title: { type: String, required: true },
  backHref: { type: String, default: '' },
  step: { type: String, default: '' }, // ví dụ 'Bước 1/3'
  progress: { type: Number, default: 0 },
  // bare: bỏ nền đen, dùng khi trang đã có SiteHeader và ảnh nền (vd. trang Mẫu áo).
  bare: { type: Boolean, default: false },
})
</script>

<template>
  <header class="[view-transition-name:page-header]" :class="bare ? '' : 'bg-ink'">
    <div class="mx-auto flex w-full max-w-6xl items-center gap-2 px-3 py-2 md:px-6 md:py-3">
      <Link
        v-if="backHref"
        :href="backHref"
        aria-label="Quay lại"
        class="press group flex size-11 items-center justify-center"
      >
        <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="#97FB57" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="transition-transform duration-200 group-hover:-translate-x-1">
          <path d="M15 5l-7 7 7 7" />
        </svg>
      </Link>
      <h1 class="sport-title text-[28px] text-white md:text-[36px]" :class="{ 'pl-2': !backHref }">{{ title }}</h1>
      <span v-if="step" class="sport-title ml-auto text-lg text-lime md:text-xl">{{ step }}</span>
    </div>
    <div v-if="progress" class="flex h-1.5">
      <div v-for="n in 3" :key="n" class="flex-1 bg-[#3a3a3a]">
        <!-- Bước hiện tại chạy thanh từ trái sang khi vào trang -->
        <div
          v-if="n <= progress"
          class="h-full origin-left bg-lime"
          :class="n === progress ? 'animate-grow-x' : ''"
        />
      </div>
    </div>
  </header>
</template>
