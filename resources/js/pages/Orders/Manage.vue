<script setup>
import { computed, ref } from 'vue'
import { Link, useForm, usePoll } from '@inertiajs/vue3'
import AppShell from '@/components/AppShell.vue'
import PageHeader from '@/components/PageHeader.vue'
import StickyBar from '@/components/StickyBar.vue'
import Button from '@/components/ui/Button.vue'
import Lightbox from '@/components/ui/Lightbox.vue'
import FormField from '@/components/ui/FormField.vue'
import TextInput from '@/components/ui/TextInput.vue'
import CopyRosterButton from '@/components/CopyRosterButton.vue'
import { home } from '@/routes'
import { email as emailRoute, lookup, reopenRoster, track } from '@/routes/orders'
import { clearErrorsOnChange, pattern, validate } from '@/lib/form'
import { Mail } from 'lucide-vue-next'

// Trang riêng của đội trưởng (link /q/{manage_token}). token ở đây là track_token để tạo link theo dõi.
const props = defineProps({
  token: { type: String, default: 'demo' },
  order: {
    type: Object,
    default: () => ({ team: 'FC [tên đội]', code: '#0001', deposit: null, total: null, paid: 0, balance: null, deposited: false, cancelled: false, bank: '[Ngân hàng]', account: '[Số tài khoản]', content: 'COC 0001', qr: null, design: null, printMode: 'name_number', printColor: 'white', sizes: [], email: null }),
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
  // manage_token khi còn sửa được danh sách (đã chốt, shop chưa nhận tiền); null thì danh sách đã khóa.
  editToken: { type: String, default: null },
  // manage_token để lưu email nhận thông báo.
  manageToken: { type: String, default: 'demo' },
})

// Email nhận thông báo khi đơn đổi trạng thái. Để trống rồi lưu là thôi nhận.
const emailForm = useForm({ email: props.order.email ?? '' })
clearErrorsOnChange(emailForm)
const emailSaved = ref(false)
const saveEmail = () => {
  if (!validate(emailForm, { email: [pattern(/^[^\s@]+@[^\s@]+\.[^\s@]+$/, 'Email chưa đúng, ví dụ ten@gmail.com.')] })) return
  emailForm.submit(emailRoute(props.manageToken), {
    preserveScroll: true,
    onSuccess: () => {
      emailForm.defaults()
      emailSaved.value = true
      setTimeout(() => (emailSaved.value = false), 2500)
    },
  })
}

// Mở lại danh sách rồi quay về trang soát lại để sửa.
const reopen = useForm({})
const editRoster = () => reopen.submit(reopenRoster(props.editToken))

// Chờ shop xác nhận tiền: hỏi lại server mỗi 30 giây, dừng khi đơn huỷ hoặc không còn gì phải trả.
const settled = () => props.order.cancelled || (props.order.deposited && !(props.order.balance > 0))
const { stop: stopPoll } = usePoll(30000, { only: ['order'], onSuccess: () => { if (settled()) stopPoll() } }, { background: 'pause', mode: 'rest', autoStart: !settled() })

const viewingDesign = ref(false)

const copyRoster = computed(() => ({
  team: props.order.team,
  code: props.order.code,
  printMode: props.order.printMode,
  printColor: props.order.printColor,
  sizes: props.order.sizes ?? [],
  members: props.members.map((m) => ({ number: m.num, name: m.name, size: m.size })),
}))

const money = (v) => (v == null ? '[số tiền]' : new Intl.NumberFormat('vi-VN').format(v) + 'đ')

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
        <!-- Đơn đã huỷ -->
        <section v-if="order.cancelled" class="stagger mx-5 mt-4 flex flex-col gap-2 bg-red-600 p-4 text-white md:mx-0 md:mt-0 md:p-5">
          <div class="sport-title text-[28px]">Đơn đã huỷ</div>
          <p class="text-sm leading-normal">Không cần chuyển thêm tiền cho đơn này. Nếu đã chuyển khoản hoặc cần đặt lại, nhắn shop qua Zalo.</p>
        </section>

        <!-- Đã nhận cọc (shop xác nhận khoản chuyển khoản trong trang quản trị) -->
        <section v-else-if="order.deposited" class="stagger mx-5 mt-4 flex flex-col gap-2 bg-lime p-4 text-ink md:mx-0 md:mt-0 md:p-5">
          <div class="sport-title text-[28px]">{{ order.balance === 0 ? '✓ Đã thanh toán đủ' : '✓ Đã nhận cọc' }} {{ money(order.paid) }}</div>
          <p class="text-sm leading-normal">
            {{ order.balance === 0 ? 'Shop đã nhận đủ tiền cho đơn này. Cảm ơn đội bạn!' : 'Shop đã nhận tiền và bắt đầu duyệt mẫu, danh sách. Theo dõi tiến độ bằng link bên dưới.' }}
          </p>
        </section>

        <!-- Phần còn lại sau khi cọc -->
        <section v-if="!order.cancelled && order.deposited && order.balance > 0" class="stagger mx-5 mt-4 flex flex-col gap-3 bg-ink p-4 text-white md:mx-0 md:p-5" style="--i: 1">
          <div class="sport-title text-[28px] text-lime">Còn lại {{ money(order.balance) }}</div>
          <div class="text-[13px] text-ash">Tổng đơn {{ money(order.total) }}, đã trả {{ money(order.paid) }}.</div>
          <div class="flex items-center gap-4">
            <a v-if="order.qr" :href="order.qr" target="_blank" rel="noopener" class="block size-[132px] flex-none bg-white p-1 lg:size-[160px]" aria-label="Mở mã QR chuyển khoản">
              <img :src="order.qr" alt="Mã QR chuyển khoản phần còn lại" class="size-full object-contain" />
            </a>
            <div class="text-sm leading-relaxed text-[#d4d4d4]">
              {{ order.bank }}<br />
              STK: {{ order.account }}<br />
              Nội dung: <span class="font-bold text-lime">{{ order.content }}</span>
            </div>
          </div>
          <p class="text-[13px] text-ash">Chuyển khoản trước hoặc trả khi nhận áo. Trang này tự cập nhật khi shop xác nhận.</p>
        </section>

        <!-- Đặt cọc -->
        <section v-if="!order.cancelled && !order.deposited" class="stagger mx-5 mt-4 flex flex-col gap-3 bg-ink p-4 text-white md:mx-0 md:mt-0 md:p-5">
          <div class="sport-title text-[28px] text-lime">Đặt cọc {{ money(order.deposit) }}</div>
          <div class="flex items-center gap-4">
            <a v-if="order.qr" :href="order.qr" target="_blank" rel="noopener" class="block size-[132px] flex-none bg-white p-1 lg:size-[160px]" aria-label="Mở mã QR chuyển khoản">
              <img :src="order.qr" alt="Mã QR chuyển khoản" class="size-full object-contain" />
            </a>
            <div v-else class="flex size-[132px] flex-none items-center justify-center bg-white p-2 text-center text-xs text-muted lg:size-[160px]">Chuyển khoản theo thông tin bên cạnh</div>
            <div class="text-sm leading-relaxed text-[#d4d4d4]">
              {{ order.bank }}<br />
              STK: {{ order.account }}<br />
              Nội dung: <span class="font-bold text-lime">{{ order.content }}</span>
            </div>
          </div>
          <p v-if="order.paid" class="text-[13px] font-semibold text-lime">Đã nhận {{ money(order.paid) }}, còn thiếu {{ money(Math.max((order.deposit ?? 0) - order.paid, 0)) }}.</p>
          <p class="text-[13px] text-ash">Shop xác nhận khi tiền về, trang này tự cập nhật. Không cần gửi ảnh chuyển khoản.</p>
        </section>

        <!-- Mẫu đã chốt ngoài web -->
        <div v-if="order.design" class="stagger px-5 pt-5 md:px-0" style="--i: 2">
          <button v-if="order.design" type="button" class="group flex w-full cursor-zoom-in items-center gap-3 border-2 border-ink bg-white p-2.5 text-left" @click="viewingDesign = true">
            <img :src="order.design" alt="Mẫu áo shop đã chốt" loading="lazy" class="size-16 flex-none object-cover transition-transform duration-300 group-hover:scale-105" />
            <span class="flex-1">
              <span class="block text-[15px] font-bold">Mẫu áo đã chốt với shop</span>
              <span class="block text-[13px] text-muted">Bấm để xem ảnh lớn</span>
            </span>
          </button>
        </div>

        <!-- Link -->
        <section class="stagger flex flex-col gap-3 px-5 pt-5 md:px-0" style="--i: 2">
          <h2 class="sport-title text-2xl text-white">Link của đội</h2>
          <div v-for="l in links" :key="l.key" class="flex flex-col gap-2 border-2 border-ink bg-white p-3">
            <div class="text-sm font-bold">{{ l.label }}</div>
            <div class="truncate text-[13px] text-muted">{{ l.url() }}</div>
            <Button :variant="copied === l.key ? 'lime' : 'ink'" @click="copy(l)">
              <Transition name="swap" mode="out-in">
                <span :key="copied === l.key ? 'done' : 'idle'" class="inline-block">{{ copied === l.key ? '✓ Đã sao chép' : 'Sao chép link' }}</span>
              </Transition>
            </Button>
          </div>
        </section>

        <!-- Email nhận thông báo -->
        <form class="stagger flex flex-col gap-3 px-5 pt-5 md:px-0" style="--i: 3" novalidate @submit.prevent="saveEmail">
          <h2 class="sport-title text-2xl text-white">Nhận thông báo qua email</h2>
          <FormField dark :error="emailForm.errors.email" data-field="email" :hint="order.email ? 'Shop gửi email mỗi khi đơn đổi trạng thái. Xoá trống rồi lưu để thôi nhận.' : 'Để lại email, shop báo bạn mỗi khi đơn đã cọc, đang may, đang giao…'">
            <TextInput v-model="emailForm.email" :icon="Mail" type="email" inputmode="email" placeholder="ten@gmail.com" maxlength="255" clearable autocomplete="email" aria-label="Email nhận thông báo" />
          </FormField>
          <Button type="submit" :variant="emailSaved ? 'lime' : 'ink'" :loading="emailForm.processing" :disabled="!emailForm.isDirty && !emailSaved">
            <Transition name="swap" mode="out-in">
              <span :key="emailSaved ? 'done' : 'idle'" class="inline-block">{{ emailSaved ? '✓ Đã lưu' : 'Lưu email' }}</span>
            </Transition>
          </Button>
        </form>

        <div class="stagger mx-5 mt-5 bg-lime p-4 text-sm leading-normal md:mx-0" style="--i: 4">
          <span class="sport-title text-lg">Chỉ dành cho bạn.</span> Đừng gửi link này vào nhóm. Cả đội dùng link theo dõi ở trên.
          Lưu link trang này lại. Lỡ mất thì vào <Link :href="lookup.url()" class="font-bold underline">Tìm lại đơn</Link> với số điện thoại lúc đặt và mã đơn <span class="font-bold">{{ order.content }}</span>.
        </div>
      </div>

      <!-- Cột phải: danh sách -->
      <section class="flex flex-col gap-2 px-5 pt-5 pb-5 md:px-0 md:pt-0">
        <div class="flex items-center justify-between gap-3">
          <div class="flex flex-wrap items-center justify-between gap-2">
          <h2 class="sport-title text-2xl text-white">Danh sách ({{ members.length }} người)</h2>
          <CopyRosterButton :roster="copyRoster" />
        </div>
          <Button v-if="editToken" variant="chip" size="sm" :loading="reopen.processing" @click="editRoster">Sửa danh sách</Button>
        </div>
        <p v-if="editToken" class="text-[13px] text-ash">Còn sửa được đến khi shop nhận tiền cọc.</p>
        <div v-for="(m, i) in members" :key="i" class="stagger flex items-center gap-3 border-2 border-ink bg-white p-2.5" :style="{ '--i': Math.min(i + 2, 14) }">
          <div class="sport-title flex size-11 flex-none items-center justify-center bg-ink text-2xl text-lime">{{ m.num }}</div>
          <div class="flex-1 text-[15px] font-bold">{{ m.name }}</div>
          <div class="sport-title text-xl">{{ m.size }}</div>
        </div>
      </section>
    </div>

    <Lightbox v-if="order.design" v-model:open="viewingDesign" :images="[{ src: order.design, alt: 'Mẫu áo đã chốt với shop', caption: 'Mẫu áo đã chốt với shop' }]" />

    <div class="md:h-10" />

    <StickyBar>
      <a :href="zaloUrl" class="sport-title cut-r press flex min-h-[50px] items-center justify-center bg-lime text-[22px] text-ink">Chat Zalo với shop</a>
    </StickyBar>
  </AppShell>
</template>
