<script setup>
import { computed, ref } from 'vue'
import { PopoverContent, PopoverPortal, PopoverRoot, PopoverTrigger, RangeCalendarCell, RangeCalendarCellTrigger, RangeCalendarGrid, RangeCalendarGridBody, RangeCalendarGridHead, RangeCalendarGridRow, RangeCalendarHeadCell, RangeCalendarHeader, RangeCalendarHeading, RangeCalendarNext, RangeCalendarPrev, RangeCalendarRoot } from 'reka-ui'
import { getLocalTimeZone, parseDate, today } from '@internationalized/date'
import { CalendarRange, ChevronLeft, ChevronRight, X } from 'lucide-vue-next'
import { boxClass, iconClass, useField } from './field'
import { formatDate, LOCALE, navClass, rangeCellClass } from './calendar'

// Chọn khoảng ngày: bấm ngày bắt đầu rồi ngày kết thúc, rê chuột thấy trước khoảng sẽ chọn. Hiện 2 tháng trên PC.
// v-model là { start: 'YYYY-MM-DD', end: 'YYYY-MM-DD' } (chuỗi rỗng khi chưa chọn).
const props = defineProps({
  modelValue: { type: Object, default: () => ({ start: '', end: '' }) },
  min: { type: String, default: '' },
  max: { type: String, default: '' },
  placeholder: { type: String, default: 'Từ ngày – đến ngày' },
  clearable: { type: Boolean, default: true },
  months: { type: Number, default: 2 },
  variant: { type: String, default: 'light' },
  disabled: { type: Boolean, default: false },
  invalid: { type: Boolean, default: false },
  id: { type: String, default: undefined },
})

const emit = defineEmits(['update:modelValue'])
const field = useField(props)
const open = ref(false)

const toDate = (value) => (value === 'today' ? today(getLocalTimeZone()) : value ? parseDate(value) : undefined)

const value = computed({
  get: () => ({ start: toDate(props.modelValue?.start), end: toDate(props.modelValue?.end) }),
  set: (range) => {
    emit('update:modelValue', { start: range?.start?.toString() ?? '', end: range?.end?.toString() ?? '' })
    if (range?.start && range?.end) open.value = false
  },
})

const label = computed(() => {
  const { start, end } = value.value
  return start ? `${formatDate(start)} – ${end ? formatDate(end) : '…'}` : ''
})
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
        <CalendarRange :class="iconClass(variant, field.invalid.value)" aria-hidden="true" />
        <span class="min-w-0 flex-1 truncate" :class="!label && (variant === 'dark' ? 'text-white/35' : 'text-[#a3a3a3]')">{{ label || placeholder }}</span>
      </PopoverTrigger>
      <Transition name="field-msg">
        <button
          v-if="clearable && value.start && !disabled"
          type="button"
          aria-label="Xoá khoảng ngày"
          class="absolute top-1/2 right-3 flex size-6 -translate-y-1/2 items-center justify-center rounded-full text-muted transition-colors hover:bg-ink/10 hover:text-ink"
          @click="value = { start: undefined, end: undefined }"
        >
          <X class="size-4" aria-hidden="true" />
        </button>
      </Transition>
    </div>

    <PopoverPortal>
      <PopoverContent align="start" :side-offset="6" :collision-padding="12" class="ui-popper z-50 border-2 border-ink bg-white p-3 text-ink shadow-[4px_4px_0_0_var(--color-ink)]">
        <RangeCalendarRoot
          v-slot="{ weekDays, grid }"
          v-model="value"
          :locale="LOCALE"
          :week-starts-on="1"
          weekday-format="short"
          fixed-weeks
          :number-of-months="months"
          :min-value="toDate(min)"
          :max-value="toDate(max)"
        >
          <RangeCalendarHeader class="flex items-center justify-between gap-2 pb-2">
            <RangeCalendarPrev :class="navClass" aria-label="Tháng trước"><ChevronLeft class="size-5" aria-hidden="true" /></RangeCalendarPrev>
            <RangeCalendarHeading class="sport-title text-xl first-letter:uppercase" />
            <RangeCalendarNext :class="navClass" aria-label="Tháng sau"><ChevronRight class="size-5" aria-hidden="true" /></RangeCalendarNext>
          </RangeCalendarHeader>

          <div class="flex flex-col gap-4 sm:flex-row">
            <RangeCalendarGrid v-for="month in grid" :key="month.value.toString()" class="border-collapse">
              <RangeCalendarGridHead>
                <RangeCalendarGridRow class="grid grid-cols-7">
                  <RangeCalendarHeadCell v-for="day in weekDays" :key="day" class="flex h-8 items-center justify-center text-xs font-semibold text-muted">{{ day }}</RangeCalendarHeadCell>
                </RangeCalendarGridRow>
              </RangeCalendarGridHead>
              <RangeCalendarGridBody>
                <RangeCalendarGridRow v-for="(week, index) in month.rows" :key="index" class="grid grid-cols-7">
                  <RangeCalendarCell v-for="day in week" :key="day.toString()" :date="day" class="p-0.5">
                    <RangeCalendarCellTrigger :day="day" :month="month.value" :class="rangeCellClass" />
                  </RangeCalendarCell>
                </RangeCalendarGridRow>
              </RangeCalendarGridBody>
            </RangeCalendarGrid>
          </div>
        </RangeCalendarRoot>
      </PopoverContent>
    </PopoverPortal>
  </PopoverRoot>
</template>
