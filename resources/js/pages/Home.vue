<script setup>
import { Head } from '@inertiajs/vue3'
import CommunityBanner from '@/components/home/CommunityBanner.vue'
import FeaturedTemplates from '@/components/home/FeaturedTemplates.vue'
import FeatureStrip from '@/components/home/FeatureStrip.vue'
import HeroBanner from '@/components/home/HeroBanner.vue'
import HowItWorks from '@/components/home/HowItWorks.vue'
import QuickOrder from '@/components/home/QuickOrder.vue'
import SiteFooter from '@/components/site/SiteFooter.vue'
import SiteHeader from '@/components/site/SiteHeader.vue'
import TickerBand from '@/components/home/TickerBand.vue'

/**
 * Trang chủ (HomeController@index), giao diện cửa hàng tối nhấn lime. Mỗi phần là một component trong components/home.
 * Phần đặt sân (QuickBooking, FeaturedVenues) và phụ kiện (ShopGear) đã có sẵn component, chưa gắn vào trang.
 */
defineProps({
  featured: { type: Array, default: () => [] },
  sports: { type: Array, default: () => [] },
})
</script>

<template>
  <div class="flex min-h-screen flex-col bg-vault font-sans text-white antialiased">
    <Head title="Trang chủ" />
    <SiteHeader />

    <main class="flex-1">
      <HeroBanner :sports="sports" />
      <TickerBand />
      <QuickOrder :sports="sports" />
      <FeatureStrip />
      <FeaturedTemplates :templates="featured" :sports="sports" />
      <HowItWorks />
      <CommunityBanner />
    </main>

    <SiteFooter />
  </div>
</template>
