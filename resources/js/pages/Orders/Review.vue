<script setup>
import { computed, ref } from 'vue'
import { useForm, usePoll } from '@inertiajs/vue3'
import AppShell from '@/components/AppShell.vue'
import PageHeader from '@/components/PageHeader.vue'
import Spinner from '@/components/Spinner.vue'
import StickyBar from '@/components/StickyBar.vue'
import ConfirmDialog from '@/components/ui/ConfirmDialog.vue'
import FormField from '@/components/ui/FormField.vue'
import SelectInput from '@/components/ui/SelectInput.vue'
import TextInput from '@/components/ui/TextInput.vue'
import { clearErrorsOnChange } from '@/lib/form'
import { roster, confirmRoster } from '@/routes/orders'
import { store as memberStore, update as memberUpdate, destroy as memberDestroy } from '@/routes/orders/members'

// level: 'ok' (ổn), 'info' (đã tự xử lý, cho bạn biết), 'warn' (cần sửa).
// values: giá trị gốc cho form sửa tại chỗ (RosterMemberController). self: người tự điền qua link chung.
const props = defineProps({
  token: { type: String, default: 'demo' },
  sizes: { type: Array, default: () => ['S', 'M', 'L', 'XL', '2XL', '3XL'] },
  roles: { type: Object, default: () => ({}) },
  rows: { type: Array, default: () => [] },
})

const warnCount = computed(() => props.rows.filter((r) => r.level === 'warn').length)
const okCount = computed(() => props.rows.length - warnCount.value)
const hasRoles = computed(() => Object.keys(props.roles).length > 0)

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

// Nút xác nhận bị khóa khi còn dòng cảnh báo (server cũng chặn).
const submit = () => form.submit(confirmRoster(props.token))
</script>

<template>
  <AppShell>
    <PageHeader title="Soát lại danh sách" :back-href="roster.url(token)" step="Bước 3/3" :progress="3" />

    <form class="flex flex-1 flex-col" @submit.prevent="submit">
      <div class="mx-auto w-full max-w-5xl md:px-8 md:pt-6">
        <!-- Tổng kết -->
        <div class="stagger mx-5 mt-4 flex items-center gap-3 bg-ink px-4 py-3.5 md:mx-0 md:mt-0 md:px-6 md:py-5">
          <div class="flex-1">
            <div class="sport-title text-[32px] text-lime md:text-[40px]">{{ rows.length }} người đã tách</div>
            <div class="mt-0.5 text-[13px] text-ash md:text-sm">{{ okCount }} dòng ổn, {{ warnCount }} dòng cần bạn xem lại</div>
          </div>
          <div v-if="warnCount" class="sport-title animate-pop bg-amber-400 px-3 py-1.5 text-lg text-ink">{{ warnCount }} cần sửa</div>
        </div>

        <p v-if="form.errors.rows" class="mx-5 mt-3 bg-amber-100 px-3 py-2 text-sm font-semibold text-amber-800 md:mx-0">{{ form.errors.rows }} Sửa các dòng được đánh dấu rồi xác nhận lại.</p>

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
                  <div class="text-[15px] font-bold">{{ r.name }}<span v-if="r.role" class="text-xs font-medium text-muted"> {{ r.role }}</span></div>
                  <div class="mt-0.5 truncate text-xs text-muted">
                    <template v-if="r.self">Tự điền qua link<template v-if="r.measure"> · {{ r.measure }}</template></template>
                    <template v-else-if="r.raw">Gốc: “{{ r.raw }}”</template>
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
                <FormField label="Tên in" :error="edit.errors.print_name">
                  <TextInput v-model="edit.print_name" size="sm" maxlength="30" uppercase clearable placeholder="Tên in" />
                </FormField>
                <FormField label="Số" :error="edit.errors.number">
                  <TextInput v-model="edit.number" size="sm" inputmode="numeric" maxlength="2" placeholder="0–99" />
                </FormField>
              </div>
              <div class="flex flex-wrap gap-1.5">
                <button
                  v-for="size in sizes"
                  :key="size"
                  type="button"
                  class="sport-title press min-h-10 min-w-12 border-2 border-ink px-2 text-lg"
                  :class="edit.size === size ? 'bg-lime' : 'bg-white hover:bg-paper'"
                  :aria-pressed="edit.size === size"
                  @click="edit.size = size"
                >{{ size }}</button>
              </div>
              <SelectInput v-if="hasRoles" v-model="edit.role" :options="roles" size="sm" placeholder="Vị trí (không bắt buộc)" clearable />
              <Transition name="field-msg">
                <p v-if="edit.errors.size || edit.errors.role" role="alert" class="text-[13px] font-semibold text-red-600">{{ edit.errors.size || edit.errors.role }}</p>
              </Transition>
              <div class="flex gap-2">
                <button type="button" :disabled="edit.processing" class="sport-title press min-h-11 flex-1 bg-ink text-lg text-lime disabled:opacity-60" @click="save">
                  {{ edit.processing ? 'Đang lưu…' : 'Lưu' }}
                </button>
                <button type="button" class="sport-title press min-h-11 border-2 border-ink px-4 text-lg hover:bg-paper" @click="close">Huỷ</button>
                <button type="button" :disabled="edit.processing" class="sport-title press min-h-11 border-2 border-red-600 px-3 text-lg text-red-700 hover:bg-red-50" @click="askRemove(r)">Xoá</button>
              </div>
            </div>
          </div>

          <!-- Thêm người -->
          <div v-if="editing === 'new'" class="flex flex-col gap-2.5 border-2 border-ink bg-white p-3" @keydown.enter="saveOnEnter">
            <div class="sport-title text-xl">Thêm người</div>
            <div class="grid grid-cols-[1fr_96px] gap-2">
              <FormField label="Tên in" :error="edit.errors.print_name">
                <TextInput v-model="edit.print_name" size="sm" maxlength="30" uppercase clearable placeholder="Tên in" />
              </FormField>
              <FormField label="Số" :error="edit.errors.number">
                <TextInput v-model="edit.number" size="sm" inputmode="numeric" maxlength="2" placeholder="0–99" />
              </FormField>
            </div>
            <div class="flex flex-wrap gap-1.5">
              <button
                v-for="size in sizes"
                :key="size"
                type="button"
                class="sport-title press min-h-10 min-w-12 border-2 border-ink px-2 text-lg"
                :class="edit.size === size ? 'bg-lime' : 'bg-white hover:bg-paper'"
                :aria-pressed="edit.size === size"
                @click="edit.size = size"
              >{{ size }}</button>
            </div>
            <SelectInput v-if="hasRoles" v-model="edit.role" :options="roles" size="sm" placeholder="Vị trí (không bắt buộc)" clearable />
            <Transition name="field-msg">
                <p v-if="edit.errors.size || edit.errors.role" role="alert" class="text-[13px] font-semibold text-red-600">{{ edit.errors.size || edit.errors.role }}</p>
              </Transition>
            <div class="flex gap-2">
              <button type="button" :disabled="edit.processing" class="sport-title press min-h-11 flex-1 bg-ink text-lg text-lime disabled:opacity-60" @click="save">
                {{ edit.processing ? 'Đang lưu…' : 'Thêm' }}
              </button>
              <button type="button" class="sport-title press min-h-11 border-2 border-ink px-4 text-lg hover:bg-paper" @click="close">Huỷ</button>
            </div>
          </div>
          <button
            v-else
            type="button"
            class="sport-title press flex min-h-[72px] items-center justify-center border-2 border-dashed border-ink bg-white/70 text-xl hover:border-solid hover:bg-lime/20"
            @click="open(null)"
          >+ Thêm người</button>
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

      <StickyBar>
        <button
          type="submit"
          :disabled="form.processing || warnCount > 0 || !rows.length"
          class="sport-title cut-r press flex min-h-[54px] w-full items-center justify-center gap-3 bg-lime text-2xl text-ink disabled:opacity-60"
        >
          <Spinner v-if="form.processing" />
          {{ form.processing ? 'Đang chốt danh sách…' : 'Xác nhận và đặt cọc →' }}
        </button>
        <p v-if="warnCount" class="text-center text-[13px] text-amber-300">Còn {{ warnCount }} dòng cần sửa. Bấm vào dòng có viền vàng để sửa.</p>
        <p v-else class="text-center text-[13px] text-ash">Sau khi cọc, danh sách bị khóa. Muốn sửa thì nhắn shop.</p>
      </StickyBar>
    </form>
  </AppShell>
</template>
