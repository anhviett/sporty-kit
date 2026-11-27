<script setup>
import { computed, ref, watch } from 'vue'
import { useForm, usePoll } from '@inertiajs/vue3'
import AppShell from '@/components/AppShell.vue'
import JerseyIcon from '@/components/JerseyIcon.vue'
import PageHeader from '@/components/PageHeader.vue'
import Spinner from '@/components/Spinner.vue'
import StickyBar from '@/components/StickyBar.vue'
import FormField from '@/components/ui/FormField.vue'
import SelectInput from '@/components/ui/SelectInput.vue'
import TextInput from '@/components/ui/TextInput.vue'
import { between, clearErrorsOnChange, pattern, required, validate } from '@/lib/form'
import { Hash, Ruler, Shirt, Weight } from 'lucide-vue-next'
import { edit as fillEdit, store as fillStore, update as fillUpdate } from '@/routes/fill'

// Link chung cả đội tự điền (RosterFillController). member != null: đang sửa phần của chính mình.
const props = defineProps({
  token: { type: String, required: true },
  team: { type: String, required: true },
  expected: { type: Number, default: 0 },
  locked: { type: Boolean, default: false },
  saved: { type: Boolean, default: false },
  jersey: { type: Object, required: true },
  sport: { type: Object, required: true },
  taken: { type: Array, default: () => [] },
  filledCount: { type: Number, default: 0 },
  member: { type: Object, default: null },
})

// Làm mới danh sách số đã có người lấy, để hai người không chọn trùng cùng lúc.
usePoll(8000, { only: ['taken', 'filledCount', 'locked'] }, { background: 'pause', mode: 'rest' })

const form = useForm({
  print_name: props.member?.print_name ?? '',
  number: props.member?.number ?? '',
  height_cm: props.member?.height_cm ?? '',
  weight_kg: props.member?.weight_kg ?? '',
  size: props.member?.size ?? '',
  role: props.member?.role ?? Object.keys(props.sport.roles)[0] ?? '',
  gender: props.member?.gender ?? '',
})

clearErrorsOnChange(form)

const hasRoles = computed(() => Object.keys(props.sport.roles).length > 0)
const hasGenders = computed(() => Object.keys(props.sport.genders).length > 0)

// Cùng công thức với SizeSuggester: lấy size vừa cả chiều cao lẫn cân nặng, lệch thì lấy size lớn hơn.
const suggested = computed(() => {
  const chart = props.sport.chart
  const height = Number(form.height_cm) || null
  const weight = Number(form.weight_kg) || null
  if (!chart.length || (!height && !weight)) return null
  const fit = (field, value) => {
    const i = chart.findIndex((row) => value <= row[field])
    return i === -1 ? chart.length - 1 : i
  }
  const rank = Math.max(height ? fit('height', height) : 0, weight ? fit('weight', weight) : 0)
  return chart[rank].size
})

// Chưa tự chọn size thì đi theo gợi ý; đã bấm chọn thì giữ lựa chọn của người dùng.
const pickedSize = ref(Boolean(props.member?.size))
watch(suggested, (size) => {
  if (size && !pickedSize.value) form.size = size
})
const pickSize = (size) => {
  form.size = size
  pickedSize.value = true
}

const numberTakenBy = computed(() => {
  const number = String(form.number).trim()
  return number === '' ? null : (props.taken.find((t) => t.num === number) ?? null)
})

const canSubmit = computed(() => !props.locked && !form.processing && !numberTakenBy.value)

// Kiểm tra nhanh trước khi gửi; FillMemberRequest vẫn kiểm tra lại (gồm cả trùng số khi hai người gửi cùng lúc).
const rules = computed(() => ({
  print_name: [required('Nhập tên in trên áo.')],
  number: [...(props.sport.numberRequired ? [required('Nhập số áo.')] : []), pattern(/^\d{1,2}$/, 'Số áo từ 0 tới 99.')],
  height_cm: [between(100, 230, 'Chiều cao từ 100 tới 230cm.')],
  weight_kg: [between(20, 200, 'Cân nặng từ 20 tới 200kg.')],
  size: [required('Chọn size áo.')],
}))

const submit = () => {
  if (props.locked || form.processing || numberTakenBy.value || !validate(form, rules.value)) return
  const route = props.member ? fillUpdate([props.token, props.member.token]) : fillStore(props.token)
  form.submit(route, { preserveScroll: true })
}

const myLink = computed(() => (props.member && typeof window !== 'undefined' ? window.location.origin + fillEdit.url([props.token, props.member.token]) : ''))
const copied = ref(false)
const copyMyLink = async () => {
  await navigator.clipboard?.writeText(myLink.value)
  copied.value = true
  setTimeout(() => (copied.value = false), 2000)
}
</script>

<template>
  <AppShell>
    <PageHeader :title="team" />

    <form class="flex flex-1 flex-col" novalidate @submit.prevent="submit">
      <div class="mx-auto w-full max-w-5xl md:grid md:grid-cols-[1fr_340px] md:items-start md:gap-8 md:px-8 md:pt-6">
        <div>
          <!-- Đã chốt -->
          <div v-if="locked" class="stagger mx-5 mt-4 bg-amber-100 px-4 py-3 text-sm font-semibold text-amber-800 md:mx-0 md:mt-0">
            Đội trưởng đã chốt danh sách. Muốn sửa thông tin thì nhắn đội trưởng.
          </div>

          <!-- Đã lưu: link riêng để sửa lại -->
          <div v-else-if="member" class="stagger mx-5 mt-4 flex flex-col gap-2.5 bg-ink p-4 md:mx-0 md:mt-0 md:p-5">
            <div class="sport-title text-2xl text-lime">{{ saved ? '✓ Đã lưu thông tin của bạn' : 'Sửa thông tin của bạn' }}</div>
            <p class="text-sm leading-normal text-[#d4d4d4]">Lưu lại link này để sửa tên, số hoặc size trước khi đội trưởng chốt danh sách.</p>
            <div class="truncate text-[13px] text-ash">{{ myLink }}</div>
            <button
              type="button"
              class="sport-title press min-h-11 border-2 border-lime text-lg"
              :class="copied ? 'bg-lime text-ink' : 'text-lime hover:bg-lime/10'"
              @click="copyMyLink"
            >
              <Transition name="swap" mode="out-in">
                <span :key="copied ? 'done' : 'idle'" class="inline-block">{{ copied ? '✓ Đã sao chép' : 'Sao chép link của tôi' }}</span>
              </Transition>
            </button>
          </div>

          <div v-else class="stagger mx-5 mt-4 bg-ink px-4 py-3.5 md:mx-0 md:mt-0 md:px-6 md:py-5">
            <div class="sport-title text-[28px] text-lime md:text-[36px]">Điền thông tin in áo</div>
            <div class="mt-0.5 text-[13px] text-ash md:text-sm">
              {{ sport.name }}<template v-if="jersey.template"> · {{ jersey.template }}</template> · {{ filledCount }}<template v-if="expected"> / {{ expected }}</template> người đã điền
            </div>
          </div>

          <fieldset :disabled="locked" class="grid gap-4 p-5 md:grid-cols-2 md:px-0 md:py-6">
            <FormField dark label="Tên in trên áo" :error="form.errors.print_name" data-field="print_name" class="stagger md:col-span-2" style="--i: 1">
              <TextInput v-model="form.print_name" :icon="Shirt" maxlength="30" show-count uppercase clearable placeholder="Ví dụ: MINH" autocomplete="off" />
            </FormField>

            <FormField
              dark label="Số áo"
              :optional="!sport.numberRequired"
              :error="numberTakenBy ? `Số ${form.number} đã có ${numberTakenBy.name || 'người khác'} lấy. Chọn số khác.` : form.errors.number"
              data-field="number"
              class="stagger"
              style="--i: 2"
            >
              <TextInput v-model="form.number" :icon="Hash" inputmode="numeric" maxlength="2" placeholder="0 – 99" autocomplete="off" />
            </FormField>

            <FormField dark v-if="hasRoles" label="Vị trí" :error="form.errors.role" data-field="role" class="stagger" style="--i: 3">
              <SelectInput v-model="form.role" :options="sport.roles" />
            </FormField>
            <FormField dark v-if="hasGenders" label="Giới tính" :error="form.errors.gender" data-field="gender" class="stagger" style="--i: 3">
              <SelectInput v-model="form.gender" :options="sport.genders" placeholder="Chọn giới tính" clearable />
            </FormField>

            <FormField dark label="Chiều cao" optional :error="form.errors.height_cm" data-field="height_cm" class="stagger" style="--i: 4">
              <TextInput v-model="form.height_cm" :icon="Ruler" type="number" inputmode="numeric" min="100" max="230" placeholder="170" suffix="cm" />
            </FormField>
            <FormField dark label="Cân nặng" optional :error="form.errors.weight_kg" data-field="weight_kg" class="stagger" style="--i: 5">
              <TextInput v-model="form.weight_kg" :icon="Weight" type="number" inputmode="numeric" min="20" max="200" placeholder="65" suffix="kg" />
            </FormField>

            <div class="stagger flex flex-col gap-2 md:col-span-2" data-field="size" style="--i: 6">
              <div class="flex items-baseline justify-between gap-3">
                <span class="text-sm font-bold text-white">Size áo</span>
                <span v-if="suggested" class="text-[13px] text-ash">Gợi ý theo số đo: <span class="font-bold text-lime">{{ suggested }}</span></span>
                <span v-else class="text-[13px] text-ash">Nhập chiều cao, cân nặng để được gợi ý</span>
              </div>
              <div class="flex flex-wrap gap-2">
                <button
                  v-for="size in sport.sizes"
                  :key="size"
                  type="button"
                  class="sport-title press relative min-h-12 min-w-14 border-2 border-ink px-3 text-xl"
                  :class="form.size === size ? 'bg-lime shadow-[3px_3px_0_0_var(--color-ink)]' : 'bg-white hover:bg-paper'"
                  :aria-pressed="form.size === size"
                  @click="pickSize(size)"
                >
                  {{ size }}
                  <span v-if="size === suggested" class="absolute -top-2 -right-2 bg-ink px-1 text-[10px] leading-4 text-lime">gợi ý</span>
                </button>
              </div>
              <Transition name="field-msg">
                <p v-if="form.errors.size" role="alert" class="text-[13px] font-semibold text-red-400">{{ form.errors.size }}</p>
              </Transition>
            </div>
          </fieldset>
        </div>

        <!-- Xem trước mặt sau áo + số đã có người lấy -->
        <aside class="stagger px-5 md:sticky md:top-6 md:px-0" style="--i: 2">
          <div class="flex flex-col items-center gap-1 bg-ink p-4">
            <JerseyIcon :size="180" :color="jersey.color" :kind="jersey.kind" :name="form.print_name.trim().toUpperCase()" :number="String(form.number).trim()" />
            <div class="text-[13px] text-ash">Mặt sau áo (minh hoạ)</div>
          </div>

          <div class="mt-4 flex flex-col gap-2">
            <div class="text-sm font-bold text-white">Số đã có người lấy ({{ taken.length }})</div>
            <div v-if="taken.length" class="flex flex-wrap gap-1.5">
              <span
                v-for="t in taken"
                :key="t.num + t.name"
                :title="t.name"
                class="sport-title flex min-w-9 items-center justify-center px-1.5 py-0.5 text-lg"
                :class="t.num === String(form.number).trim() ? 'bg-red-600 text-white' : 'bg-ink text-lime'"
              >{{ t.num }}</span>
            </div>
            <p v-else class="text-[13px] text-ash">Chưa ai lấy số nào.</p>
          </div>
        </aside>
      </div>

      <div class="h-5 md:h-10" />

      <StickyBar>
        <button
          type="submit"
          :disabled="!canSubmit"
          class="sport-title cut-r press flex min-h-[54px] w-full items-center justify-center gap-3 bg-lime text-2xl text-ink disabled:opacity-60"
        >
          <Spinner v-if="form.processing" />
          {{ form.processing ? 'Đang lưu…' : member ? 'Lưu thay đổi' : 'Gửi thông tin →' }}
        </button>
        <p class="text-center text-[13px] text-ash">Đội trưởng xem được danh sách ngay khi bạn gửi.</p>
      </StickyBar>
    </form>
  </AppShell>
</template>
