<script setup>
import { Link } from '@inertiajs/vue3'

// Nút lớn cắt vát. variant: 'lime' (nền xanh) hoặc 'ink' (nền đen, chữ xanh).
defineProps({
  href: { type: String, required: true },
  variant: { type: String, default: 'lime' },
})
</script>

<template>
  <Link
    :href="href"
    class="sport-title cut-r press flex min-h-[54px] items-center justify-center text-2xl hover:-translate-y-0.5"
    :class="variant === 'ink' ? 'bg-ink text-lime' : 'bg-lime text-ink'"
  >
    <slot />
  </Link>
</template>
