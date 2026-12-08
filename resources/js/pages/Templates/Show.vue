<script setup>
import { computed, ref } from 'vue'
import { Link } from '@inertiajs/vue3'
import AppShell from '@/components/AppShell.vue'
import JerseyIcon from '@/components/JerseyIcon.vue'
import PageHeader from '@/components/PageHeader.vue'
import SiteFooter from '@/components/site/SiteFooter.vue'
import SiteHeader from '@/components/site/SiteHeader.vue'
import StickyBar from '@/components/StickyBar.vue'
import Button from '@/components/ui/Button.vue'
import { index as templatesIndex } from '@/routes/templates'
import { create as orderCreate } from '@/routes/orders'

// Dữ liệu thật: truyền từ TemplateController@show. price = null nghĩa là chưa có giá, hiện [giá].
const props = defineProps({
  // color: màu tô hình áo minh hoạ (tên màu CSS);
  // frontImage, backImage: URL ảnh hoặc null; gallery: mảng URL ảnh thực tế.
  template: {
    type: Object,
    default: () => ({ id: 1, name: 'Mẫu 01 · Sọc dọc', color: 'green', frontImage: null, backImage: null, gallery: [] }),
  },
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

// Ảnh xem trước: mặt trước, mặt sau (có in thử tên, số), rồi ảnh thực tế.
const slides = computed(() => [
  { kind: 'front', label: 'Mặt trước', src: props.template.frontImage },
  { kind: 'back', label: 'Mặt sau', src: props.template.backImage },
  ...(props.template.gallery ?? []).map((src) => ({ kind: 'photo', label: 'Ảnh thực tế', src })),
])
const slide = ref(0)
const current = computed(() => slides.value[slide.value])

// In thử tên, số: khách gõ là thấy ngay trên mặt sau.
const printName = ref('')
const printNumber = ref('')
const shownName = computed(() => printName.value.trim().toUpperCase() || '')
const shownNumber = computed(() => printNumber.value || '')
const onNumberInput = (e) => { printNumber.value = e.target.value.replace(/\D/g, '').slice(0, 2); e.target.value = printNumber.value }
const showBack = () => { slide.value = 1 }

// Màu chữ in thử: khách tự bấm xem chữ trắng hay đen rõ hơn (màu thật chọn ở bước nhập danh sách).
const printColors = [
  { value: 'white', label: 'Chữ trắng', ink: '#ffffff' },
  { value: 'black', label: 'Chữ đen', ink: '#121212' },
]
const printColor = ref('white')
const printInk = computed(() => printColors.find((c) => c.value === printColor.value).ink)
const pickPrintColor = (value) => { printColor.value = value; showBack() }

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
        <!-- Ảnh lớn -->
        <div class="relative flex h-[260px] items-center justify-center md:h-[360px]">
          <Transition name="fade" mode="out-in">
            <div :key="slide" class="flex h-full w-full items-center justify-center">
              <!-- Ảnh thực tế: phủ kín khung -->
              <img
                v-if="current.kind === 'photo'"
                :src="current.src"
                :alt="`${template.name} · ${current.label}`"
                class="h-full w-full cursor-pointer object-cover"
              />
              <!-- Mặt trước / mặt sau có ảnh thật: khung vuông để chữ in thử luôn đúng chỗ -->
              <div v-else-if="current.src" class="relative aspect-square h-full [container-type:inline-size]">
                <img :src="current.src" :alt="`${template.name} · ${current.label}`" class="h-full w-full object-contain" />
                <template v-if="current.kind === 'back'">
                  <span
                    class="sport-title absolute inset-x-0 top-[22%] truncate px-[30%] text-center leading-none"
                    :style="{ color: printInk, fontSize: '7cqw' }"
                  >{{ shownName }}</span>
                  <span
                    class="sport-title absolute inset-x-0 top-[36%] text-center italic leading-none"
                    :style="{ color: printInk, fontSize: '22cqw' }"
                  >{{ shownNumber }}</span>
                </template>
              </div>
              <!-- Chưa có ảnh: hình áo minh hoạ theo màu mẫu -->
              <template v-else>
                <JerseyIcon
                  :size="200"
                  :color="template.color" :ink="printInk"
                  :name="current.kind === 'back' ? shownName : ''"
                  :number="current.kind === 'back' ? shownNumber : ''"
                  class="md:hidden"
                />
                <JerseyIcon
                  :size="290"
                  :color="template.color" :ink="printInk"
                  :name="current.kind === 'back' ? shownName : ''"
                  :number="current.kind === 'back' ? shownNumber : ''"
                  class="hidden md:block"
                />
              </template>
            </div>
          </Transition>
          <span class="absolute bottom-1 left-0 bg-ink/80 px-2 py-0.5 text-xs text-ash">{{ current.label }}</span>
        </div>

        <!-- Ảnh nhỏ để chọn -->
        <div class="mt-3 flex gap-2 overflow-x-auto pb-1">
          <button
            v-for="(s, i) in slides"
            :key="i"
            type="button"
            :aria-label="s.label"
            :aria-pressed="slide === i"
            class="press flex size-14 shrink-0 items-center justify-center overflow-hidden border-2 bg-ink transition-colors"
            :class="slide === i ? 'border-lime' : 'border-white/15'"
            @click="slide = i"
          >
            <img v-if="s.src" :src="s.src" alt="" class="h-full w-full object-cover" />
            <JerseyIcon v-else :size="44" :color="template.color" :ink="printInk" :number="s.kind === 'back' ? '10' : ''" />
          </button>
        </div>

        <!-- In thử tên, số -->
        <div class="mt-4 flex flex-col gap-2">
          <span class="text-sm font-semibold text-white">In thử tên và số của bạn</span>
          <div class="flex gap-2">
            <input
              v-model="printName"
              type="text"
              maxlength="12"
              placeholder="Tên in áo"
              aria-label="Tên in áo"
              class="min-h-11 min-w-0 flex-1 border border-white/15 bg-ink px-3 text-sm uppercase text-white placeholder:normal-case placeholder:text-ash focus:border-lime focus:outline-none"
              @focus="showBack"
            />
            <input
              :value="printNumber"
              type="text"
              inputmode="numeric"
              maxlength="2"
              placeholder="Số"
              aria-label="Số áo"
              class="min-h-11 w-16 border border-white/15 bg-ink px-3 text-center text-sm text-white placeholder:text-ash focus:border-lime focus:outline-none"
              @input="onNumberInput"
              @focus="showBack"
            />
          </div>
          <div class="flex gap-2" role="radiogroup" aria-label="Màu chữ in thử">
            <Button
              v-for="c in printColors"
              :key="c.value"
              variant="chip"
              size="sm"
              role="radio"
              :aria-checked="printColor === c.value"
              :active="printColor === c.value"
              class="gap-1.5"
              @click="pickPrintColor(c.value)"
            >
              <span class="size-3 rounded-full border border-white/40" :style="{ background: c.ink }" />
              {{ c.label }}
            </Button>
          </div>
        </div>
        <p class="mt-3 text-center text-xs text-ash">Ảnh minh họa, màu in có thể lệch nhẹ so với màn hình.</p>
      </section>

      <!-- Tùy chọn -->
      <div class="mx-auto w-full max-w-2xl lg:max-w-none">
        <!-- Bộ đồ -->
        <section class="flex flex-col gap-2.5 px-5 pt-3 md:pt-6 lg:px-0 lg:pt-0">
          <h2 class="sport-title text-2xl text-white">Bộ đồ</h2>
          <div class="flex gap-2">
            <Button
              v-for="(b, i) in bundles"
              :key="b.value"
              variant="choice"
              plain
              :active="bundle === i"
              class="min-h-12 flex-1 px-0 text-sm"
              :class="bundle === i ? '' : 'font-semibold'"
              @click="bundle = i"
            >{{ b.label }}</Button>
          </div>
        </section>

        <!-- Vải -->
        <section class="flex flex-col gap-2.5 px-5 pt-5 lg:px-0">
          <h2 class="sport-title text-2xl text-white">Loại vải</h2>
          <Button
            v-for="(f, i) in fabrics"
            :key="f.name"
            variant="choice"
            plain
            :active="fabric === i"
            class="min-h-14 justify-between px-3.5 text-sm"
            @click="fabric = i"
          >
            <span :class="fabric === i ? '' : 'font-semibold'">{{ f.name }}</span>
            <span :class="fabric === i ? '' : 'text-muted'">{{ f.extra == null ? '+[giá]' : '+' + new Intl.NumberFormat('vi-VN').format(f.extra) + 'đ' }}</span>
          </Button>
        </section>

        <!-- Số lượng -->
        <section class="flex flex-col gap-2.5 px-5 pt-5 lg:px-0">
          <h2 class="sport-title text-2xl text-white">Số lượng bộ</h2>
          <div class="flex items-center gap-3">
            <Button variant="choice" size="icon" aria-label="Giảm" class="size-12 text-2xl font-bold disabled:opacity-40" :disabled="qty <= minQty" @click="dec">−</Button>
            <div class="sport-title relative h-[48px] w-[72px] overflow-hidden text-center text-[40px] leading-[48px] text-white">
              <Transition name="swap">
                <span :key="qty" class="absolute inset-0">{{ qty }}</span>
              </Transition>
            </div>
            <Button variant="choice" size="icon" active aria-label="Tăng" class="size-12 text-2xl" @click="inc">+</Button>
            <span class="text-[13px] text-ash">Tối thiểu {{ minQty }} bộ</span>
          </div>
        </section>

        <div class="md:grid md:grid-cols-2 md:gap-4 md:px-5 md:pt-5 lg:grid-cols-1 lg:px-0">
          <!-- Bảng giá -->
          <section class="mx-5 mt-5 border-2 border-ink bg-surface md:m-0">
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
