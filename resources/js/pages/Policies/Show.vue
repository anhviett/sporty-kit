<script setup>
import { Head, Link, usePage } from '@inertiajs/vue3'
import AppShell from '@/components/AppShell.vue'
import PageHeader from '@/components/PageHeader.vue'
import SiteFooter from '@/components/site/SiteFooter.vue'
import SiteHeader from '@/components/site/SiteHeader.vue'
import { home } from '@/routes'
import { show as policyShow } from '@/routes/policies'

// Trang chính sách (PolicyController). html là Markdown trong resources/policies đã chuyển sang HTML ở server.
defineProps({
  slug: { type: String, required: true },
  title: { type: String, required: true },
  html: { type: String, required: true },
  pages: { type: Array, default: () => [] },
})

const zaloUrl = usePage().props.zaloUrl
</script>

<template>
  <AppShell>
    <Head :title="title" />
    <SiteHeader />
    <PageHeader bare :title="title" :back-href="home.url()" />

    <div class="mx-auto w-full max-w-3xl px-5 pt-4 pb-12 md:px-8 md:pt-6">
      <!-- Chuyển nhanh giữa các trang chính sách -->
      <nav class="stagger -mx-5 flex gap-2 overflow-x-auto px-5 pb-2 md:mx-0 md:flex-wrap md:px-0" aria-label="Các trang chính sách">
        <Link
          v-for="page in pages"
          :key="page.slug"
          :href="policyShow.url(page.slug)"
          class="press flex-none border-2 px-3 py-1.5 text-[13px] font-bold whitespace-nowrap"
          :class="page.slug === slug ? 'border-lime bg-lime text-ink' : 'border-rim text-white/80 hover:border-lime hover:text-white'"
          :aria-current="page.slug === slug ? 'page' : undefined"
        >
          {{ page.title }}
        </Link>
      </nav>

      <article
        class="stagger mt-5 text-[15px] leading-relaxed text-[#d4d4d4] [&_a]:font-bold [&_a]:text-lime [&_a]:underline [&_h2]:sport-title [&_h2]:mt-8 [&_h2]:mb-3 [&_h2]:text-2xl [&_h2]:text-white [&_li]:mt-1.5 [&_li]:pl-1 [&_p]:mt-3 [&_strong]:text-white [&_ul]:mt-3 [&_ul]:list-disc [&_ul]:pl-5 [&>*:first-child]:mt-0"
        style="--i: 1"
        v-html="html"
      />

      <div class="stagger mt-10 bg-ink p-4 text-sm leading-relaxed text-ash" style="--i: 2">
        Còn thắc mắc? <a :href="zaloUrl" class="font-bold text-lime underline">Nhắn shop qua Zalo</a>, shop trả lời trong ngày.
      </div>
    </div>

    <SiteFooter />
  </AppShell>
</template>
