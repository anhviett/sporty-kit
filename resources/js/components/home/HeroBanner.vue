<script setup>
import { Link } from '@inertiajs/vue3'
import { ArrowRight } from 'lucide-vue-next'
import { computed } from 'vue'
import JerseyIcon from '@/components/JerseyIcon.vue'
import Photo from '@/components/home/Photo.vue'
import { index as templatesIndex } from '@/routes/templates'

/**
 * Hero kiểu cửa hàng: chữ lớn bên trái, ảnh áo lớn bên phải trên nền phát sáng lime.
 * Chưa có ảnh public/images/home/hero-jersey.png thì hiện hình áo phẳng màu lime.
 * sports: như QuickOrder, dùng để đếm số môn và lấy giá thấp nhất.
 */
const props = defineProps({
  sports: { type: Array, default: () => [] },
})

const lowestPrice = computed(() => {
  const prices = props.sports.flatMap((s) => Object.values(s.tiers ?? {}).flat()).map((t) => t.price).filter((p) => p != null)
  return prices.length ? Math.min(...prices) : null
})

const stats = computed(() => [
  { value: props.sports.length, label: 'Môn thể thao' },
  { value: 3, label: 'Bước đặt áo' },
  { value: 1, label: 'Link theo dõi đơn' },
])
</script>

<template>
  <section class="relative isolate overflow-hidden">
    <!-- Lưới mờ trang trí -->
    <div
      class="absolute inset-0 -z-10 [background-image:linear-gradient(rgb(255_255_255/0.03)_1px,transparent_1px),linear-gradient(90deg,rgb(255_255_255/0.03)_1px,transparent_1px)] [background-size:56px_56px] [mask-image:radial-gradient(ellipse_at_center,black_30%,transparent_75%)]"
      aria-hidden="true"
    />

    <div class="page-wrap grid items-center gap-10 py-12 md:py-16 lg:grid-cols-[1.1fr_1fr] lg:py-20">
      <div class="flex flex-col items-start gap-5">
        <span class="stagger flex items-center gap-2 border border-lime/40 px-3 py-1 text-[11px] font-semibold tracking-[0.2em] text-lime uppercase">
          <span class="size-1.5 animate-pulse rounded-full bg-lime" aria-hidden="true" />
          Áo đội in tên, số
        </span>
        <h1 class="stagger sport-title text-[56px] leading-[1.02] sm:text-[72px] lg:text-[88px]" style="--i: 1">
          <span class="block text-white">Đội của bạn.</span>
          <span class="block text-lime">Áo của bạn.</span>
        </h1>
        <p class="stagger max-w-md text-base text-ash md:text-lg" style="--i: 2">
          Chọn mẫu, dán danh sách từ nhóm chat, tên số size tự tách. Giá công khai, giao đúng hẹn.
        </p>
        <div class="stagger flex flex-wrap gap-3 pt-1" style="--i: 3">
          <Link :href="templatesIndex.url()" class="cut-r group press flex h-12 items-center gap-2 bg-lime pr-8 pl-6 text-sm font-bold tracking-wider text-ink uppercase hover:bg-white">
            Chọn mẫu áo
            <ArrowRight class="size-4 transition-transform duration-200 group-hover:translate-x-1" />
          </Link>
          <a href="#cach-dat" class="press flex h-12 items-center border border-white/25 px-6 text-sm font-bold tracking-wider text-white uppercase hover:border-lime hover:text-lime">
            Cách đặt
          </a>
        </div>

        <dl class="stagger mt-6 grid w-full max-w-md grid-cols-3" style="--i: 4">
          <div v-for="(s, i) in stats" :key="s.label" class="flex flex-col gap-1.5 border-rim pr-3 [&:not(:first-child)]:border-l [&:not(:first-child)]:pl-4">
            <dt class="order-2 text-[10px] leading-snug font-semibold tracking-[0.18em] text-ash uppercase">{{ s.label }}</dt>
            <dd class="flex flex-col gap-1.5">
              <span class="flex items-center gap-2 text-[10px] font-semibold tracking-[0.2em] text-lime" aria-hidden="true">
                {{ String(i + 1).padStart(2, '0') }}
                <span class="h-px w-6 bg-lime/60" />
              </span>
              <span class="text-3xl font-semibold text-white tabular-nums">{{ s.value }}</span>
            </dd>
          </div>
        </dl>
      </div>

      <!-- Ảnh áo -->
      <div class="relative mx-auto flex aspect-square w-full max-w-[520px] items-center justify-center">
        <div class="absolute inset-[8%] rounded-full bg-[radial-gradient(circle,rgb(151_251_87/0.28),transparent_65%)] blur-2xl" aria-hidden="true" />
        <span
          class="sport-title pointer-events-none absolute inset-x-0 top-1/2 -translate-y-1/2 text-center text-[120px] text-transparent select-none [-webkit-text-stroke:1.5px_rgb(255_255_255/0.08)] sm:text-[160px]"
          aria-hidden="true"
        >
          Áo đội
        </span>
        <Photo src="images/home/hero-jersey.png" alt="Áo thi đấu in tên số" class="relative [&_img]:object-contain [&_img]:drop-shadow-[0_30px_40px_rgb(0_0_0/0.6)]">
          <!-- <template #fallback>
            <div class="flex size-full items-center justify-center">

              <JerseyIcon :size="300" color="#97fb57" number="10" class="drop-shadow-[0_30px_40px_rgb(0_0_0/0.6)]" />
            </div>
          </template> -->
        </Photo>

        <!-- Thẻ giá nổi -->
        <div class="absolute bottom-[8%] left-0 border border-rim bg-panel/90 px-4 py-3 backdrop-blur sm:left-[4%]">
          <div class="text-[11px] tracking-wider text-ash uppercase">Giá từ</div>
          <div class="sport-title text-2xl text-lime">
            {{ lowestPrice == null ? 'Báo giá theo gói' : new Intl.NumberFormat('vi-VN').format(lowestPrice) + 'đ/bộ' }}
          </div>
        </div>
      </div>
    </div>
  </section>
</template>
