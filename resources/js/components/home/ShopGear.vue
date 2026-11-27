<script setup>
// CHƯA DÙNG: phần "Cửa hàng phụ kiện" giữ lại cho giai đoạn sau (đặt sân / bán lẻ), hiện không có trên trang chủ.
import { Link } from '@inertiajs/vue3'
import { ArrowRight, ChevronLeft, ChevronRight, Star } from 'lucide-vue-next'
import { ref } from 'vue'
import Photo from '@/components/home/Photo.vue'
import SectionHeading from '@/components/home/SectionHeading.vue'
import { index as templatesIndex } from '@/routes/templates'

/**
 * Cửa hàng: áo thi đấu đã bán thật (dẫn tới danh sách mẫu).
 * Giày, quần, bóng là dữ liệu mẫu, chưa bán (soon: true).
 * TODO: khi có bán lẻ, lấy sản phẩm từ DB và thêm giỏ hàng.
 */
const products = [
  { name: 'Áo thi đấu in tên số', price: 'Giá theo gói', rating: 4.9, image: '/images/home/shop-shirt.png', href: templatesIndex.url() },
  { name: 'Giày đá bóng', price: '1.200.000đ', rating: 4.8, image: '/images/home/shop-boots.png', soon: true },
  { name: 'Quần short thi đấu', price: '150.000đ', rating: 4.8, image: '/images/home/shop-shorts.png', soon: true },
  { name: 'Bóng số 5', price: '450.000đ', rating: 4.9, image: '/images/home/shop-ball.png', soon: true },
]

const track = ref(null)
const scrollBy = (dir) => track.value?.scrollBy({ left: dir * track.value.clientWidth * 0.8, behavior: 'smooth' })
</script>

<template>
  <section class="page-wrap grid items-center gap-6 py-14 md:py-20 lg:grid-cols-[1fr_3fr] lg:gap-8">
    <SectionHeading eyebrow="Cửa hàng bóng đá" title="Trang bị cho trận đấu">
      <Link :href="templatesIndex.url()" class="group press mt-3 flex h-11 items-center gap-2 self-start rounded-full bg-dark px-5 text-sm font-semibold text-white hover:bg-primary-dark">
        Xem cửa hàng
        <ArrowRight class="size-4 transition-transform duration-200 group-hover:translate-x-1" />
      </Link>
    </SectionHeading>

    <div class="relative">
      <div ref="track" class="no-scrollbar -mx-5 flex snap-x snap-mandatory gap-4 overflow-x-auto scroll-smooth px-5 pb-2 lg:mx-0 lg:px-0">
        <component
          :is="p.href ? Link : 'div'"
          v-for="(p, i) in products"
          :key="p.name"
          v-reveal="i"
          :href="p.href"
          class="group relative flex w-[60%] flex-none snap-start flex-col overflow-hidden rounded-xl bg-surface ring-1 ring-edge transition-[transform,box-shadow] duration-300 hover:-translate-y-1 hover:shadow-xl hover:shadow-dark/10 sm:w-[38%] lg:w-[calc(25%-12px)]"
        >
          <Photo :src="p.image" :alt="p.name" class="aspect-square bg-canvas [&_img]:object-contain [&_img]:p-4 [&_img]:transition-transform [&_img]:duration-500 group-hover:[&_img]:scale-110" />
          <span v-if="p.soon" class="absolute top-2.5 left-2.5 rounded-full bg-accent px-2 py-0.5 text-[11px] font-bold text-white uppercase">Sắp có</span>
          <div class="flex flex-col gap-1 p-3">
            <h3 class="truncate text-sm font-medium text-subtle">{{ p.name }}</h3>
            <div class="flex items-center justify-between">
              <span class="font-bold text-dark">{{ p.price }}</span>
              <span class="flex items-center gap-1 text-xs font-semibold text-dark"><Star class="size-3.5 fill-amber-400 text-amber-400" /> {{ p.rating }}</span>
            </div>
          </div>
        </component>
      </div>

      <!-- Nút trượt (PC) -->
      <button type="button" class="press absolute top-1/2 -left-4 hidden size-10 -translate-y-1/2 items-center justify-center rounded-full bg-surface shadow-lg ring-1 ring-edge hover:bg-canvas lg:flex" aria-label="Sản phẩm trước" @click="scrollBy(-1)">
        <ChevronLeft class="size-5" />
      </button>
      <button type="button" class="press absolute top-1/2 -right-4 hidden size-10 -translate-y-1/2 items-center justify-center rounded-full bg-surface shadow-lg ring-1 ring-edge hover:bg-canvas lg:flex" aria-label="Sản phẩm tiếp" @click="scrollBy(1)">
        <ChevronRight class="size-5" />
      </button>
    </div>
  </section>
</template>
