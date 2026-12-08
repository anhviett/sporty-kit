<script setup>
import { Link, usePage } from '@inertiajs/vue3'
import { onBeforeUnmount, onMounted, ref } from 'vue'
import { Hash, ImagePlus, Type } from 'lucide-vue-next'
import AppShell from '@/components/AppShell.vue'
import JerseyEditor from '@/components/design/JerseyEditor.vue'
import PageHeader from '@/components/PageHeader.vue'
import SiteHeader from '@/components/site/SiteHeader.vue'
import StickyBar from '@/components/StickyBar.vue'
import Button from '@/components/ui/Button.vue'
import { swatch } from '@/lib/colors'
import { downloadFile } from '@/lib/utils'
import { home } from '@/routes'
import { index as templatesIndex } from '@/routes/templates'

// Tự thiết kế áo (DesignController@show): khách tải ảnh áo lên (hoặc dùng áo trơn theo màu),
// thêm chữ, số, logo rồi kéo / xoay / phóng; xong tải ảnh về và gửi shop qua Zalo. Chưa lưu gì lên server.
defineProps({
  // Nhóm màu từ App\Enums\ColorGroup cho áo trơn: value là tên màu CSS.
  colorGroups: { type: Array, default: () => [{ value: 'green', label: 'Xanh lá' }] },
})

const zaloUrl = usePage().props.zaloUrl

const MAX_IMAGE_MB = 10
const ACCEPTED_IMAGES = 'image/png,image/jpeg,image/webp,image/svg+xml'
const TOOL_CLASS = 'press flex min-h-11 items-center justify-center gap-2 border border-rim text-sm font-semibold text-white hover:border-lime hover:text-lime'

const editor = ref(null)
const jersey = ref(null) // ảnh áo khách tải lên
const color = ref('green') // màu áo trơn khi chưa có ảnh
const items = ref([])
const selected = ref(null)
const error = ref('')
const isExporting = ref(false)

/** Lấy file ảnh từ ô chọn file, báo lỗi nếu không phải ảnh hoặc quá nặng. */
const pickImage = (event) => {
  const file = event.target.files?.[0] ?? null
  event.target.value = '' // chọn lại đúng file đó vẫn nhận
  if (!file) return null
  if (!file.type.startsWith('image/')) {
    error.value = 'Chọn file ảnh (png, jpg, webp, svg).'
    return null
  }
  if (file.size > MAX_IMAGE_MB * 1024 * 1024) {
    error.value = `Ảnh tối đa ${MAX_IMAGE_MB}MB.`
    return null
  }
  error.value = ''
  return file
}

const pickJersey = (event) => {
  const file = pickImage(event)
  if (file) jersey.value = file
}

const pickLogo = (event) => {
  const file = pickImage(event)
  if (file) editor.value?.addImage(file)
}

// Thêm xong thì ô gõ mở ngay trên áo để sửa chữ mẫu.
const addName = () => editor.value?.addText('TÊN ĐỘI')
const addNumber = () => editor.value?.addText('10', { y: 150, fontSize: 120 })

// Khung áo vừa bề ngang màn hình, tối đa 460px.
const frame = ref(null)
const editorSize = ref(320)
const fitEditor = () => {
  if (frame.value) editorSize.value = Math.min(460, Math.floor(frame.value.clientWidth))
}
onMounted(() => {
  fitEditor()
  window.addEventListener('resize', fitEditor)
})
onBeforeUnmount(() => window.removeEventListener('resize', fitEditor))

/** Tải ảnh áo đã chỉnh về máy để gửi shop. */
const downloadPreview = async () => {
  isExporting.value = true
  try {
    const file = await editor.value?.exportImage('mau-ao-tu-thiet-ke.png')
    if (file) downloadFile(file)
  } finally {
    isExporting.value = false
  }
}
</script>

<template>
  <AppShell>
    <SiteHeader />
    <PageHeader bare title="Tự thiết kế áo" :back-href="home.url()" />

    <div class="mx-auto flex w-full max-w-5xl flex-1 flex-col gap-6 p-5 md:flex-row md:gap-10 md:px-8 md:pt-6">
      <!-- Áo -->
      <div ref="frame" class="stagger flex w-full flex-col items-center gap-2 md:w-1/2">
        <JerseyEditor ref="editor" v-model:items="items" v-model:selected="selected" :background="jersey" :color="color" :size="editorSize" />
      </div>

      <!-- Công cụ -->
      <div class="flex w-full flex-col gap-5 md:w-1/2">
        <p class="stagger text-sm leading-relaxed text-[#d4d4d4]">
          Chưa ưng mẫu nào? Tải ảnh áo bạn thích lên, thêm tên đội, số áo, logo rồi chỉnh tới khi vừa ý. Xong thì tải ảnh về và gửi shop qua Zalo.
        </p>

        <!-- 1. Ảnh áo -->
        <div class="stagger" style="--i: 1">
          <h2 class="mb-2 text-xs font-bold tracking-wider text-white uppercase">1. Ảnh áo</h2>
          <label class="flex cursor-pointer items-center gap-3 border-2 border-dashed border-ink bg-white p-3.5 hover:border-solid hover:bg-lime/20 md:p-5">
            <svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="#121212" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M12 16V4M7 9l5-5 5 5M4 20h16" />
            </svg>
            <span class="text-sm leading-snug">
              <span class="font-bold">{{ jersey ? jersey.name : 'Tải ảnh áo lên' }}</span><br />
              <span class="text-muted">Ảnh mặt trước hoặc mặt sau áo, png, jpg, webp, tối đa {{ MAX_IMAGE_MB }}MB.</span>
            </span>
            <input type="file" :accept="ACCEPTED_IMAGES" class="sr-only" @change="pickJersey" />
          </label>
          <div v-if="!jersey" class="mt-3">
            <p class="mb-2 text-[13px] text-ash">Chưa có ảnh? Dùng áo trơn theo màu:</p>
            <div class="flex flex-wrap gap-2">
              <button
                v-for="group in colorGroups"
                :key="group.value"
                type="button"
                class="press flex min-h-9 items-center gap-2 border px-2.5 text-[13px] font-semibold"
                :class="color === group.value ? 'border-lime bg-lime/10 text-lime' : 'border-rim text-white/80 hover:border-white/40'"
                :aria-pressed="color === group.value"
                @click="color = group.value"
              >
                <span class="size-3.5 rounded-full ring-1 ring-white/30" :style="{ backgroundColor: swatch(group.value) }" />
                {{ group.label }}
              </button>
            </div>
          </div>
          <button v-else type="button" class="mt-2 text-[13px] font-bold text-white underline" @click="jersey = null">Bỏ ảnh, dùng áo trơn</button>
        </div>

        <!-- 2. Thêm chữ, logo -->
        <div class="stagger" style="--i: 2">
          <h2 class="mb-2 text-xs font-bold tracking-wider text-white uppercase">2. Thêm lên áo</h2>
          <div class="grid grid-cols-3 gap-2">
            <button type="button" :class="TOOL_CLASS" @click="addName">
              <Type class="size-4" aria-hidden="true" /> Chữ
            </button>
            <button type="button" :class="TOOL_CLASS" @click="addNumber">
              <Hash class="size-4" aria-hidden="true" /> Số
            </button>
            <label class="cursor-pointer" :class="TOOL_CLASS">
              <ImagePlus class="size-4" aria-hidden="true" /> Logo
              <input type="file" :accept="ACCEPTED_IMAGES" class="sr-only" @change="pickLogo" />
            </label>
          </div>
          <p v-if="error" class="mt-2 text-sm font-semibold text-red-400">{{ error }}</p>
          <p class="mt-2 text-[13px] leading-relaxed text-ash">
            Bấm vào chữ / logo trên áo để chọn, kéo, xoay, đổi màu hoặc xoá. Bấm đúp vào chữ để gõ lại.
          </p>
        </div>

        <p class="stagger text-[13px] text-ash" style="--i: 3">
          Muốn xem mẫu có sẵn trước?
          <Link :href="templatesIndex.url()" class="font-bold text-lime underline">Xem tất cả mẫu</Link>
        </p>
      </div>
    </div>

    <StickyBar>
      <Button size="lg" :loading="isExporting" class="text-[22px]" @click="downloadPreview">Tải ảnh áo về máy</Button>
      <p class="text-center text-[13px] text-ash">
        Gửi ảnh vừa tải cho shop qua <a :href="zaloUrl" target="_blank" rel="noopener" class="font-bold text-lime underline">Zalo</a> để được lên mẫu và báo giá.
      </p>
    </StickyBar>
  </AppShell>
</template>
