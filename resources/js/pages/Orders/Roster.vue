<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue'
import { useForm } from '@inertiajs/vue3'
import AppShell from '@/components/AppShell.vue'
import PageHeader from '@/components/PageHeader.vue'
import SiteHeader from '@/components/site/SiteHeader.vue'
import StickyBar from '@/components/StickyBar.vue'
import Button from '@/components/ui/Button.vue'
import FormField from '@/components/ui/FormField.vue'
import TextArea from '@/components/ui/TextArea.vue'
import Lightbox from '@/components/ui/Lightbox.vue'
import { Link } from '@inertiajs/vue3'
import { Plus, X } from 'lucide-vue-next'
import { create as orderCreate, parseRoster, review } from '@/routes/orders'
import { show as fillShow } from '@/routes/fill'

const props = defineProps({
  token: { type: String, default: 'demo' },
  fillToken: { type: String, default: '' },
  raw: { type: String, default: null },
  selfFilled: { type: Number, default: 0 }, // số người đã tự điền qua link chung
  design: { type: String, default: null }, // ảnh mẫu shop đã chốt với khách ngoài web
  canGoBack: { type: Boolean, default: true }, // false với đơn nhân viên tạo hộ: không có bước đặt hàng để quay lại
  printMode: { type: String, default: 'name_number' }, // App\Enums\PrintMode
  printColor: { type: String, default: 'white' }, // App\Enums\PrintColor
})

// Kiểu in: size luôn cần để may; tên chỉ bắt buộc khi in tên.
const printModes = [
  { value: 'name_number', label: 'In tên + số', hint: 'Cần tên, số áo, size' },
  { value: 'number_only', label: 'Chỉ in số', hint: 'Cần số áo, size' },
]

// Màu chữ in tên, số cho cả đội.
const printColors = [
  { value: 'white', label: 'Chữ trắng', ink: '#ffffff' },
  { value: 'black', label: 'Chữ đen', ink: '#121212' },
]

const viewingDesign = ref(false)

// Link chung gửi vào nhóm để từng người tự điền tên, số, số đo (RosterFillController).
const fillUrl = computed(() => (props.fillToken && typeof window !== 'undefined' ? window.location.origin + fillShow.url(props.fillToken) : ''))
const fillCopied = ref(false)
const copyFillLink = async () => {
  await navigator.clipboard?.writeText(`Cả đội điền tên, số áo và size ở link này nhé: ${fillUrl.value}`)
  fillCopied.value = true
  setTimeout(() => (fillCopied.value = false), 2000)
}

// Ví dụ hiện dưới dạng placeholder để đội trưởng biết cách dán.
const sample = ['Minh - 10 - L', 'Hùng béo 7 XL', 'Tuấn 9 M', 'Nam 11', 'Long 3 xl', 'Phúc 10 L', 'Đạt gk 1 M', 'Kiên - 14 - S'].join('\n')

const tab = ref('text') // 'text' | 'image' | 'sheet'
const tabs = [
  { key: 'text', label: 'Dán chữ' },
  { key: 'image', label: 'Ảnh / video' },
  { key: 'sheet', label: 'File Excel' },
]
// raw: bản đã dán lần trước (khi quay lại từ bước soát lại).
const form = useForm({ raw: props.raw ?? '', sheet: null, media: [], print_mode: props.printMode, print_color: props.printColor })

// Ảnh chụp màn hình hoặc 1 video quay màn hình: gửi lên server, Gemini đọc (GeminiRosterReader).
// Giới hạn khớp với ParseRosterRequest; kiểm tra trước ở đây để khỏi tải lên rồi mới báo lỗi.
const MAX_VIDEO_SECONDS = 60
const MAX_IMAGES = 10
const MAX_FILE_MB = 50
const mediaError = ref('')
const isVideo = (file) => file.type.startsWith('video/')
const videoDuration = (file) =>
  new Promise((resolve) => {
    const video = document.createElement('video')
    video.preload = 'metadata'
    video.onloadedmetadata = () => {
      URL.revokeObjectURL(video.src)
      resolve(video.duration)
    }
    video.onerror = () => resolve(0) // không đọc được thời lượng thì để server kiểm tra
    video.src = URL.createObjectURL(file)
  })
const mediaProblem = async (files) => {
  const videos = files.filter(isVideo)
  if (videos.length > 1) return 'Mỗi lần chỉ chọn 1 video.'
  if (files.length > MAX_IMAGES) return `Chọn tối đa ${MAX_IMAGES} ảnh.`
  if (files.some((f) => f.size > MAX_FILE_MB * 1024 * 1024)) return `Mỗi file tối đa ${MAX_FILE_MB}MB. Quay ngắn lại rồi thử lại.`
  if (videos.length && (await videoDuration(videos[0])) > MAX_VIDEO_SECONDS + 1) return `Video dài quá ${MAX_VIDEO_SECONDS} giây. Cuộn nhanh hơn một chút rồi quay lại.`
  return ''
}
// Đã có ảnh mà chọn thêm ảnh thì cộng dồn (chụp nhiều lần vẫn gom được); có video thì thay hẳn.
// File mới bị lỗi thì giữ nguyên các file đã chọn trước đó.
const pickMedia = async (event) => {
  const picked = [...(event.target.files ?? [])]
  event.target.value = '' // chọn lại đúng file đó vẫn nhận
  if (!picked.length) return
  const append = form.media.length && !form.media.some(isVideo) && !picked.some(isVideo)
  const files = append ? [...form.media, ...picked] : picked
  mediaError.value = await mediaProblem(files)
  if (!mediaError.value) form.media = files
}
const removeMedia = (index) => {
  form.media = form.media.filter((_, i) => i !== index)
  mediaError.value = ''
}

// Xem trước file đã chọn: tạo link tạm (object URL) cho mỗi file, thu hồi khi đổi file hoặc rời trang.
const previews = ref([])
const revokePreviews = () => previews.value.forEach((p) => URL.revokeObjectURL(p.url))
watch(
  () => form.media,
  (files) => {
    revokePreviews()
    previews.value = files.map((file) => ({ url: URL.createObjectURL(file), video: isVideo(file), name: file.name }))
  },
)
onBeforeUnmount(revokePreviews)
const imagePreviews = computed(() => previews.value.filter((p) => !p.video).map((p) => ({ src: p.url, alt: p.name, caption: p.name })))
const viewingMedia = ref(false)
const viewingIndex = ref(0)
const openPreview = (preview) => {
  viewingIndex.value = imagePreviews.value.findIndex((image) => image.src === preview.url)
  viewingMedia.value = true
}
const canAddMore = computed(() => form.media.length > 0 && form.media.length < MAX_IMAGES && !form.media.some(isVideo))
const mediaLabel = computed(() => {
  if (!form.media.length) return 'Chọn ảnh chụp hoặc video quay màn hình'
  if (form.media.length === 1) return form.media[0].name
  return `Đã chọn ${form.media.length} ảnh`
})
// Lỗi server có thể nằm ở media hoặc media.0, media.1…
const mediaServerError = computed(() => Object.entries(form.errors).find(([key]) => key.startsWith('media'))?.[1] ?? '')
const busy = computed(() => form.processing)
const busyLabel = computed(() => {
  if (tab.value !== 'image') return 'Đang tách danh sách…'
  const percent = form.progress?.percentage
  return percent != null && percent < 100 ? `Đang tải lên… ${percent}%` : 'AI đang đọc danh sách…'
})

const lineCount = computed(() => form.raw.split('\n').filter((l) => l.trim()).length)

const template = 'TÊN IN - SỐ ÁO - SIZE'
const copied = ref(false)
const copyTemplate = async () => {
  await navigator.clipboard?.writeText(`Cả đội đổi biệt danh trong nhóm theo mẫu: ${template}`)
  copied.value = true
  setTimeout(() => (copied.value = false), 2000)
}

// Các cột server nhận được trong file Excel/CSV (xem RosterParser::SPREADSHEET_HEADERS).
const sheetColumns = ['Tên in', 'Số áo', 'Size', 'Chiều cao', 'Cân nặng']

// Chỉ gửi dữ liệu của tab đang mở, để bản dán cũ không lấn file vừa chọn.
// Gửi tới OrderController@parseRoster, server chuyển hướng sang orders.review.
const send = (data) => form.transform(() => ({ print_mode: form.print_mode, print_color: form.print_color, ...data })).submit(parseRoster(props.token), { forceFormData: true })

const submit = () => {
  if (tab.value === 'sheet') return send({ sheet: form.sheet })
  if (tab.value === 'text') return send({ raw: form.raw, source: 'paste' })

  if (!form.media.length) {
    mediaError.value = 'Chọn ảnh chụp hoặc video quay màn hình.'
    return
  }

  mediaError.value = ''
  send({ media: form.media })
}
</script>

<template>
  <AppShell>
    <SiteHeader />
    <PageHeader bare title="Danh sách đội" :back-href="canGoBack ? orderCreate.url() : ''" step="Bước 2/3" :progress="2" />

    <form class="flex flex-1 flex-col" @submit.prevent="submit">
      <div class="mx-auto w-full max-w-5xl md:px-8 md:pt-6 lg:grid lg:grid-cols-[1fr_360px] lg:items-start lg:gap-8">
        <!-- Nhập danh sách -->
        <div>
          <div v-if="design" class="px-5 pt-[18px] md:px-0 md:pt-0">
          <button v-if="design" type="button" class="group flex w-full cursor-zoom-in items-center gap-3 border-2 border-ink bg-white p-2.5 text-left" @click="viewingDesign = true">
            <img :src="design" alt="Mẫu áo shop đã chốt" loading="lazy" class="size-16 flex-none object-cover transition-transform duration-300 group-hover:scale-105" />
            <span class="flex-1">
              <span class="block text-[15px] font-bold">Mẫu áo đã chốt với shop</span>
              <span class="block text-[13px] text-muted">Bấm để xem ảnh lớn</span>
            </span>
          </button>
          </div>

          <div class="flex flex-col gap-2 px-5 pt-[18px] md:px-0" :class="design ? '' : 'md:pt-0'">
            <h2 class="sport-title text-2xl text-white">Áo in gì?</h2>
            <div class="flex gap-2" role="radiogroup" aria-label="Kiểu in">
              <Button
                v-for="m in printModes"
                :key="m.value"
                variant="choice"
                plain
                role="radio"
                :aria-checked="form.print_mode === m.value"
                :active="form.print_mode === m.value"
                class="min-h-14 flex-1 flex-col gap-0 px-2 text-sm"
                @click="form.print_mode = m.value"
              >
                <span class="font-bold">{{ m.label }}</span>
                <span class="text-xs font-normal" :class="form.print_mode === m.value ? '' : 'text-muted'">{{ m.hint }}</span>
              </Button>
            </div>
            <div class="flex gap-2" role="radiogroup" aria-label="Màu chữ in">
              <Button
                v-for="c in printColors"
                :key="c.value"
                variant="choice"
                plain
                role="radio"
                :aria-checked="form.print_color === c.value"
                :active="form.print_color === c.value"
                class="min-h-11 flex-1 gap-2 px-2 text-sm font-bold"
                @click="form.print_color = c.value"
              >
                <span class="size-4 rounded-full border border-ink/30" :style="{ background: c.ink }" />
                {{ c.label }}
              </Button>
            </div>
          </div>

          <div class="flex gap-2 px-5 pt-[18px] md:px-0">
            <Button
              v-for="t in tabs"
              :key="t.key"
              variant="tab"
              size="tab"
              :active="tab === t.key"
              class="flex-1 md:flex-none md:px-8"
              @click="tab = t.key"
            >{{ t.label }}</Button>
          </div>

          <!-- Dán chữ -->
          <div v-if="tab === 'text'" key="text" class="stagger flex flex-col gap-2 px-5 pt-4 md:px-0">
            <h2 class="sport-title text-2xl text-white">Dán biệt danh từ nhóm chat</h2>
            <FormField dark :error="form.errors.raw" hint="Viết kiểu nào cũng được, hệ thống tự đoán, bạn soát lại ở bước sau.">
              <TextArea v-model="form.raw" :placeholder="sample" :min-rows="8" :max-rows="16" :footer="`Đã nhận ${lineCount} dòng`" />
            </FormField>
          </div>

          <!-- Tải ảnh -->
          <div v-else-if="tab === 'image'" key="image" class="stagger flex flex-col gap-2 px-5 pt-4 md:px-0">
            <label class="flex cursor-pointer items-center gap-3 border-2 border-dashed border-ink bg-white p-4 hover:border-solid hover:bg-lime/20 md:min-h-60 md:flex-col md:justify-center md:text-center" :class="{ 'pointer-events-none opacity-60': busy }">
              <svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="#121212" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <rect x="3" y="4" width="18" height="16" rx="2" /><circle cx="9" cy="10" r="2" /><path d="M21 16l-5-5-8 9" />
              </svg>
              <span class="text-sm leading-snug">
                <span class="font-bold">{{ mediaLabel }}</span><br />
                <span class="text-muted">Danh sách biệt danh Messenger, tin nhắn Zalo… Tối đa {{ MAX_IMAGES }} ảnh, hoặc 1 video dưới {{ MAX_VIDEO_SECONDS }} giây.</span>
              </span>
              <input type="file" accept="image/*,video/*" multiple class="sr-only" :disabled="busy" @change="pickMedia" />
            </label>

            <!-- Xem trước file đã chọn -->
            <div v-if="previews.length" class="flex flex-col gap-2 border-2 border-ink bg-white p-2.5">
              <div class="flex items-center justify-between gap-2 text-[13px]">
                <span class="font-bold">Xem lại trước khi gửi</span>
                <span class="text-muted">{{ previews[0].video ? 'Video' : `${previews.length}/${MAX_IMAGES} ảnh` }}</span>
              </div>

              <div v-if="previews[0].video" class="relative">
                <video :src="previews[0].url" controls playsinline preload="metadata" class="max-h-[420px] w-full bg-ink" />
                <button type="button" class="press absolute top-1.5 right-1.5 flex size-9 items-center justify-center bg-ink/80 text-white hover:bg-red-600" :disabled="busy" aria-label="Bỏ video này" @click="removeMedia(0)">
                  <X class="size-5" />
                </button>
              </div>

              <div v-else class="grid grid-cols-3 gap-2 sm:grid-cols-4 md:grid-cols-5">
                <div v-for="(p, i) in previews" :key="p.url" class="group relative aspect-[3/4] overflow-hidden border border-ink/20 bg-ink/5">
                  <button type="button" class="size-full cursor-zoom-in" :aria-label="`Xem lớn ảnh ${i + 1}`" @click="openPreview(p)">
                    <img :src="p.url" :alt="p.name" class="size-full object-cover object-top transition-transform duration-300 group-hover:scale-105" />
                  </button>
                  <span class="pointer-events-none absolute bottom-1 left-1 bg-ink/80 px-1.5 text-[11px] font-bold text-white">{{ i + 1 }}</span>
                  <button type="button" class="press absolute top-1 right-1 flex size-8 items-center justify-center bg-ink/80 text-white hover:bg-red-600" :disabled="busy" :aria-label="`Bỏ ảnh ${i + 1}`" @click="removeMedia(i)">
                    <X class="size-4" />
                  </button>
                </div>
                <label v-if="canAddMore" class="flex aspect-[3/4] cursor-pointer flex-col items-center justify-center gap-1 border-2 border-dashed border-ink/40 text-[12px] font-bold text-muted hover:border-ink hover:text-ink" :class="{ 'pointer-events-none opacity-60': busy }">
                  <Plus class="size-5" />
                  Thêm ảnh
                  <input type="file" accept="image/*" multiple class="sr-only" :disabled="busy" @change="pickMedia" />
                </label>
              </div>

              <p class="text-[12px] leading-snug text-muted">Kiểm tra ảnh rõ chữ, đủ hết danh sách. Bấm ảnh để xem lớn, bấm ✕ để bỏ.</p>
            </div>

            <div v-if="busy" class="flex flex-col gap-1.5" role="status" aria-live="polite">
              <div class="text-sm font-semibold text-white">{{ busyLabel }}</div>
              <div class="h-1.5 bg-white/15">
                <div
                  class="h-full bg-lime transition-[width] duration-300"
                  :class="{ 'animate-pulse': !(form.progress?.percentage < 100) }"
                  :style="{ width: `${form.progress?.percentage ?? 100}%` }"
                />
              </div>
            </div>
            <p v-if="mediaError || mediaServerError || form.errors.raw" class="text-sm font-semibold text-red-400">{{ mediaError || mediaServerError || form.errors.raw }}</p>

            <div class="flex flex-col gap-1 bg-ink/70 p-3 text-[13px] leading-normal text-[#d4d4d4]">
              <span class="font-bold text-lime">Danh sách dài? Quay màn hình thay vì chụp nhiều ảnh</span>
              <span>• Bật <b class="text-white">Quay màn hình</b> trong thanh điều khiển nhanh của điện thoại, mở danh sách biệt danh rồi <b class="text-white">cuộn chậm</b> từ đầu đến cuối.</span>
              <span>• Cuộn khoảng 1 màn hình mỗi 2–3 giây để không sót dòng. Đội 20–30 người quay khoảng 20–30 giây là đủ.</span>
              <span>• Ảnh/video được gửi tới AI (Google Gemini) để đọc, shop không lưu lại file. Bạn sẽ soát lại ở bước sau.</span>
            </div>
          </div>

          <!-- Tải file Excel/CSV -->
          <div v-else key="sheet" class="stagger flex flex-col gap-2 px-5 pt-4 md:px-0">
            <label class="flex cursor-pointer items-center gap-3 border-2 border-dashed border-ink bg-white p-4 hover:border-solid hover:bg-lime/20 md:min-h-60 md:flex-col md:justify-center md:text-center">
              <svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="#121212" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <rect x="3" y="3" width="18" height="18" rx="2" /><path d="M3 9h18M3 15h18M9 3v18" />
              </svg>
              <span class="text-sm leading-snug">
                <span class="font-bold">{{ form.sheet ? form.sheet.name : 'Chọn file Excel (.xlsx) hoặc .csv' }}</span><br />
                <span class="text-muted">Dòng đầu là tiêu đề cột: {{ sheetColumns.join(', ') }}</span>
              </span>
              <input type="file" accept=".xlsx,.csv" class="sr-only" @change="form.sheet = $event.target.files[0] ?? null" />
            </label>
            <p class="text-[13px] text-ash">Chỉ đọc sheet đầu tiên. Không có dòng tiêu đề thì cột được hiểu theo thứ tự trên.</p>
            <p v-if="form.errors.sheet || form.errors.raw" class="text-sm font-semibold text-red-400">{{ form.errors.sheet ?? form.errors.raw }}</p>
          </div>
        </div>

        <!-- Mẹo: trên PC nằm cột phải -->
        <aside class="stagger lg:sticky lg:top-6" style="--i: 2">
          <div class="mx-5 mt-4 flex flex-col gap-2.5 bg-ink p-4 md:mx-0 md:mt-6 md:p-5 lg:mt-0">
            <div class="text-sm leading-normal text-white">
              <span class="sport-title text-lg text-lime">Mẹo cho đội trưởng</span><br />
              Nhắn vào nhóm để mọi người đổi biệt danh theo mẫu này, hệ thống tách chính xác hơn.
            </div>
            <div class="sport-title bg-lime px-3 py-2.5 text-2xl text-ink">{{ template }}</div>
            <Button :variant="copied ? 'lime' : 'outline-lime'" @click="copyTemplate">
              <Transition name="swap" mode="out-in">
                <span :key="copied ? 'done' : 'idle'" class="inline-block">{{ copied ? '✓ Đã sao chép' : 'Sao chép tin nhắn mẫu' }}</span>
              </Transition>
            </Button>
          </div>

          <div v-if="fillToken" class="mx-5 mt-4 flex flex-col gap-2.5 border-2 border-ink bg-white p-4 md:mx-0 md:p-5">
            <div class="text-sm leading-normal">
              <span class="sport-title text-lg">Hoặc để cả đội tự điền</span><br />
              Gửi link này vào nhóm. Mỗi người tự điền tên, số, chiều cao, cân nặng, được gợi ý size và không lấy trùng số.
            </div>
            <div class="truncate text-[13px] text-muted">{{ fillUrl }}</div>
            <Button :variant="fillCopied ? 'lime' : 'ink'" @click="copyFillLink">
              <Transition name="swap" mode="out-in">
                <span :key="fillCopied ? 'done' : 'idle'" class="inline-block">{{ fillCopied ? '✓ Đã sao chép' : 'Sao chép link tự điền' }}</span>
              </Transition>
            </Button>
            <Link v-if="selfFilled" :href="review.url(token)" class="text-center text-[13px] font-bold underline">
              {{ selfFilled }} người đã tự điền. Xem danh sách →
            </Link>
          </div>

          <p class="mx-5 mt-4 text-[13px] leading-normal text-ash md:mx-0">Người đã tự điền qua link được giữ lại khi bạn dán danh sách. Bản gốc bạn dán vào được lưu lại cạnh danh sách đã tách để đối chiếu khi cần.</p>
        </aside>
      </div>

      <div class="h-5 md:h-10" />

      <StickyBar>
        <Button type="submit" size="lg" :loading="busy">
          {{ busy ? busyLabel : tab === 'image' ? 'Đọc ảnh/video và tách danh sách →' : 'Tách danh sách →' }}
        </Button>
      </StickyBar>
    </form>
    <Lightbox v-if="imagePreviews.length" v-model:open="viewingMedia" v-model:index="viewingIndex" :images="imagePreviews" />
    <Lightbox v-if="design" v-model:open="viewingDesign" :images="[{ src: design, alt: 'Mẫu áo đã chốt với shop', caption: 'Mẫu áo đã chốt với shop' }]" />
  </AppShell>
</template>
