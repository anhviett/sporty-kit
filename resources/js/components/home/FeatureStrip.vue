<script setup>
import { BadgeCheck, CalendarClock, Headset, Tags } from 'lucide-vue-next'

const features = [
  { icon: Tags, title: 'Giá công khai', text: 'Không phụ phí ẩn' },
  { icon: BadgeCheck, title: 'In tên số chuẩn', text: 'Soát lỗi trước khi in' },
  { icon: CalendarClock, title: 'Giao đúng hẹn', text: 'Trễ hẹn được giảm giá' },
  { icon: Headset, title: 'Hỗ trợ qua Zalo', text: 'Luôn sẵn sàng giúp bạn' },
]
</script>

<template>
  <section class="page-wrap py-10 md:py-14">
    <ul class="grid grid-cols-2 gap-px border border-rim bg-rim lg:grid-cols-4">
      <li v-for="(f, i) in features" :key="f.title" v-reveal="i" class="group flex flex-col items-start gap-3 bg-vault p-4 sm:flex-row sm:items-center md:gap-4 md:p-5">
        <span class="flex size-11 flex-none items-center justify-center border border-rim text-lime transition-colors duration-300 group-hover:border-lime group-hover:bg-lime group-hover:text-ink">
          <component :is="f.icon" class="size-5" :stroke-width="1.75" />
        </span>
        <div>
          <div class="text-sm font-semibold text-white md:text-base">{{ f.title }}</div>
          <div class="text-xs text-ash md:text-sm">{{ f.text }}</div>
        </div>
      </li>
    </ul>
  </section>
</template>
