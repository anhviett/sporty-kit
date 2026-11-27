<script setup>
import { Link, usePage } from '@inertiajs/vue3'
import { home } from '@/routes'

// Logo chữ: hai vạch xiên lime + tên shop (shopName chia sẻ từ HandleInertiaRequests).
const page = usePage()
</script>

<template>
  <Link :href="home.url()" class="group flex items-center gap-2.5" aria-label="Về trang chủ">
    <span class="flex gap-1 transition-transform duration-300 group-hover:-skew-x-12" aria-hidden="true">
      <span class="h-6 w-2.5 -skew-x-[20deg] rounded-[2px] bg-lime" />
      <span class="h-6 w-2.5 -skew-x-[20deg] rounded-[2px] bg-lime" />
    </span>
    <span class="sport-title text-2xl tracking-wide text-white">{{ page.props.shopName }}</span>
  </Link>
</template>
