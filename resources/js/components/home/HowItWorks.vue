<script setup>
import { ClipboardList, PackageCheck, Shirt } from 'lucide-vue-next'
import SectionHeading from '@/components/home/SectionHeading.vue'

const steps = [
  { icon: Shirt, title: 'Chọn mẫu và gói', text: 'Thấy giá ngay, không phải nhắn hỏi.' },
  { icon: ClipboardList, title: 'Dán danh sách đội', text: 'Tên, số, size tự tách từ tin nhắn nhóm.' },
  { icon: PackageCheck, title: 'Cọc và nhận áo', text: 'Cọc bằng QR, theo dõi tiến độ qua một link.' },
]
</script>

<template>
  <section id="cach-dat" class="scroll-mt-28 border-y border-rim bg-panel">
    <div class="page-wrap flex flex-col gap-8 py-14 md:py-20">
      <SectionHeading eyebrow="Cách hoạt động" title="Đặt áo cả đội trong" highlight="3 bước" />

      <ol class="grid gap-px border border-rim bg-rim md:grid-cols-3">
        <li v-for="(s, i) in steps" :key="s.title" v-reveal="i" class="group relative flex flex-col gap-4 overflow-hidden bg-vault p-6 md:p-8">
          <span
            class="sport-title mr-4 absolute -top-4 -right-1 text-[110px] text-transparent transition-[-webkit-text-stroke-color] duration-300 [-webkit-text-stroke:1.5px_var(--color-rim)] group-hover:[-webkit-text-stroke-color:var(--color-lime)]"
            aria-hidden="true"
          >
            0{{ i + 1 }}
          </span>
          <component :is="s.icon" class="size-9 text-lime" :stroke-width="1.5" />
          <div class="relative">
            <h3 class="sport-title text-2xl text-white">{{ s.title }}</h3>
            <p class="mt-1 text-sm text-ash">{{ s.text }}</p>
          </div>
        </li>
      </ol>
    </div>
  </section>
</template>
