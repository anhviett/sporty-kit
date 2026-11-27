<script setup>
import { computed, ref } from 'vue'
import { Link } from '@inertiajs/vue3'
import AppShell from '@/components/AppShell.vue'
import JerseyIcon from '@/components/JerseyIcon.vue'
import PageHeader from '@/components/PageHeader.vue'
import SiteFooter from '@/components/site/SiteFooter.vue'
import SiteHeader from '@/components/site/SiteHeader.vue'
import StickyBar from '@/components/StickyBar.vue'
import { index as templatesIndex } from '@/routes/templates'
import { create as orderCreate } from '@/routes/orders'

// Dữ liệu thật: truyền từ TemplateController@show. price = null nghĩa là chưa có giá, hiện [giá].
const props = defineProps({
  template: { type: Object, default: () => ({ id: 1, name: 'Mẫu 01 · Sọc dọc', color: '#97FB57' }) },
  bundles: {
    type: Array,
    default: () => [
      { value: 'shirt_shorts', label: 'Áo + quần' },
      { value: 'shirt', label: 'Chỉ áo' },
      { value: 'shirt_shorts_socks', label: 'Thêm tất' },
    ],
  },
  fabrics: {
    type: Array,
    default: () => [
      { id: 1, name: 'Thun lạnh [tên vải]', extra: 0 },
      { id: 2, name: 'Thun cá sấu [tên vải]', extra: null },
    ],
  },
  // Bậc giá theo từng gói: { shirt_shorts: [{ from, label, price }], ... }
  tiersByBundle: {
    type: Object,
    default: () => ({
      shirt_shorts: [
        { from: 10, label: '10 – 19 bộ', price: null },
        { from: 20, label: '20 – 39 bộ', price: null },
        { from: 40, label: 'Từ 40 bộ', price: null },
      ],
    }),
  },
  minQty: { type: Number, default: 10 },
  depositRate: { type: Number, default: 0.5 },
  zaloUrl: { type: String, default: '#' },
})

const bundle = ref(0)
const fabric = ref(0)
const qty = ref(Math.max(props.minQty, 15))

const tiers = computed(() => props.tiersByBundle[props.bundles[bundle.value]?.value] ?? [])

// Mang lựa chọn sang trang Tạo đơn (?mau=&goi=&vai=&sl=)
const createHref = computed(() =>
  orderCreate.url({
    query: {
      mau: props.template.id,
      goi: props.bundles[bundle.value]?.value,
      vai: props.fabrics[fabric.value]?.id,
      sl: qty.value,
    },
  }),
)

const money = (v) => (v == null ? '[giá]' : new Intl.NumberFormat('vi-VN').format(v) + 'đ')

// Bậc giá hiện tại theo số lượng
const tierIndex = computed(() => {
  let idx = 0
  tiers.value.forEach((t, i) => { if (qty.value >= t.from) idx = i })
  return idx
})
// Vải chưa có giá (extra = null) thì cũng chưa tính được giá bộ, giống PriceCalculator ở backend.
const fabricExtra = computed(() => props.fabrics[fabric.value]?.extra)
const unit = computed(() => {
  const base = tiers.value[tierIndex.value]?.price
  return base == null || fabricExtra.value === null ? null : base + (fabricExtra.value ?? 0)
})
const total = computed(() => (unit.value == null ? null : unit.value * qty.value))
const deposit = computed(() => (total.value == null ? null : Math.round((total.value * props.depositRate) / 1000) * 1000))

const dec = () => { qty.value = Math.max(props.minQty, qty.value - 1) }
const inc = () => { qty.value += 1 }
</script>

<template>
  <AppShell>
    <SiteHeader />
    <PageHeader bare :title="template.name" :back-href="templatesIndex.url()" />

    <div class="mx-auto w-full max-w-6xl lg:grid lg:grid-cols-2 lg:items-start lg:gap-10 lg:px-8 lg:pt-8">
      <!-- Xem trước: trên PC nằm cột trái và dính khi cuộn -->
      <section class="cut-bottom-lg bg-ink/70 px-5 backdrop-blur-sm pt-2 pb-7 lg:sticky lg:top-28 lg:px-8 lg:pt-8 lg:pb-14">
        <div class="flex h-[210px] items-center justify-center gap-7 md:h-[300px] md:gap-12">
          <div class="stagger flex flex-col items-center gap-1.5">
            <JerseyIcon :size="130" :color="template.color" class="md:hidden" />
            <JerseyIcon :size="190" :color="template.color" class="hidden md:block" />
            <span class="text-xs text-ash">Mặt trước</span>
          </div>
          <div class="stagger flex flex-col items-center gap-1.5" style="--i: 2">
            <JerseyIcon :size="130" :color="template.color" number="10" class="md:hidden" />
            <JerseyIcon :size="190" :color="template.color" number="10" class="hidden md:block" />
            <span class="text-xs text-ash">Mặt sau: tên, số</span>
          </div>
        </div>
        <p class="text-center text-xs text-ash">Ảnh minh họa, màu in có thể lệch nhẹ so với màn hình.</p>
      </section>

      <!-- Tùy chọn -->
      <div class="mx-auto w-full max-w-2xl lg:max-w-none">
        <!-- Bộ đồ -->
        <section class="flex flex-col gap-2.5 px-5 pt-3 md:pt-6 lg:px-0 lg:pt-0">
          <h2 class="sport-title text-2xl text-white">Bộ đồ</h2>
          <div class="flex gap-2">
            <button
              v-for="(b, i) in bundles"
              :key="b.value"
              type="button"
              class="press min-h-12 flex-1 border-2 border-ink text-sm"
              :class="bundle === i ? 'bg-lime font-bold shadow-[3px_3px_0_0_var(--color-ink)]' : 'bg-white font-semibold hover:bg-paper'"
              @click="bundle = i"
            >{{ b.label }}</button>
          </div>
        </section>

        <!-- Vải -->
        <section class="flex flex-col gap-2.5 px-5 pt-5 lg:px-0">
          <h2 class="sport-title text-2xl text-white">Loại vải</h2>
          <button
            v-for="(f, i) in fabrics"
            :key="f.name"
            type="button"
            class="press flex min-h-14 items-center justify-between border-2 border-ink px-3.5 text-sm"
            :class="fabric === i ? 'bg-lime font-bold shadow-[3px_3px_0_0_var(--color-ink)]' : 'bg-white hover:bg-paper'"
            @click="fabric = i"
          >
            <span :class="fabric === i ? '' : 'font-semibold'">{{ f.name }}</span>
            <span :class="fabric === i ? '' : 'text-muted'">{{ f.extra == null ? '+[giá]' : '+' + new Intl.NumberFormat('vi-VN').format(f.extra) + 'đ' }}</span>
          </button>
        </section>

        <!-- Số lượng -->
        <section class="flex flex-col gap-2.5 px-5 pt-5 lg:px-0">
          <h2 class="sport-title text-2xl text-white">Số lượng bộ</h2>
          <div class="flex items-center gap-3">
            <button type="button" aria-label="Giảm" class="press size-12 border-2 border-ink bg-white text-2xl font-bold hover:bg-paper disabled:opacity-40" :disabled="qty <= minQty" @click="dec">−</button>
            <div class="sport-title relative h-[48px] w-[72px] overflow-hidden text-center text-[40px] leading-[48px] text-white">
              <Transition name="swap">
                <span :key="qty" class="absolute inset-0">{{ qty }}</span>
              </Transition>
            </div>
            <button type="button" aria-label="Tăng" class="press size-12 border-2 border-ink bg-lime text-2xl font-bold hover:shadow-[3px_3px_0_0_var(--color-ink)]" @click="inc">+</button>
            <span class="text-[13px] text-ash">Tối thiểu {{ minQty }} bộ</span>
          </div>
        </section>

        <div class="md:grid md:grid-cols-2 md:gap-4 md:px-5 md:pt-5 lg:grid-cols-1 lg:px-0">
          <!-- Bảng giá -->
          <section class="mx-5 mt-5 border-2 border-ink bg-white md:m-0">
            <div class="sport-title border-b-2 border-ink px-3.5 py-3 text-[22px]">Giá mỗi bộ theo số lượng</div>
            <div
              v-for="(t, i) in tiers"
              :key="t.label"
              class="flex justify-between px-3.5 py-3 text-sm transition-colors duration-300"
              :class="[i === tierIndex ? 'bg-lime font-bold' : '', i > 0 ? 'border-t border-line' : '']"
            >
              <span>{{ t.label }}</span>
              <span>{{ money(t.price) }}</span>
            </div>
          </section>

          <!-- Tạm tính -->
          <section class="mx-5 mt-4 flex flex-col gap-1.5 border border-white/15 bg-ink p-4 text-white md:m-0 md:justify-center">
            <div class="flex justify-between text-sm text-ash"><span>{{ qty }} bộ × {{ money(unit) }}</span><span>{{ total == null ? '[tạm tính]' : money(total) }}</span></div>
            <div class="sport-title flex justify-between text-[32px]">
              <span>Tổng</span>
              <Transition name="swap" mode="out-in">
                <span :key="total ?? 'none'" class="text-lime">{{ total == null ? '[tổng]' : money(total) }}</span>
              </Transition>
            </div>
            <div class="flex justify-between gap-2 text-sm text-lime"><span>Cọc {{ Math.round(depositRate * 100) }}% khi chốt danh sách</span><span>{{ deposit == null ? '[tiền cọc]' : money(deposit) }}</span></div>
            <div class="mt-1 text-xs text-ash">Dự kiến giao sau [7–10] ngày kể từ khi cọc.</div>
          </section>
        </div>
      </div>
    </div>

    <div class="h-5 md:h-10" />

    <StickyBar>
      <Link :href="createHref" class="sport-title cut-r press flex min-h-[54px] items-center justify-center bg-lime text-2xl text-ink">Tạo đơn với mẫu này →</Link>
      <a :href="zaloUrl" class="flex min-h-11 items-center justify-center text-sm font-semibold text-lime">Hỏi shop qua Zalo</a>
    </StickyBar>

    <SiteFooter />
  </AppShell>
</template>
