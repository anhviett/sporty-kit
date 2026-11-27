<script setup>
import { computed, ref } from 'vue'
import { useForm } from '@inertiajs/vue3'
import AppShell from '@/components/AppShell.vue'
import PageHeader from '@/components/PageHeader.vue'
import Spinner from '@/components/Spinner.vue'
import StickyBar from '@/components/StickyBar.vue'
import FormField from '@/components/ui/FormField.vue'
import TextArea from '@/components/ui/TextArea.vue'
import { Link } from '@inertiajs/vue3'
import { create as orderCreate, parseRoster, review } from '@/routes/orders'
import { show as fillShow } from '@/routes/fill'

const props = defineProps({
  token: { type: String, default: 'demo' },
  fillToken: { type: String, default: '' },
  raw: { type: String, default: null },
  selfFilled: { type: Number, default: 0 }, // số người đã tự điền qua link chung
})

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
// raw: bản đã dán lần trước (khi quay lại từ bước soát lại).
const form = useForm({ raw: props.raw ?? '', image: null, sheet: null })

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
const submit = () =>
  form
    .transform((data) => ({ raw: tab.value === 'text' ? data.raw : null, image: tab.value === 'image' ? data.image : null, sheet: tab.value === 'sheet' ? data.sheet : null }))
    .submit(parseRoster(props.token), { forceFormData: true })
</script>

<template>
  <AppShell>
    <PageHeader title="Danh sách đội" :back-href="orderCreate.url()" step="Bước 2/3" :progress="2" />

    <form class="flex flex-1 flex-col" @submit.prevent="submit">
      <div class="mx-auto w-full max-w-5xl md:px-8 md:pt-6 lg:grid lg:grid-cols-[1fr_360px] lg:items-start lg:gap-8">
        <!-- Nhập danh sách -->
        <div>
          <div class="flex gap-2 px-5 pt-[18px] md:px-0 md:pt-0">
            <button
              type="button"
              class="sport-title press min-h-[46px] flex-1 text-xl md:flex-none md:px-8"
              :class="tab === 'text' ? 'cut-tab bg-lime text-ink' : 'border-2 border-ink bg-white hover:bg-paper'"
              @click="tab = 'text'"
            >Dán chữ</button>
            <button
              type="button"
              class="sport-title press min-h-[46px] flex-1 text-xl md:flex-none md:px-8"
              :class="tab === 'image' ? 'cut-tab bg-lime text-ink' : 'border-2 border-ink bg-white hover:bg-paper'"
              @click="tab = 'image'"
            >Tải ảnh chụp</button>
            <button
              type="button"
              class="sport-title press min-h-[46px] flex-1 text-xl md:flex-none md:px-8"
              :class="tab === 'sheet' ? 'cut-tab bg-lime text-ink' : 'border-2 border-ink bg-white hover:bg-paper'"
              @click="tab = 'sheet'"
            >File Excel</button>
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
            <label class="flex cursor-pointer items-center gap-3 border-2 border-dashed border-ink bg-white p-4 hover:border-solid hover:bg-lime/20 md:min-h-60 md:flex-col md:justify-center md:text-center">
              <svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="#121212" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <rect x="3" y="4" width="18" height="16" rx="2" /><circle cx="9" cy="10" r="2" /><path d="M21 16l-5-5-8 9" />
              </svg>
              <span class="text-sm leading-snug">
                <span class="font-bold">{{ form.image ? form.image.name : 'Chọn ảnh chụp màn hình' }}</span><br />
                <span class="text-muted">Danh sách thành viên nhóm Messenger hoặc Zalo</span>
              </span>
              <input type="file" accept="image/*" class="sr-only" @change="form.image = $event.target.files[0] ?? null" />
            </label>
            <p v-if="form.errors.image" class="text-sm font-semibold text-red-400">{{ form.errors.image }}</p>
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
            <button
              type="button"
              class="sport-title press min-h-11 border-2 border-lime text-lg"
              :class="copied ? 'bg-lime text-ink' : 'text-lime hover:bg-lime/10'"
              @click="copyTemplate"
            >
              <Transition name="swap" mode="out-in">
                <span :key="copied ? 'done' : 'idle'" class="inline-block">{{ copied ? '✓ Đã sao chép' : 'Sao chép tin nhắn mẫu' }}</span>
              </Transition>
            </button>
          </div>

          <div v-if="fillToken" class="mx-5 mt-4 flex flex-col gap-2.5 border-2 border-ink bg-white p-4 md:mx-0 md:p-5">
            <div class="text-sm leading-normal">
              <span class="sport-title text-lg">Hoặc để cả đội tự điền</span><br />
              Gửi link này vào nhóm. Mỗi người tự điền tên, số, chiều cao, cân nặng, được gợi ý size và không lấy trùng số.
            </div>
            <div class="truncate text-[13px] text-muted">{{ fillUrl }}</div>
            <button
              type="button"
              class="sport-title press min-h-11 text-lg"
              :class="fillCopied ? 'bg-lime text-ink' : 'bg-ink text-lime hover:bg-[#2a2a2a]'"
              @click="copyFillLink"
            >
              <Transition name="swap" mode="out-in">
                <span :key="fillCopied ? 'done' : 'idle'" class="inline-block">{{ fillCopied ? '✓ Đã sao chép' : 'Sao chép link tự điền' }}</span>
              </Transition>
            </button>
            <Link v-if="selfFilled" :href="review.url(token)" class="text-center text-[13px] font-bold underline">
              {{ selfFilled }} người đã tự điền. Xem danh sách →
            </Link>
          </div>

          <p class="mx-5 mt-4 text-[13px] leading-normal text-ash md:mx-0">Người đã tự điền qua link được giữ lại khi bạn dán danh sách. Bản gốc bạn dán vào được lưu lại cạnh danh sách đã tách để đối chiếu khi cần.</p>
        </aside>
      </div>

      <div class="h-5 md:h-10" />

      <StickyBar>
        <button
          type="submit"
          :disabled="form.processing"
          class="sport-title cut-r press flex min-h-[54px] w-full items-center justify-center gap-3 bg-lime text-2xl text-ink disabled:opacity-60"
        >
          <Spinner v-if="form.processing" />
          {{ form.processing ? 'Đang tách danh sách…' : 'Tách danh sách →' }}
        </button>
      </StickyBar>
    </form>
  </AppShell>
</template>
