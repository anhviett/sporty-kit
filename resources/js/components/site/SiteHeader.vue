<script setup>
import { Link, usePage } from '@inertiajs/vue3'
import { onBeforeUnmount, onMounted, ref } from 'vue'
import { ChevronDown, Menu, Search, X } from 'lucide-vue-next'
import SiteLogo from '@/components/site/SiteLogo.vue'
import { home } from '@/routes'
import { index as templatesIndex } from '@/routes/templates'

/**
 * Thanh điều hướng chung kiểu cửa hàng tối: dải thông báo + thanh menu dính đầu trang, đổ bóng khi cuộn.
 * Mục có soon: true chưa có trang (hiện nhãn "Sắp có", không bấm được).
 */
defineProps({
  ctaHref: { type: String, default: '' },
})

const page = usePage()

const nav = [
  { key: 'home', label: 'Trang chủ', href: home.url() },
  {
    key: 'shop',
    label: 'Mẫu áo',
    href: templatesIndex.url(),
    children: [
      { label: 'Áo bóng đá', href: templatesIndex.url({ query: { mon: 'football' } }) },
      { label: 'Áo cầu lông', href: templatesIndex.url({ query: { mon: 'badminton' } }) },
      { label: 'Áo bóng rổ', href: templatesIndex.url({ query: { mon: 'basketball' } }) },
    ],
  },
  { key: 'how', label: 'Cách đặt', href: `${home.url()}#cach-dat` },
  // TODO: trang danh sách sân (/san-bong) khi có backend đặt sân.
  { key: 'pitches', label: 'Sân bóng', soon: true },
  // TODO: trang trận đấu / ghép kèo (/tran-dau).
  { key: 'matches', label: 'Trận đấu', soon: true },
  { key: 'about', label: 'Giới thiệu', href: '#gioi-thieu' },
]

const isActive = (item) => item.href && page.url.split('?')[0] === item.href

const scrolled = ref(false)
const menuOpen = ref(false)
const onScroll = () => (scrolled.value = window.scrollY > 24)

onMounted(() => {
  onScroll()
  window.addEventListener('scroll', onScroll, { passive: true })
})
onBeforeUnmount(() => window.removeEventListener('scroll', onScroll))
</script>

<template>
  <header class="sticky top-0 z-40 [view-transition-name:site-header]">
    <!-- Dải thông báo -->
    <p class="bg-lime px-4 py-1.5 text-center text-[11px] font-bold tracking-[0.15em] text-ink uppercase md:text-xs">
      Giá công khai <span class="mx-1.5 opacity-40">/</span> Soát lỗi trước khi in <span class="mx-1.5 opacity-40">/</span> Giao đúng hẹn
    </p>

    <div
      class="border-b border-rim bg-vault/95 backdrop-blur-md transition-shadow duration-300"
      :class="{ 'shadow-lg shadow-black/50': scrolled || menuOpen }"
    >
      <div class="page-wrap flex h-16 items-center gap-6">
        <SiteLogo />

        <!-- Menu PC -->
        <nav class="ml-auto hidden items-center gap-1 lg:flex" aria-label="Điều hướng chính">
          <div v-for="item in nav" :key="item.key" class="group relative">
            <span
              v-if="item.soon"
              class="flex cursor-default items-center gap-1.5 px-3 py-2 text-xs font-semibold tracking-wider text-white/35 uppercase"
              aria-disabled="true"
            >
              {{ item.label }}
              <span class="rounded-sm border border-white/20 px-1 py-px text-[9px] tracking-normal">Sắp có</span>
            </span>
            <Link
              v-else
              :href="item.href"
              class="relative flex items-center gap-1 px-3 py-2 text-xs font-semibold tracking-wider uppercase"
              :class="isActive(item) ? 'text-lime' : 'text-white/80 hover:text-white'"
            >
              {{ item.label }}
              <ChevronDown v-if="item.children" class="size-3.5 transition-transform duration-200 group-hover:rotate-180" />
              <span
                class="absolute inset-x-3 -bottom-0.5 h-0.5 origin-left bg-lime transition-transform duration-300"
                :class="isActive(item) ? 'scale-x-100' : 'scale-x-0 group-hover:scale-x-100'"
              />
            </Link>

            <!-- Dropdown -->
            <div
              v-if="item.children"
              class="invisible absolute top-full left-0 pt-2 opacity-0 transition-[opacity,visibility] duration-200 group-focus-within:visible group-focus-within:opacity-100 group-hover:visible group-hover:opacity-100"
            >
              <div class="w-48 border border-rim bg-panel p-1.5 shadow-xl shadow-black/60">
                <Link
                  v-for="child in item.children"
                  :key="child.href"
                  :href="child.href"
                  class="block px-3 py-2 text-sm font-medium text-white/80 hover:bg-white/5 hover:text-lime"
                >
                  {{ child.label }}
                </Link>
              </div>
            </div>
          </div>
        </nav>

        <div class="ml-auto flex items-center gap-1 lg:ml-0">
          <Link :href="templatesIndex.url()" class="press flex size-10 items-center justify-center text-white hover:text-lime" aria-label="Tìm mẫu áo">
            <Search class="size-5" />
          </Link>
          <!-- TODO: giỏ hàng khi cửa hàng bán lẻ (giày, bóng...). Hiện đặt áo theo đơn đội nên chưa cần.
          <button class="relative flex size-10 items-center justify-center text-white"><ShoppingCart class="size-5" /></button>
          -->
          <a :href="ctaHref || templatesIndex.url()" class="cut-both press ml-2 hidden h-10 items-center bg-lime px-5 text-xs font-bold tracking-wider text-ink uppercase hover:bg-white sm:flex">
            Đặt áo ngay
          </a>
          <button
            type="button"
            class="press flex size-10 items-center justify-center text-white hover:text-lime lg:hidden"
            :aria-expanded="menuOpen"
            aria-label="Mở menu"
            @click="menuOpen = !menuOpen"
          >
            <component :is="menuOpen ? X : Menu" class="size-6" />
          </button>
        </div>
      </div>

      <!-- Menu mobile / tablet -->
      <Transition name="drop">
        <nav v-if="menuOpen" class="border-t border-rim lg:hidden" aria-label="Điều hướng chính">
          <div class="page-wrap flex flex-col py-3">
            <template v-for="item in nav" :key="item.key">
              <span v-if="item.soon" class="flex items-center justify-between py-3 text-sm font-semibold tracking-wider text-white/35 uppercase">
                {{ item.label }}
                <span class="border border-white/20 px-1.5 py-0.5 text-[10px] tracking-normal">Sắp có</span>
              </span>
              <Link v-else :href="item.href" class="py-3 text-sm font-semibold tracking-wider uppercase" :class="isActive(item) ? 'text-lime' : 'text-white'" @click="menuOpen = false">
                {{ item.label }}
              </Link>
              <div v-if="item.children" class="mb-2 flex flex-wrap gap-2">
                <Link
                  v-for="child in item.children"
                  :key="child.href"
                  :href="child.href"
                  class="border border-rim px-3 py-1.5 text-sm text-white/80 hover:border-lime hover:text-lime"
                >
                  {{ child.label }}
                </Link>
              </div>
            </template>
            <a :href="ctaHref || templatesIndex.url()" class="press mt-3 flex h-12 items-center justify-center bg-lime text-sm font-bold tracking-wider text-ink uppercase sm:hidden" @click="menuOpen = false">
              Đặt áo ngay
            </a>
          </div>
        </nav>
      </Transition>
    </div>
  </header>
</template>
