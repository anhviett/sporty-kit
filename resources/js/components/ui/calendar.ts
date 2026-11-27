import { DateFormatter, getLocalTimeZone, type DateValue } from '@internationalized/date'

/** Lịch dùng tiếng Việt: "tháng 12 năm 2026", "Th 2 … CN". */
export const LOCALE = 'vi-VN'

const formatter = new DateFormatter(LOCALE, { weekday: 'short', day: '2-digit', month: '2-digit', year: 'numeric' })

/** "T7, 12/12/2026" để hiện trong ô đã chọn. */
export function formatDate(date: DateValue): string {
  return formatter.format(date.toDate(getLocalTimeZone()))
}

/** Nút tháng trước / tháng sau. */
export const navClass =
  'flex size-9 items-center justify-center text-ink outline-none transition-colors hover:bg-paper focus-visible:bg-lime/40 data-disabled:cursor-not-allowed data-disabled:opacity-30 data-disabled:hover:bg-transparent'

/** Ô ngày: hôm nay có chấm dưới số, ngày đã chọn nền đen chữ lime, ngày bị khoá mờ và gạch. */
export const cellClass = [
  'relative flex size-10 items-center justify-center text-sm font-semibold outline-none select-none',
  'cursor-pointer transition-[background-color,color,transform] duration-150 ease-(--ease-out-expo)',
  'hover:bg-paper focus-visible:bg-lime/40 active:scale-95',
  'data-outside-view:text-[#b3b3b3]',
  'data-today:after:absolute data-today:after:bottom-1.5 data-today:after:size-1 data-today:after:rounded-full data-today:after:bg-ink',
  'data-disabled:cursor-not-allowed data-disabled:text-[#c8c8c8] data-disabled:hover:bg-transparent',
  'data-selected:bg-ink data-selected:text-lime data-selected:hover:bg-ink data-selected:after:bg-lime',
].join(' ')

/** Ô ngày của lịch chọn khoảng: giữa khoảng nền lime nhạt, hai đầu nền đen. */
export const rangeCellClass = [
  cellClass,
  'data-highlighted:bg-lime/25',
  'data-selected:bg-lime/35 data-selected:text-ink data-selected:hover:bg-lime/50',
  'data-selection-start:bg-ink data-selection-start:text-lime data-selection-start:hover:bg-ink',
  'data-selection-end:bg-ink data-selection-end:text-lime data-selection-end:hover:bg-ink',
].join(' ')

/** Nút chọn nhanh dưới lịch ("Hôm nay", "2 tuần nữa"). */
export const shortcutClass = 'press border border-ink px-2.5 py-1 text-[13px] font-semibold transition-colors hover:bg-lime disabled:border-line disabled:text-[#b3b3b3] disabled:hover:bg-transparent'
