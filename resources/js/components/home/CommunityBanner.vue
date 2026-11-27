<script setup>
import { usePage } from '@inertiajs/vue3'
import { ArrowRight, Swords, UserPlus } from 'lucide-vue-next'

/**
 * Cộng đồng: hiện dẫn vào nhóm Zalo của shop.
 * TODO: trang tìm người chơi / ghép trận riêng khi có tính năng Trận đấu.
 */
const page = usePage()

const perks = [
  { icon: UserPlus, label: 'Tìm người chơi' },
  { icon: Swords, label: 'Tham gia trận đấu' },
]
</script>

<template>
  <section id="cong-dong" class="page-wrap scroll-mt-28 py-14 md:py-20">
    <div v-reveal class="cut-bottom-lg relative isolate overflow-hidden bg-lime px-6 py-10 text-ink md:px-12 md:py-14">
      <span
        class="sport-title pointer-events-none absolute -right-4 -bottom-10 -z-10 text-[150px] text-transparent select-none [-webkit-text-stroke:2px_rgb(18_18_18/0.12)] md:text-[220px]"
        aria-hidden="true"
      >
        Ra sân
      </span>

      <div class="flex flex-col gap-6 md:flex-row md:items-center md:justify-between">
        <div class="flex max-w-xl flex-col gap-3">
          <span class="text-xs font-bold tracking-[0.2em] uppercase">Cộng đồng bóng đá</span>
          <h2 class="sport-title text-4xl md:text-5xl">Thiếu người? Ghép kèo ngay.</h2>
          <p class="text-ink/75">Tìm người chơi, tham gia trận đấu và trở thành một phần của gia đình bóng đá.</p>
          <ul class="flex flex-wrap gap-2 pt-1">
            <li v-for="p in perks" :key="p.label" class="flex items-center gap-1.5 border border-ink/20 px-3 py-1.5 text-sm font-semibold">
              <component :is="p.icon" class="size-4" /> {{ p.label }}
            </li>
          </ul>
        </div>
        <a
          :href="page.props.zaloUrl"
          class="group press flex h-12 flex-none items-center justify-center gap-2 self-start bg-ink px-7 text-sm font-bold tracking-wider text-white uppercase hover:bg-black md:self-center"
        >
          Tham gia ngay
          <ArrowRight class="size-4 transition-transform duration-200 group-hover:translate-x-1" />
        </a>
      </div>
    </div>
  </section>
</template>
