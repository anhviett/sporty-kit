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
import { swatch } from '@/lib/colors'
import { home } from '@/routes'
import { show as templateShow } from '@/routes/templates'

// Dữ liệu thật: truyền từ TemplateController@index. Giá trị mặc định chỉ để xem giao diện.
const props = defineProps({
  templates: {
    type: Array,
    default: () => [
      { id: 1, name: 'Mẫu 01 · Sọc dọc', color: 'green', image: null, colorGroups: ['green', 'white'], sport: 'football', price: null },
      { id: 2, name: 'Mẫu 02 · Trơn viền', color: 'blue', image: null, colorGroups: ['blue'], sport: 'football', price: null },
    ],
  },
  sports: {
    type: Array,
    default: () => [
      { code: 'football', name: 'Bóng đá' },
      { code: 'badminton', name: 'Cầu lông' },
      { code: 'basketball', name: 'Bóng rổ' },
    ],
  },
  // Nhóm màu từ App\Enums\ColorGroup: value là tên màu CSS, dùng thẳng để tô chấm màu.
  colorGroups: {
    type: Array,
    default: () => [
      { value: 'red', label: 'Đỏ' },
      { value: 'yellow', label: 'Vàng' },
      { value: 'blue', label: 'Xanh dương' },
    ],
  },
  initialSport: { type: String, default: 'football' },
  zaloUrl: { type: String, default: '#' },
})

// Lọc theo môn và nhóm màu ngay trên trình duyệt (?mon=... chọn sẵn môn). Một mẫu thuộc được nhiều nhóm màu.
const colors = computed(() => [{ value: null, label: 'Tất cả' }, ...props.colorGroups])
const sport = ref(props.initialSport)
const color = ref(null)
const shown = computed(() =>
  props.templates.filter((t) => t.sport === sport.value && (color.value === null || (t.colorGroups ?? []).includes(color.value))),
)

const price = (v) => (v == null ? '[giá]' : new Intl.NumberFormat('vi-VN').format(v) + 'đ')
</script>

<template>
  <AppShell>
    <SiteHeader />
    <PageHeader bare title="Mẫu áo" :back-href="home.url()" />

    <!-- Bộ lọc -->
    <div class="bg-transparent">
      <div class="mx-auto flex w-full max-w-6xl flex-col gap-3 px-5 pt-1 pb-[18px] md:px-8 md:pb-6 lg:flex-row lg:items-center lg:justify-between lg:gap-6">
        <div class="flex gap-2 md:w-[480px]">
          <Button v-for="s in sports" :key="s.code" variant="tab" size="tab" dark :active="sport === s.code" class="flex-1" @click="sport = s.code">{{ s.name }}</Button>
        </div>
        <div class="flex items-center gap-2 overflow-x-auto pb-1">
          <span class="shrink-0 text-[13px] text-ash">Màu:</span>
          <Button v-for="c in colors" :key="c.label" variant="chip" size="sm" :active="color === c.value" class="shrink-0 gap-1.5" @click="color = c.value">
            <span v-if="c.value" class="size-2.5 rounded-full border border-white/30" :style="{ background: swatch(c.value) }" aria-hidden="true" />
            {{ c.label }}
          </Button>
        </div>
      </div>
    </div>

    <div class="mx-auto w-full max-w-6xl md:px-8">
      <!-- Lưới mẫu -->
      <TransitionGroup name="grid" tag="div" class="relative grid grid-cols-2 gap-3 px-5 pt-5 pb-6 md:grid-cols-3 md:gap-5 md:px-0 md:pt-8 lg:grid-cols-4">
        <div
          v-for="(t, i) in shown"
          :key="t.id"
          class="group stagger lift flex flex-col border-2 border-ink bg-white"
          :style="{ '--i': i }"
        >
          <div class="flex h-[140px] items-center justify-center overflow-hidden bg-ink md:h-[190px]">
            <img v-if="t.image" :src="t.image" :alt="t.name" loading="lazy" class="size-full object-cover transition-transform duration-500 group-hover:scale-105" />
            <JerseyIcon v-else :size="104" :color="t.color" class="transition-transform duration-500 ease-out group-hover:scale-110 group-hover:-rotate-3" />
          </div>
          <div class="flex flex-1 flex-col gap-1.5 px-2.5 pt-2.5 pb-3 md:px-3.5 md:pb-3.5">
            <div class="sport-title text-xl md:text-2xl">{{ t.name }}</div>
            <div class="text-[13px] text-muted">Từ {{ price(t.price) }}/bộ</div>
            <Link
              :href="templateShow.url(t.id)"
              prefetch
              class="sport-title press mt-auto flex min-h-11 items-center justify-center bg-ink text-lg text-lime group-hover:bg-lime group-hover:text-ink"
            >Đặt mẫu này →</Link>
          </div>
        </div>
      </TransitionGroup>

      <p v-if="!shown.length" class="stagger px-5 pb-6 text-sm text-ash md:px-0">Chưa có mẫu phù hợp. Thử chọn màu khác hoặc nhắn shop qua Zalo.</p>

      <div class="mx-5 mb-6 flex flex-col gap-1.5 bg-lime p-[18px] md:mx-0 md:mb-10 md:flex-row md:items-center md:justify-between md:gap-6 md:p-6">
        <div class="sport-title text-[26px] md:text-[32px]">Chưa thấy mẫu ưng?</div>
        <div class="text-sm leading-normal md:max-w-md md:text-right">Gửi logo và màu của đội qua Zalo, shop dựng mẫu riêng cho đội.</div>
      </div>
    </div>

    <StickyBar>
      <a :href="zaloUrl" class="sport-title cut-r press flex min-h-[50px] items-center justify-center bg-lime text-[22px] text-ink">Chat Zalo với shop</a>
    </StickyBar>

    <SiteFooter />
  </AppShell>
</template>
