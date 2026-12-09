<script setup>
import { computed, ref } from 'vue'
import { useForm, usePoll } from '@inertiajs/vue3'
import AppShell from '@/components/AppShell.vue'
import PageHeader from '@/components/PageHeader.vue'
import SiteHeader from '@/components/site/SiteHeader.vue'
import StickyBar from '@/components/StickyBar.vue'
import ConfirmDialog from '@/components/ui/ConfirmDialog.vue'
import FormField from '@/components/ui/FormField.vue'
import SelectInput from '@/components/ui/SelectInput.vue'
import TextInput from '@/components/ui/TextInput.vue'
import Button from '@/components/ui/Button.vue'
import CopyRosterButton from '@/components/CopyRosterButton.vue'
import { clearErrorsOnChange } from '@/lib/form'
import { roster, confirmRoster, printMode as printModeRoute, printColor as printColorRoute } from '@/routes/orders'
import { store as memberStore, update as memberUpdate, destroy as memberDestroy } from '@/routes/orders/members'

// level: 'ok' (ổn), 'info' (đã tự xử lý, cho bạn biết), 'warn' (cần sửa).
// values: giá trị gốc cho form sửa tại chỗ (RosterMemberController). self: người tự điền qua link chung.
const props = defineProps({
  token: { type: String, default: 'demo' },
  team: { type: String, default: '' },
  code: { type: String, default: '' },
  sizes: { type: Array, default: () => ['S', 'M', 'L', 'XL', '2XL', '3XL'] },
  roles: { type: Object, default: () => ({}) },
  rows: { type: Array, default: () => [] },
  printMode: { type: String, default: 'name_number' }, // App\Enums\PrintMode: in tên thì thiếu tên là lỗi cần sửa
  printColor: { type: String, default: 'white' }, // App\Enums\PrintColor
})

// Đổi kiểu in ngay tại đây; server tính lại dòng thiếu tên.
const printModes = [
  { value: 'name_number', label: 'In tên + số' },
  { value: 'number_only', label: 'Chỉ in số' },
]
const modeForm = useForm({ print_mode: props.printMode })
const changeMode = (value) => {
  if (value === props.printMode || modeForm.processing) return
  modeForm.print_mode = value
  modeForm.submit(printModeRoute(props.token), { preserveScroll: true, only: ['rows', 'printMode'] })
}

// Đổi màu chữ in cho cả đội.
const printColors = [
  { value: 'white', label: 'Trắng', ink: '#ffffff' },
  { value: 'black', label: 'Đen', ink: '#121212' },
]
const colorForm = useForm({ print_color: props.printColor })
const changeColor = (value) => {
  if (value === props.printColor || colorForm.processing) return
  colorForm.print_color = value
  colorForm.submit(printColorRoute(props.token), { preserveScroll: true, only: ['printColor'] })
}

// Đoạn chữ để dán vào nhóm chat, lấy theo giá trị đã lưu (không lấy chữ hiển thị như "Chọn", "?").
const copyRoster = computed(() => ({
  team: props.team,
  code: props.code,
  printMode: props.printMode,
  printColor: props.printColor,
  sizes: props.sizes,
  members: props.rows.map((r) => ({ number: r.values?.number, name: r.values?.print_name, size: r.values?.size })),
}))

const warnCount = computed(() => props.rows.filter((r) => r.level === 'warn').length)
const okCount = computed(() => props.rows.length - warnCount.value)
const hasRoles = computed(() => Object.keys(props.roles).length > 0)

// Chỉ in số: vẫn giữ tên (để biết áo của ai, đổi lại kiểu in không mất dữ liệu) nhưng làm mờ đi.
const namePrinted = computed(() => props.printMode !== 'number_only')
const nameLabel = computed(() => (namePrinted.value ? 'Tên in' : 'Tên (không in)'))
const namePlaceholder = computed(() => (namePrinted.value ? 'Tên in' : 'Tên để nhận áo'))

// Người trong đội tự điền qua link thì danh sách tự cập nhật (tạm dừng khi đang sửa một dòng).
const { start: startPoll, stop: stopPoll } = usePoll(10000, { only: ['rows'] }, { background: 'pause', mode: 'rest' })

// Sửa tại chỗ: mỗi lúc chỉ mở một dòng. editing = id dòng, 'new' khi thêm người.
const editing = ref(null)
const edit = useForm({ print_name: '', number: '', size: '', role: '' })

clearErrorsOnChange(edit)

const open = (row) => {
  edit.clearErrors()
  edit.defaults({ print_name: '', number: '', size: '', role: '', ...row?.values })
  edit.reset()
  editing.value = row ? row.id : 'new'
  stopPoll()
}
const close = () => {
  editing.value = null
  startPoll()
}

// Enter trong ô chữ thì lưu; Enter trên ô chọn vị trí vẫn để mở / chọn như bình thường.
const saveOnEnter = (event) => {
  if (event.target.tagName !== 'INPUT') return
  event.preventDefault()
  save()
}

const save = () => {
  const route = editing.value === 'new' ? memberStore(props.token) : memberUpdate({ order: props.token, member: editing.value })
  edit.submit(route, { preserveScroll: true, onSuccess: close })
}
// Xoá một dòng: hỏi lại bằng hộp xác nhận trước khi gửi.
const removing = ref(null)
const confirmOpen = ref(false)
const askRemove = (row) => {
  removing.value = row
  confirmOpen.value = true
}
const remove = () => {
  edit.submit(memberDestroy({ order: props.token, member: removing.value.id }), {
    preserveScroll: true,
    onSuccess: () => {
      confirmOpen.value = false
      close()
    },
  })
}

// Server chốt theo danh sách đã lưu, không nhận lại rows từ trình duyệt.
const form = useForm({})

// Bấm nút thì hỏi lại trước khi chốt. Còn dòng cần sửa vẫn gửi được: shop liên hệ bổ sung sau.
const confirmingRoster = ref(false)
const askConfirmRoster = () => {
  if (!props.rows.length || form.processing) return
  confirmingRoster.value = true
}
const confirmTitle = computed(() =>
  warnCount.value ? `Còn ${warnCount.value} dòng chưa đủ thông tin` : `Chốt danh sách ${props.rows.length} người?`,
)
const confirmDescription = computed(() => {
  const mode = `Áo ${props.printMode === 'number_only' ? 'chỉ in số' : 'in tên + số'} chữ ${props.printColor === 'black' ? 'đen' : 'trắng'}, ${props.rows.length} người.`
  const after = 'Bạn vẫn sửa lại được cho đến khi shop nhận cọc.'
  return warnCount.value
    ? `${mode} Các dòng viền vàng còn thiếu tên, số hoặc size. Gửi luôn thì shop sẽ liên hệ để bổ sung trước khi in. ${after}`
    : `${mode} Sau khi chốt, shop tính tiền theo số người và gửi thông tin đặt cọc. ${after}`
})
const submit = () => form.submit(confirmRoster(props.token))
</script>

<template>
  <AppShell>
    <SiteHeader />
    <PageHeader bare title="Soát lại danh sách" :back-href="roster.url(token)" step="Bước 3/3" :progress="3" />

    <form class="flex flex-1 flex-col" @submit.prevent="askConfirmRoster">
      <div class="mx-auto w-full max-w-5xl md:px-8 md:pt-6">
        <!-- Tổng kết -->
        <div class="stagger mx-5 mt-4 flex items-center gap-3 bg-ink px-4 py-3.5 md:mx-0 md:mt-0 md:px-6 md:py-5">
          <div class="flex-1">
            <div class="sport-title text-[32px] text-lime md:text-[40px]">{{ rows.length }} người đã tách</div>
            <div class="mt-0.5 text-[13px] text-ash md:text-sm">{{ okCount }} dòng ổn, {{ warnCount }} dòng cần bạn xem lại</div>
          </div>
          <div v-if="warnCount" class="sport-title animate-pop bg-amber-400 px-3 py-1.5 text-lg text-ink">{{ warnCount }} cần sửa</div>
        </div>

        <div class="stagger mx-5 mt-3 flex flex-wrap items-center gap-2 md:mx-0" style="--i: 1">
          <span class="text-sm font-semibold text-white">Áo in:</span>
          <Button
            v-for="m in printModes"
            :key="m.value"
            variant="chip"
            size="sm"
            :active="printMode === m.value"
            :disabled="modeForm.processing"
            :aria-pressed="printMode === m.value"
            @click="changeMode(m.value)"
          >{{ m.label }}</Button>
          <span class="text-[13px] text-ash">{{ printMode === 'number_only' ? 'Tên chỉ để biết áo của ai, xưởng không in.' : 'Mỗi người cần có tên in.' }}</span>
        </div>

        <div class="stagger mx-5 mt-2 flex flex-wrap items-center gap-2 md:mx-0" style="--i: 1">
          <span class="text-sm font-semibold text-white">Màu chữ:</span>
          <Button
            v-for="c in printColors"
            :key="c.value"
            variant="chip"
            size="sm"
            class="gap-1.5"
            :active="printColor === c.value"
            :disabled="colorForm.processing"
            :aria-pressed="printColor === c.value"
            @click="changeColor(c.value)"
          >
            <span class="size-3 rounded-full border border-white/40" :style="{ background: c.ink }" />
            {{ c.label }}
          </Button>
        </div>

        <div class="stagger mx-5 mt-3 flex flex-wrap items-center gap-2 md:mx-0" style="--i: 1">
          <CopyRosterButton :roster="copyRoster" />
          <span class="text-[13px] text-ash">Dán vào nhóm Zalo/Messenger để cả đội tự soát tên, số, size.</span>
        </div>

        <p v-if="form.errors.rows" class="mx-5 mt-3 bg-amber-100 px-3 py-2 text-sm font-semibold text-amber-800 md:mx-0">{{ form.errors.rows }}</p>

        <!-- Danh sách: 1 cột trên điện thoại, 2 cột trên tablet/PC. Bấm vào dòng để sửa. -->
        <div class="grid gap-2.5 px-5 pt-3 md:grid-cols-2 md:gap-3 md:px-0 md:pt-5">
          <div
            v-for="(r, i) in rows"
            :key="r.id ?? i"
            class="stagger flex flex-col gap-2 border-2 bg-white p-3"
            :style="{ '--i': Math.min(i + 1, 12) }"
            :class="r.level === 'warn' ? 'border-amber-500' : 'border-ink'"
          >
            <template v-if="editing !== r.id">
              <button type="button" class="flex items-center gap-2.5 text-left" :aria-label="`Sửa ${r.name}`" @click="open(r)">
                <div class="sport-title flex size-12 flex-none items-center justify-center bg-ink text-[28px] text-lime">{{ r.num }}</div>
                <div class="min-w-0 flex-1">
                  <div class="text-[15px]" :class="namePrinted ? 'font-bold' : 'hidden'">
                    {{ r.name }}<span v-if="r.role" class="text-xs font-medium text-muted"> {{ r.role }}</span>
                  </div>
                  <div class="mt-0.5 truncate text-xs text-muted">
                    <template v-if="r.self">Tự điền qua link<template v-if="r.measure"> · {{ r.measure }}</template></template>
                    <template v-else-if="r.raw">Tên ở messenger: “{{ r.raw }}”</template>
                    <template v-else>Đội trưởng thêm</template>
                  </div>
                </div>
                <div
                  class="sport-title flex min-h-11 min-w-[52px] flex-none items-center justify-center border-2 bg-white px-3 text-xl"
                  :class="r.level === 'warn' ? 'border-amber-500' : 'border-ink'"
                >{{ r.size }}</div>
              </button>
              <div
                v-if="r.flag"
                class="px-2.5 py-2 text-[13px] leading-snug font-semibold"
                :class="r.level === 'warn' ? 'bg-amber-100 text-amber-800' : 'bg-paper text-muted'"
              >{{ r.flag }}</div>
            </template>

            <!-- Form sửa tại chỗ -->
            <div v-else class="flex flex-col gap-2.5" @keydown.enter="saveOnEnter">
              <div class="grid grid-cols-[1fr_96px] gap-2">
                <FormField :label="nameLabel" :error="edit.errors.print_name">
                  <TextInput v-model="edit.print_name" size="sm" maxlength="30" uppercase clearable :placeholder="namePlaceholder" />
                </FormField>
                <FormField label="Số" :error="edit.errors.number">
                  <TextInput v-model="edit.number" size="sm" inputmode="numeric" maxlength="2" placeholder="0–99" />
                </FormField>
              </div>
              <div class="flex flex-wrap gap-1.5">
                <Button
                  v-for="size in sizes"
                  :key="size"
                  variant="choice"
                  :active="edit.size === size"
                  class="min-h-10 min-w-12 px-2"
                  :aria-pressed="edit.size === size"
                  @click="edit.size = size"
                >{{ size }}</Button>
              </div>
              <SelectInput v-if="hasRoles" v-model="edit.role" :options="roles" size="sm" placeholder="Vị trí (không bắt buộc)" clearable />
              <Transition name="field-msg">
                <p v-if="edit.errors.size || edit.errors.role" role="alert" class="text-[13px] font-semibold text-red-600">{{ edit.errors.size || edit.errors.role }}</p>
              </Transition>
              <div class="flex gap-2">
                <Button variant="ink" :disabled="edit.processing" class="flex-1" @click="save">
                  {{ edit.processing ? 'Đang lưu…' : 'Lưu' }}
                </Button>
                <Button variant="outline" @click="close">Huỷ</Button>
                <Button variant="danger" :disabled="edit.processing" class="px-3" @click="askRemove(r)">Xoá</Button>
              </div>
            </div>
          </div>

          <!-- Thêm người -->
          <div v-if="editing === 'new'" class="flex flex-col gap-2.5 border-2 border-ink bg-white p-3" @keydown.enter="saveOnEnter">
            <div class="sport-title text-xl">Thêm người</div>
            <div class="grid grid-cols-[1fr_96px] gap-2">
              <FormField :label="nameLabel" :error="edit.errors.print_name">
                <TextInput v-model="edit.print_name" size="sm" maxlength="30" uppercase clearable :placeholder="namePlaceholder" />
              </FormField>
              <FormField label="Số" :error="edit.errors.number">
                <TextInput v-model="edit.number" size="sm" inputmode="numeric" maxlength="2" placeholder="0–99" />
              </FormField>
            </div>
            <div class="flex flex-wrap gap-1.5">
              <Button
                v-for="size in sizes"
                :key="size"
                variant="choice"
                :active="edit.size === size"
                class="min-h-10 min-w-12 px-2"
                :aria-pressed="edit.size === size"
                @click="edit.size = size"
              >{{ size }}</Button>
            </div>
            <SelectInput v-if="hasRoles" v-model="edit.role" :options="roles" size="sm" placeholder="Vị trí (không bắt buộc)" clearable />
            <Transition name="field-msg">
                <p v-if="edit.errors.size || edit.errors.role" role="alert" class="text-[13px] font-semibold text-red-600">{{ edit.errors.size || edit.errors.role }}</p>
              </Transition>
            <div class="flex gap-2">
              <Button variant="ink" :disabled="edit.processing" class="flex-1" @click="save">
                {{ edit.processing ? 'Đang lưu…' : 'Thêm' }}
              </Button>
              <Button variant="outline" @click="close">Huỷ</Button>
            </div>
          </div>
          <Button
            v-else
            variant="outline"
            class="min-h-[72px] border-dashed bg-white/70 text-xl hover:border-solid hover:bg-lime/20"
            @click="open(null)"
          >+ Thêm người</Button>
        </div>

        <p class="mx-5 mt-4 text-[13px] leading-normal text-ash md:mx-0">Tên in lên áo là phần chữ in hoa ở cột tên. Bấm vào từng dòng để sửa tên, số, size hoặc vị trí.</p>
      </div>

      <div class="h-5 md:h-10" />

      <ConfirmDialog
        v-model:open="confirmOpen"
        danger
        :title="`Xoá ${removing?.name ?? ''}?`"
        description="Người này sẽ bị xoá khỏi danh sách in. Bạn có thể thêm lại sau nếu cần."
        confirm-label="Xoá"
        :loading="edit.processing"
        @confirm="remove"
      />

      <ConfirmDialog
        v-model:open="confirmingRoster"
        :danger="warnCount > 0"
        :title="confirmTitle"
        :description="confirmDescription"
        :confirm-label="warnCount ? 'Vẫn gửi đi' : 'Chốt và đặt cọc'"
        cancel-label="Xem lại"
        :loading="form.processing"
        @confirm="submit"
      />

      <StickyBar>
        <Button type="submit" size="lg" :loading="form.processing" :disabled="!rows.length">
          {{ form.processing ? 'Đang chốt danh sách…' : 'Xác nhận và đặt cọc →' }}
        </Button>
        <p v-if="warnCount" class="text-center text-[13px] text-amber-300">Còn {{ warnCount }} dòng cần sửa. Bấm vào dòng viền vàng để sửa, hoặc gửi luôn để shop liên hệ bổ sung.</p>
        <p v-else class="text-center text-[13px] text-ash">Sau khi cọc, danh sách bị khóa. Muốn sửa thì nhắn shop.</p>
      </StickyBar>
    </form>
  </AppShell>
</template>
