<script setup>
import { ref } from 'vue'
import { usePoll } from '@inertiajs/vue3'
import AppShell from '@/components/AppShell.vue'
import PageHeader from '@/components/PageHeader.vue'
import StickyBar from '@/components/StickyBar.vue'
import { home } from '@/routes'
import { track } from '@/routes/orders'

// Trang riêng của đội trưởng (link /q/{manage_token}). token ở đây là track_token để tạo link theo dõi.
const props = defineProps({
  token: { type: String, default: 'demo' },
  order: {
    type: Object,
    default: () => ({ team: 'FC [tên đội]', code: '#0001', deposit: null, paid: 0, deposited: false, bank: '[Ngân hàng]', account: '[Số tài khoản]', content: 'COC 0001' }),
  },
  members: {
    type: Array,
    default: () => [
      { num: '10', name: 'MINH', size: 'L' },
      { num: '7', name: 'HÙNG', size: 'XL' },
      { num: '9', name: 'TUẤN', size: 'M' },
    ],
  },
  zaloUrl: { type: String, default: '#' },
})

// Chờ shop xác nhận cọc: hỏi lại server mỗi 30 giây, dừng khi đã nhận đủ.
const { stop: stopPoll } = usePoll(30000, { only: ['order'], onSuccess: () => { if (props.order.deposited) stopPoll() } }, { background: 'pause', mode: 'rest', autoStart: !props.order.deposited })

const money = (v) => (v == null ? '[tiền cọc]' : new Intl.NumberFormat('vi-VN').format(v) + 'đ')

const origin = typeof window !== 'undefined' ? window.location.origin : ''
const links = [
  { key: 'track', label: 'Link theo dõi tiến độ (gửi cả đội)', url: () => origin + track.url(props.token) },
]
const copied = ref('')
const copy = async (l) => {
  await navigator.clipboard?.writeText(l.url())
  copied.value = l.key
  setTimeout(() => (copied.value = ''), 2000)
}
</script>

<template>
  <AppShell>
    <PageHeader :title="order.team" :back-href="home.url()" />

    <div class="mx-auto w-full max-w-5xl md:grid md:grid-cols-2 md:items-start md:gap-6 md:px-8 md:pt-6 lg:gap-8">
      <!-- Cột trái: cọc + link -->
      <div>
        <!-- Đã nhận cọc (shop xác nhận khoản chuyển khoản trong trang quản trị) -->
        <section v-if="order.deposited" class="stagger mx-5 mt-4 flex flex-col gap-2 bg-lime p-4 text-ink md:mx-0 md:mt-0 md:p-5">
          <div class="sport-title text-[28px]">✓ Đã nhận cọc {{ money(order.paid) }}</div>
          <p class="text-sm leading-normal">Shop đã nhận tiền và bắt đầu duyệt mẫu, danh sách. Theo dõi tiến độ bằng link bên dưới.</p>
        </section>

        <!-- Đặt cọc -->
        <section v-else class="stagger mx-5 mt-4 flex flex-col gap-3 bg-ink p-4 text-white md:mx-0 md:mt-0 md:p-5">
          <div class="sport-title text-[28px] text-lime">Đặt cọc {{ money(order.deposit) }}</div>
          <div class="flex items-center gap-4">
            <div class="flex size-[132px] flex-none items-center justify-center bg-white text-center text-xs text-muted lg:size-[160px]">[Mã QR VietQR]</div>
            <div class="text-sm leading-relaxed text-[#d4d4d4]">
              {{ order.bank }}<br />
              STK: {{ order.account }}<br />
              Nội dung: <span class="font-bold text-lime">{{ order.content }}</span>
            </div>
          </div>
          <p v-if="order.paid" class="text-[13px] font-semibold text-lime">Đã nhận {{ money(order.paid) }}, còn thiếu {{ money(Math.max((order.deposit ?? 0) - order.paid, 0)) }}.</p>
          <p class="text-[13px] text-ash">Shop xác nhận khi tiền về, trang này tự cập nhật. Không cần gửi ảnh chuyển khoản.</p>
        </section>

        <!-- Link -->
        <section class="stagger flex flex-col gap-3 px-5 pt-5 md:px-0" style="--i: 2">
          <h2 class="sport-title text-2xl text-white">Link của đội</h2>
          <div v-for="l in links" :key="l.key" class="flex flex-col gap-2 border-2 border-ink bg-white p-3">
            <div class="text-sm font-bold">{{ l.label }}</div>
            <div class="truncate text-[13px] text-muted">{{ l.url() }}</div>
            <button
              type="button"
              class="sport-title press min-h-11 text-lg"
              :class="copied === l.key ? 'bg-lime text-ink' : 'bg-ink text-lime hover:bg-[#2a2a2a]'"
              @click="copy(l)"
            >
              <Transition name="swap" mode="out-in">
                <span :key="copied === l.key ? 'done' : 'idle'" class="inline-block">{{ copied === l.key ? '✓ Đã sao chép' : 'Sao chép link' }}</span>
              </Transition>
            </button>
          </div>
        </section>

        <div class="stagger mx-5 mt-5 bg-lime p-4 text-sm leading-normal md:mx-0" style="--i: 3">
          <span class="sport-title text-lg">Chỉ dành cho bạn.</span> Đừng gửi link này vào nhóm. Cả đội dùng link theo dõi ở trên.
        </div>
      </div>

      <!-- Cột phải: danh sách -->
      <section class="flex flex-col gap-2 px-5 pt-5 pb-5 md:px-0 md:pt-0">
        <h2 class="sport-title text-2xl text-white">Danh sách ({{ members.length }} người)</h2>
        <div v-for="(m, i) in members" :key="i" class="stagger flex items-center gap-3 border-2 border-ink bg-white p-2.5" :style="{ '--i': Math.min(i + 2, 14) }">
          <div class="sport-title flex size-11 flex-none items-center justify-center bg-ink text-2xl text-lime">{{ m.num }}</div>
          <div class="flex-1 text-[15px] font-bold">{{ m.name }}</div>
          <div class="sport-title text-xl">{{ m.size }}</div>
        </div>
      </section>
    </div>

    <div class="md:h-10" />

    <StickyBar>
      <a :href="zaloUrl" class="sport-title cut-r press flex min-h-[50px] items-center justify-center bg-lime text-[22px] text-ink">Chat Zalo với shop</a>
    </StickyBar>
  </AppShell>
</template>
