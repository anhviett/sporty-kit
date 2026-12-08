<script setup>
import { Link, usePage } from '@inertiajs/vue3'
import { ref } from 'vue'
import { ArrowRight, CircleCheck } from 'lucide-vue-next'
import SiteLogo from '@/components/site/SiteLogo.vue'
import Button from '@/components/ui/Button.vue'
import { home } from '@/routes'
import { lookup } from '@/routes/orders'
import { show as policyShow } from '@/routes/policies'
import { index as templatesIndex } from '@/routes/templates'

const page = usePage()
const year = new Date().getFullYear()

// href rỗng = trang chưa có, hiện dạng chữ mờ.
const columns = [
  {
    title: 'Liên kết nhanh',
    links: [
      { label: 'Trang chủ', href: home.url() },
      { label: 'Mẫu áo', href: templatesIndex.url() },
      { label: 'Giới thiệu', href: '#gioi-thieu' },
    ],
  },
  {
    title: 'Hỗ trợ',
    links: [
      { label: 'Hướng dẫn đặt áo', href: `${home.url()}#cach-dat` },
      { label: 'Tìm lại đơn', href: lookup.url() },
      { label: 'Giao hàng và thanh toán', href: policyShow.url('shipping') },
      { label: 'Chính sách đổi trả', href: policyShow.url('returns') },
      { label: 'Liên hệ qua Zalo', href: page.props.zaloUrl },
    ],
  },
]

// Link mạng xã hội lấy từ config/shop.php (SHOP_FACEBOOK_URL…); mạng nào chưa điền thì không hiện.
// Lucide không có logo thương hiệu nên hiện chữ.
const socials = page.props.socials ?? []

// Bản tin: chưa có backend lưu email, tạm chỉ báo đã nhận.
// TODO: route POST /ban-tin + bảng subscribers.
const email = ref('')
const subscribed = ref(false)
const subscribe = () => {
  subscribed.value = true
  email.value = ''
}
</script>

<template>
  <footer id="gioi-thieu" class="border-t border-rim bg-black text-white">
    <div class="page-wrap grid gap-10 py-12 sm:grid-cols-2 md:py-16 lg:gap-8" :class="socials.length ? 'lg:grid-cols-[1.3fr_1fr_1fr_1fr_1.6fr]' : 'lg:grid-cols-[1.3fr_1fr_1fr_1.6fr]'">
      <div class="flex flex-col gap-3">
        <SiteLogo />
        <p class="max-w-xs text-sm leading-relaxed text-ash">Áo đội in tên, số. Giá công khai, giao đúng hẹn.</p>
        <p class="text-sm text-ash">Zalo: <a :href="page.props.zaloUrl" class="font-semibold text-white hover:text-lime">{{ page.props.zaloPhone }}</a></p>
      </div>

      <nav v-for="col in columns" :key="col.title" class="flex flex-col gap-3" :aria-label="col.title">
        <h3 class="text-xs font-bold tracking-[0.2em] text-lime uppercase">{{ col.title }}</h3>
        <ul class="flex flex-col gap-2 text-sm">
          <li v-for="l in col.links" :key="l.label">
            <Link v-if="l.href && l.href.startsWith('/')" :href="l.href" class="text-ash hover:text-white">{{ l.label }}</Link>
            <a v-else-if="l.href" :href="l.href" class="text-ash hover:text-white">{{ l.label }}</a>
            <span v-else class="text-white/30">{{ l.label }}</span>
          </li>
        </ul>
      </nav>

      <div v-if="socials.length" class="flex flex-col gap-3">
        <h3 class="text-xs font-bold tracking-[0.2em] text-lime uppercase">Theo dõi</h3>
        <div class="flex flex-wrap gap-2">
          <a
            v-for="s in socials"
            :key="s.label"
            :href="s.href"
            target="_blank"
            rel="noopener"
            class="press border border-rim px-3 py-1.5 text-xs font-semibold text-white/80 hover:border-lime hover:bg-lime hover:text-ink"
          >
            {{ s.label }}
          </a>
        </div>
      </div>

      <div class="flex flex-col gap-3 sm:col-span-2 lg:col-span-1">
        <h3 class="text-xs font-bold tracking-[0.2em] text-lime uppercase">Nhận bản tin</h3>
        <p class="text-sm text-ash">Mẫu áo mới và ưu đãi cho đội.</p>
        <form class="flex border border-rim bg-panel focus-within:border-lime" @submit.prevent="subscribe">
          <label for="newsletter-email" class="sr-only">Email</label>
          <input
            id="newsletter-email"
            v-model="email"
            type="email"
            required
            placeholder="Email của bạn"
            class="min-w-0 flex-1 px-3.5 py-2.5 bg-transparent text-sm text-white outline-none placeholder:text-white/35 focus:transform-none focus:shadow-none"
          />
          <Button type="submit" plain class="min-h-0 w-12 px-0 hover:bg-white" aria-label="Đăng ký">
            <ArrowRight class="size-5" />
          </Button>
        </form>
        <Transition name="swap">
          <p v-if="subscribed" class="flex items-center gap-1.5 text-sm text-lime"><CircleCheck class="size-4" /> Đã đăng ký. Cảm ơn bạn!</p>
        </Transition>
      </div>
    </div>

    <div class="border-t border-rim">
      <div class="page-wrap flex flex-col gap-2 py-5 text-xs text-white/40 sm:flex-row sm:items-center sm:justify-between">
        <span>© {{ year }} {{ page.props.shopName }}. Bảo lưu mọi quyền.</span>
        <span class="flex gap-3">
          <Link :href="policyShow.url('privacy')" class="hover:text-white">Chính sách bảo mật</Link>
          <span aria-hidden="true">|</span>
          <Link :href="policyShow.url('terms')" class="hover:text-white">Điều khoản dịch vụ</Link>
        </span>
      </div>
    </div>
  </footer>
</template>
