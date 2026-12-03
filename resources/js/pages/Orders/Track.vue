<script setup>
import { computed, ref } from 'vue'
import AppShell from '@/components/AppShell.vue'
import PageHeader from '@/components/PageHeader.vue'
import StickyBar from '@/components/StickyBar.vue'
import TextInput from '@/components/ui/TextInput.vue'
import Lightbox from '@/components/ui/Lightbox.vue'
import { Search } from 'lucide-vue-next'
import { home } from '@/routes'

// state: 'done' | 'now' | 'next'
const props = defineProps({
  team: { type: String, default: 'FC [tên đội]' },
  status: { type: String, default: 'Xưởng đang in áo' },
  cancelled: { type: Boolean, default: false },
  eta: { type: String, default: '[ngày dự kiến]' },
  // Ảnh tiến độ mới nhất: { url, note, at } hoặc null khi xưởng chưa gửi ảnh.
  photo: { type: Object, default: null },
  steps: {
    type: Array,
    default: () => [
      { title: 'Đã nhận đơn và cọc', state: 'done' },
      { title: 'Duyệt mẫu và danh sách', state: 'done' },
      { title: 'Xưởng đang in và may', state: 'now' },
      { title: 'Kiểm hàng', state: 'next' },
      { title: 'Giao cho đội trưởng', state: 'next' },
    ],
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

const q = ref('')
const filtered = computed(() => {
  const s = q.value.trim().toLowerCase()
  return s ? props.members.filter((m) => m.name.toLowerCase().includes(s) || m.num === s) : props.members
})
const label = { done: 'Xong', now: 'Đang làm', next: 'Sắp tới' }

const viewing = ref(false)
const photoImages = computed(() => (props.photo ? [{ src: props.photo.url, alt: 'Ảnh tiến độ từ xưởng', caption: props.photo.note || 'Ảnh xưởng cập nhật lúc ' + props.photo.at }] : []))
</script>

<template>
  <AppShell>
    <PageHeader :title="team" :back-href="home.url()" />

    <div class="mx-auto w-full max-w-5xl md:grid md:grid-cols-2 md:items-start md:gap-6 md:px-8 md:pt-6 lg:gap-8">
      <!-- Cột trái: trạng thái + các bước + ảnh -->
      <div>
        <section v-if="cancelled" class="stagger mx-5 mt-4 flex flex-col gap-1 bg-red-600 p-4 text-white md:mx-0 md:mt-0 md:p-5">
          <div class="text-[13px] font-semibold">Trạng thái hiện tại</div>
          <div class="sport-title text-[34px] md:text-[40px]">{{ status }}</div>
          <div class="text-sm">Đơn này sẽ không được sản xuất. Hỏi đội trưởng hoặc nhắn shop nếu bạn nghĩ có nhầm lẫn.</div>
        </section>

        <section v-else class="stagger mx-5 mt-4 flex flex-col gap-1 bg-lime p-4 md:mx-0 md:mt-0 md:p-5">
          <div class="text-[13px] font-semibold">Trạng thái hiện tại</div>
          <div class="sport-title text-[34px] md:text-[40px]">{{ status }}</div>
          <div class="text-sm">Dự kiến giao: {{ eta }}</div>
        </section>

        <!-- Các bước -->
        <section v-if="!cancelled" class="flex flex-col gap-2.5 px-5 pt-5 md:px-0">
          <div v-for="(s, i) in steps" :key="i" class="stagger flex items-center gap-3" :style="{ '--i': i + 1 }">
            <div
              class="sport-title flex size-9 flex-none items-center justify-center rounded-full border-2 border-ink text-lg"
              :class="s.state === 'done' ? 'bg-ink text-lime' : s.state === 'now' ? 'animate-pulse-ring bg-lime' : 'bg-white'"
            >{{ s.state === 'done' ? '✓' : i + 1 }}</div>
            <div class="flex-1 text-[15px]" :class="s.state === 'next' ? 'text-ash' : 'font-bold text-white'">{{ s.title }}</div>
            <div class="text-xs font-semibold" :class="s.state === 'next' ? 'text-ash' : 'text-lime'">{{ label[s.state] }}</div>
          </div>
        </section>

        <!-- Ảnh -->
        <figure v-if="photo" class="mx-5 mt-5 border border-rim bg-ink/60 backdrop-blur-sm md:mx-0">
          <button type="button" class="group relative block w-full cursor-zoom-in overflow-hidden" aria-label="Xem ảnh tiến độ cỡ lớn" @click="viewing = true">
            <img :key="photo.url" :src="photo.url" alt="Ảnh tiến độ từ xưởng" loading="lazy" class="block max-h-80 w-full object-cover transition-transform duration-500 group-hover:scale-[1.03] md:max-h-96" />
          </button>
          <figcaption class="flex flex-col gap-0.5 p-3 text-[13px] text-ash">
            <span v-if="photo.note" class="text-sm text-white">{{ photo.note }}</span>
            <span>Ảnh xưởng cập nhật lúc {{ photo.at }}</span>
          </figcaption>
        </figure>
        <div v-else class="mx-5 mt-5 flex h-40 items-center justify-center border border-rim bg-ink/60 px-4 text-center text-[13px] text-ash backdrop-blur-sm md:mx-0 md:h-56">Xưởng sẽ gửi ảnh tiến độ ở đây khi bắt đầu làm áo.</div>
      </div>

      <!-- Cột phải: tra tên -->
      <section class="flex flex-col gap-2 px-5 pt-5 pb-5 md:px-0 md:pt-0">
        <h2 class="sport-title text-2xl text-white">Tìm tên của bạn</h2>
        <TextInput v-model="q" :icon="Search" type="search" placeholder="Gõ tên hoặc số áo" clearable aria-label="Tìm tên hoặc số áo" />
        <TransitionGroup name="grid" tag="div" class="relative flex flex-col gap-2">
          <div v-for="m in filtered" :key="m.num + m.name" class="flex w-full items-center gap-3 border-2 border-ink bg-white p-2.5">
          <div class="sport-title flex size-11 flex-none items-center justify-center bg-ink text-2xl text-lime">{{ m.num }}</div>
          <div class="flex-1 text-[15px] font-bold">{{ m.name }}</div>
          <div class="sport-title text-xl">{{ m.size }}</div>
          </div>
        </TransitionGroup>
        <p v-if="!filtered.length" class="text-sm text-ash">Không thấy tên này trong danh sách.</p>
      </section>
    </div>

    <Lightbox v-if="photo" v-model:open="viewing" :images="photoImages" />

    <div class="md:h-10" />

    <StickyBar>
      <a :href="zaloUrl" class="sport-title cut-r press flex min-h-[50px] items-center justify-center bg-lime text-xl text-ink">Báo sai thông tin qua Zalo</a>
    </StickyBar>
  </AppShell>
</template>
