import { computed, inject, type ComputedRef, type InjectionKey } from 'vue'

/** FormField chia sẻ id, trạng thái lỗi cho ô nhập bên trong (TextInput, SelectInput, DatePicker...). */
export interface FieldContext {
  id: string
  describedBy: ComputedRef<string | undefined>
  invalid: ComputedRef<boolean>
}

export const fieldKey: InjectionKey<FieldContext> = Symbol('field')

/** Dùng trong ô nhập: lấy id/lỗi từ FormField bao ngoài, nếu không có thì dùng giá trị truyền thẳng. */
export function useField(props: { id?: string; invalid?: boolean }) {
  const field = inject(fieldKey, null)

  return {
    id: computed(() => props.id ?? field?.id),
    invalid: computed(() => Boolean(props.invalid || field?.invalid.value)),
    describedBy: computed(() => field?.describedBy.value),
  }
}

export type BoxVariant = 'light' | 'dark'

/**
 * Khung chung của mọi ô (input, textarea, nút mở select / lịch): viền, nền, hover, focus, lỗi.
 * Focus (hoặc đang mở dropdown: data-state=open) thì nổi lên với bóng lệch màu lime như các nút của site.
 */
export function boxClass(variant: BoxVariant, invalid: boolean, disabled = false): string[] {
  const base = [
    'group/box relative flex w-full items-center gap-2.5',
    'transition-[box-shadow,transform,border-color,background-color] duration-200 ease-(--ease-out-expo)',
  ]

  if (disabled) {
    return [...base, variant === 'dark' ? 'border border-rim bg-panel/60 text-ash' : 'border-2 border-line bg-paper text-muted', 'cursor-not-allowed']
  }

  if (variant === 'dark') {
    return [
      ...base,
      'border bg-panel text-white',
      invalid ? 'border-red-500' : 'border-rim hover:border-[#4a4a4a]',
      'focus-within:border-lime data-[state=open]:border-lime',
    ]
  }

  return [
    ...base,
    'border-2 bg-white text-ink',
    invalid ? 'border-red-600' : 'border-ink',
    'hover:shadow-[2px_2px_0_0_var(--color-ink)]',
    invalid
      ? 'focus-within:shadow-[4px_4px_0_0_rgb(220_38_38/0.35)] data-[state=open]:shadow-[4px_4px_0_0_rgb(220_38_38/0.35)]'
      : 'focus-within:shadow-[4px_4px_0_0_var(--color-lime)] data-[state=open]:shadow-[4px_4px_0_0_var(--color-lime)]',
    'focus-within:-translate-0.5 data-[state=open]:-translate-0.5',
  ]
}

/** Icon đầu ô: xám, chuyển lime/đen khi ô được focus. */
export function iconClass(variant: BoxVariant, invalid: boolean): string {
  if (invalid) {
    return 'size-[18px] flex-none text-red-500'
  }

  return variant === 'dark'
    ? 'size-[18px] flex-none text-ash transition-colors group-focus-within/box:text-lime group-data-[state=open]/box:text-lime'
    : 'size-[18px] flex-none text-muted transition-colors group-focus-within/box:text-ink group-data-[state=open]/box:text-ink'
}
