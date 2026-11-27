<script setup>
import { computed, ref } from 'vue'
import { CalendarCell, CalendarCellTrigger, CalendarGrid, CalendarGridBody, CalendarGridHead, CalendarGridRow, CalendarHeadCell, CalendarHeader, CalendarHeading, CalendarNext, CalendarPrev, CalendarRoot, PopoverContent, PopoverPortal, PopoverRoot, PopoverTrigger } from 'reka-ui'
import { getLocalTimeZone, parseDate, today } from '@internationalized/date'
import { CalendarDays, ChevronLeft, ChevronRight, X } from 'lucide-vue-next'
import { boxClass, iconClass, useField } from './field'
import { cellClass, formatDate, LOCALE, navClass, shortcutClass } from './calendar'

// Chọn một ngày: bấm vào ô mở lịch tháng (tiếng Việt, tuần bắt đầu thứ 2).
// v-model là chuỗi 'YYYY-MM-DD' (hoặc '' khi chưa chọn), gửi thẳng lên Laravel được.
const props = defineProps({
  modelValue: { type: String, default: '' },
  min: { type: String, default: '' }, // 'today' hoặc 'YYYY-MM-DD'
  max: { type: String, default: '' },
  placeholder: { type: String, default: 'Chọn ngày' },
  clearable: { type: Boolean, default: true },
  shortcuts: { type: Array, default: () => [] }, // [{ label: '2 tuần nữa', days: 14 }]
  variant: { type: String, default: 'light' },
  disabled: { type: Boolean, default: false },
  invalid: { type: Boolean, default: false },
  id: { type: String, default: undefined },
})

const emit = defineEmits(['update:modelValue'])
const field = useField(props)
const open = ref(false)

const toDate = (value) => (value === 'today' ? today(getLocalTimeZone()) : value ? parseDate(value) : undefined)
const minValue = computed(() => toDate(props.min))
const maxValue = computed(() => toDate(props.max))

const value = computed({
  get: () => (props.modelValue ? parseDate(props.modelValue) : undefined),
  set: (date) => {
    emit('update:modelValue', date ? date.toString() : '')
    if (date) open.value = false
  },
})

const label = computed(() => (value.value ? formatDate(value.value) : ''))

// Ngày chọn nhanh nằm ngoài khoảng min/max thì khoá nút.
const shortcutDate = (days) => today(getLocalTimeZone()).add({ days })
const allowed = (date) => (!minValue.value || date.compare(minValue.value) >= 0) && (!maxValue.value || date.compare(maxValue.value) <= 0)
const pick = (days) => {
  value.value = shortcutDate(days)
}
</script>

<template>
  <PopoverRoot v-model:open="open">
    <div class="relative">
      <PopoverTrigger
        :id="field.id.value"
        :disabled="disabled"
        :aria-invalid="field.invalid.value || undefined"
        :aria-describedby="field.describedBy.value"
        :class="[boxClass(variant, field.invalid.value, disabled), 'min-h-[50px] px-3.5 text-left text-base outline-none']"
      >
        <CalendarDays :class="iconClass(variant, field.invalid.value)" aria-hidden="true" />
        <span class="min-w-0 flex-1 truncate" :class="!label && (variant === 'dark' ? 'text-white/35' : 'text-[#a3a3a3]')">{{ label || placeholder }}</span>
      </PopoverTrigger>
      <Transition name="field-msg">
        <button
          v-if="clearable && value && !disabled"
          type="button"
          aria-label="Xoá ngày"
          class="absolute top-1/2 right-3 flex size-6 -translate-y-1/2 items-center justify-center rounded-full text-muted transition-colors hover:bg-ink/10 hover:text-ink"
          @click="value = undefined"
        >
          <X class="size-4" aria-hidden="true" />
        </button>
      </Transition>
    </div>

    <PopoverPortal>
      <PopoverContent align="start" :side-offset="6" :collision-padding="12" class="ui-popper z-50 border-2 border-ink bg-white p-3 text-ink shadow-[4px_4px_0_0_var(--color-ink)]">
        <CalendarRoot
          v-slot="{ weekDays, grid }"
          v-model="value"
          :locale="LOCALE"
          :week-starts-on="1"
          weekday-format="short"
          fixed-weeks
          :min-value="minValue"
          :max-value="maxValue"
          :prevent-deselect="true"
        >
          <CalendarHeader class="flex items-center justify-between gap-2 pb-2">
            <CalendarPrev :class="navClass" aria-label="Tháng trước"><ChevronLeft class="size-5" aria-hidden="true" /></CalendarPrev>
            <CalendarHeading class="sport-title text-xl first-letter:uppercase" />
            <CalendarNext :class="navClass" aria-label="Tháng sau"><ChevronRight class="size-5" aria-hidden="true" /></CalendarNext>
          </CalendarHeader>

          <CalendarGrid v-for="month in grid" :key="month.value.toString()" class="border-collapse">
            <CalendarGridHead>
              <CalendarGridRow class="grid grid-cols-7">
                <CalendarHeadCell v-for="day in weekDays" :key="day" class="flex h-8 items-center justify-center text-xs font-semibold text-muted">{{ day }}</CalendarHeadCell>
              </CalendarGridRow>
            </CalendarGridHead>
            <CalendarGridBody>
              <CalendarGridRow v-for="(week, index) in month.rows" :key="index" class="grid grid-cols-7">
                <CalendarCell v-for="day in week" :key="day.toString()" :date="day" class="p-0.5">
                  <CalendarCellTrigger :day="day" :month="month.value" :class="cellClass" />
                </CalendarCell>
              </CalendarGridRow>
            </CalendarGridBody>
          </CalendarGrid>
        </CalendarRoot>

        <div class="mt-2 flex flex-wrap gap-1.5 border-t border-line pt-2.5">
          <button
            v-for="s in [{ label: 'Hôm nay', days: 0 }, ...shortcuts]"
            :key="s.label"
            type="button"
            :disabled="!allowed(shortcutDate(s.days))"
            :class="shortcutClass"
            @click="pick(s.days)"
          >{{ s.label }}</button>
        </div>
      </PopoverContent>
    </PopoverPortal>
  </PopoverRoot>
</template>
