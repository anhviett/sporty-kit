<script setup>
// CHƯA DÙNG: phần "Sân nổi bật" giữ lại cho giai đoạn sau (đặt sân / bán lẻ), hiện không có trên trang chủ.
import { Lightbulb, MapPin, Shirt, SquareParking, Star, Wifi } from 'lucide-vue-next'
import Photo from '@/components/home/Photo.vue'
import SectionHeading from '@/components/home/SectionHeading.vue'

/**
 * Sân nổi bật. Dữ liệu mẫu: chưa có bảng sân trong DB.
 * TODO: khi có model Venue, truyền từ controller (props venues) và bỏ mảng này.
 */
const AMENITIES = {
  parking: { icon: SquareParking, label: 'Bãi đỗ xe' },
  locker: { icon: Shirt, label: 'Phòng thay đồ' },
  wifi: { icon: Wifi, label: 'Wi-Fi' },
  lights: { icon: Lightbulb, label: 'Đèn đêm' },
}

const venues = [
  { name: 'Sân Arena Quận 7', area: 'Quận 7, TP.HCM', rating: 4.8, price: '300.000đ', image: '/images/home/venue-1.jpg', amenities: ['parking', 'locker', 'lights'] },
  { name: 'Sân Thể thao Bình Thạnh', area: 'Bình Thạnh, TP.HCM', rating: 4.7, price: '280.000đ', image: '/images/home/venue-2.jpg', amenities: ['parking', 'locker', 'wifi'] },
  { name: 'Goal House Thủ Đức', area: 'Thủ Đức, TP.HCM', rating: 4.9, price: '350.000đ', image: '/images/home/venue-3.jpg', amenities: ['parking', 'locker', 'wifi'] },
]
</script>

<template>
  <section class="page-wrap grid gap-6 pb-14 md:pb-20 lg:grid-cols-[1fr_3fr] lg:gap-8">
    <SectionHeading eyebrow="Sân nổi bật" title="Sân bóng tốt gần bạn" class="lg:pt-4">
      <p class="hidden text-sm leading-relaxed text-subtle lg:block">Đánh giá thật từ người chơi. Giá thuê hiển thị rõ theo giờ.</p>
    </SectionHeading>

    <!-- Mobile: trượt ngang; từ tablet: lưới 3 cột -->
    <div class="no-scrollbar -mx-5 flex snap-x snap-mandatory gap-4 overflow-x-auto px-5 pb-2 md:mx-0 md:grid md:grid-cols-3 md:overflow-visible md:px-0">
      <article
        v-for="(v, i) in venues"
        :key="v.name"
        v-reveal="i"
        class="group w-[78%] flex-none snap-start overflow-hidden rounded-xl bg-surface shadow-sm ring-1 ring-edge transition-[transform,box-shadow] duration-300 hover:-translate-y-1 hover:shadow-xl hover:shadow-dark/10 sm:w-[45%] md:w-auto"
      >
        <Photo :src="v.image" :alt="v.name" class="relative aspect-[16/9] [&_img]:transition-transform [&_img]:duration-500 group-hover:[&_img]:scale-105">
          <span class="absolute right-2.5 bottom-2.5 flex items-center gap-1 rounded-md bg-dark/85 px-2 py-1 text-xs font-semibold text-white">
            <Star class="size-3 fill-current text-white" /> {{ v.rating }}
          </span>
        </Photo>
        <div class="flex flex-col gap-2 p-3.5">
          <h3 class="font-semibold text-dark">{{ v.name }}</h3>
          <div class="flex items-center justify-between gap-2 text-xs text-subtle">
            <span class="flex items-center gap-1"><MapPin class="size-3.5" /> {{ v.area }}</span>
            <span>từ <b class="text-sm text-dark">{{ v.price }}</b>/giờ</span>
          </div>
          <ul class="flex gap-2 pt-1">
            <li v-for="a in v.amenities" :key="a" :title="AMENITIES[a].label" class="flex size-7 items-center justify-center rounded-md border border-edge text-subtle">
              <component :is="AMENITIES[a].icon" class="size-4" :stroke-width="1.75" />
              <span class="sr-only">{{ AMENITIES[a].label }}</span>
            </li>
          </ul>
        </div>
      </article>
    </div>
  </section>
</template>
