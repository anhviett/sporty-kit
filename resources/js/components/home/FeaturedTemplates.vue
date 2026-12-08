<script setup>
import { Link } from '@inertiajs/vue3'
import { ArrowRight } from 'lucide-vue-next'
import { computed, ref } from 'vue'
import JerseyIcon from '@/components/JerseyIcon.vue'
import SectionHeading from '@/components/home/SectionHeading.vue'
import { swatch } from '@/lib/colors'
import Button from '@/components/ui/Button.vue'
import { design } from '@/routes'
import { index as templatesIndex, show as templateShow } from '@/routes/templates'

/**
 * Mẫu áo nổi bật, lọc nhanh theo môn. Mẫu chưa có ảnh thì hiện hình áo theo màu của mẫu.
 * templates: [{ id, name, color, image, sport, sportName, price, isNew }] từ HomeController.
 * Không có ô chọn size như shop bán lẻ: size của từng người lấy từ danh sách đội lúc đặt.
 */
const props = defineProps({
  templates: { type: Array, default: () => [] },
  sports: { type: Array, default: () => [] },
})

const filter = ref('all')
const tabs = computed(() => [{ code: 'all', name: 'Tất cả' }, ...props.sports.map((s) => ({ code: s.code, name: s.name }))])
const visible = computed(() => (filter.value === 'all' ? props.templates : props.templates.filter((t) => t.sport === filter.value)))

const money = (v) => (v == null ? 'Báo giá theo gói' : 'từ ' + new Intl.NumberFormat('vi-VN').format(v) + 'đ/bộ')
</script>

<template>
  <section id="mau-ao" class="page-wrap flex scroll-mt-28 flex-col gap-6 pb-14 md:pb-20">
    <div class="flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
      <SectionHeading eyebrow="Mẫu mới nhất" title="Mẫu áo" highlight="nổi bật" />
      <div class="no-scrollbar -mx-5 flex gap-2 overflow-x-auto px-5 md:mx-0 md:px-0" role="tablist">
        <Button
          v-for="t in tabs"
          :key="t.code"
          variant="chip"
          size="sm"
          role="tab"
          :aria-selected="filter === t.code"
          :active="filter === t.code"
          class="flex-none border px-4 text-xs font-bold tracking-wider uppercase"
          :class="filter === t.code ? '' : 'border-rim text-ash hover:border-white/40 hover:text-white'"
          @click="filter = t.code"
        >
          {{ t.name }}
        </Button>
      </div>
    </div>

    <TransitionGroup v-if="visible.length" tag="div" name="grid" class="relative grid grid-cols-2 gap-3 md:grid-cols-3 md:gap-4 lg:grid-cols-4">
      <Link
        v-for="t in visible"
        :key="t.id"
        :href="templateShow.url(t.id)"
        class="group relative flex flex-col overflow-hidden border border-rim bg-panel transition-colors duration-300 hover:border-lime/60"
      >
        <div class="relative flex aspect-[4/5] items-center justify-center overflow-hidden bg-[radial-gradient(circle_at_50%_40%,#232323,#121212_70%)]">
          <img v-if="t.image" :src="t.image" :alt="t.name" loading="lazy" class="size-full object-cover transition-transform duration-500 group-hover:scale-105" />
          <JerseyIcon
            v-else
            :size="130"
            :color="t.color"
            :kind="t.sport === 'basketball' ? 'basketball' : 'shirt'"
            class="drop-shadow-[0_16px_20px_rgb(0_0_0/0.5)] transition-transform duration-500 group-hover:scale-110 group-hover:-rotate-3"
          />
          <span v-if="t.isNew" class="absolute top-2.5 left-2.5 bg-lime px-2 py-0.5 text-[10px] font-bold tracking-wider text-ink uppercase">Mới</span>
          <span class="absolute top-2.5 right-2.5 border border-white/15 bg-black/50 px-2 py-0.5 text-[10px] font-semibold tracking-wider text-white/80 uppercase backdrop-blur">{{ t.sportName }}</span>

          <!-- Thanh "Xem mẫu" trượt lên khi rê chuột (PC) -->
          <span class="absolute inset-x-0 bottom-0 hidden translate-y-full items-center justify-center gap-2 bg-lime py-2.5 text-xs font-bold tracking-wider text-ink uppercase transition-transform duration-300 group-hover:translate-y-0 lg:flex">
            Xem mẫu <ArrowRight class="size-3.5" />
          </span>
        </div>
        <div class="flex flex-col gap-1 p-3 md:p-4">
          <h3 class="sport-title truncate text-lg text-white md:text-xl">{{ t.name }}</h3>
          <div class="flex items-center justify-between gap-2">
            <p class="text-xs font-semibold text-lime md:text-sm">{{ money(t.price) }}</p>
            <span class="size-3.5 flex-none rounded-full ring-1 ring-white/20" :style="{ backgroundColor: swatch(t.color) }" />
          </div>
        </div>
      </Link>
    </TransitionGroup>
    <p v-else class="border border-rim bg-panel p-6 text-center text-sm text-ash">Chưa có mẫu cho môn này.</p>

    <div class="flex flex-col items-center gap-3">
      <Link
        :href="templatesIndex.url({ query: filter === 'all' ? {} : { mon: filter } })"
        class="group press flex h-12 items-center gap-2 border border-white/25 px-7 text-sm font-bold tracking-wider text-white uppercase hover:border-lime hover:text-lime"
      >
        Xem tất cả mẫu
        <ArrowRight class="size-4 transition-transform duration-200 group-hover:translate-x-1" />
      </Link>
      <p class="text-sm text-ash">
        Không ưng mẫu nào?
        <Link :href="design.url()" class="font-bold text-lime underline">Tải ảnh áo lên và tự thiết kế</Link>
      </p>
    </div>
  </section>
</template>
