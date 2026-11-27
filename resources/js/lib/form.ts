import { watch } from 'vue'

interface ClearableForm {
  errors: Record<string, string | undefined>
  clearErrors: (...fields: string[]) => unknown
  data: () => Record<string, unknown>
}

/**
 * Lỗi của một ô tự mất ngay khi người dùng sửa ô đó (thay vì chờ gửi lại form).
 * Dùng sau useForm: clearErrorsOnChange(form)
 */
export function clearErrorsOnChange(form: ClearableForm): void {
  for (const key of Object.keys(form.data())) {
    watch(
      () => (form as unknown as Record<string, unknown>)[key],
      () => {
        if (form.errors[key]) {
          form.clearErrors(key)
        }
      },
      { deep: true },
    )
  }
}

/** Một luật: trả về câu báo lỗi, hoặc null khi hợp lệ. */
export type Rule = (value: unknown) => string | null

const asText = (value: unknown): string => (typeof value === 'string' || typeof value === 'number' ? String(value) : '')

const isBlank = (value: unknown): boolean => asText(value).trim() === '' && !(value instanceof File)

export const required =
  (message: string): Rule =>
  (value) =>
    isBlank(value) ? message : null

export const pattern =
  (regex: RegExp, message: string): Rule =>
  (value) =>
    !isBlank(value) && !regex.test(asText(value).trim()) ? message : null

export const between =
  (min: number, max: number, message: string): Rule =>
  (value) =>
    !isBlank(value) && (Number.isNaN(Number(value)) || Number(value) < min || Number(value) > max) ? message : null

/**
 * Kiểm tra nhanh trên trình duyệt trước khi gửi (server vẫn kiểm tra lại đầy đủ).
 * Ô sai được gắn lỗi ngay và focus vào ô đầu tiên bị lỗi. Trả về true khi mọi ô hợp lệ.
 */
export function validate(form: ClearableForm & { setError: (field: string, message: string) => unknown }, rules: Record<string, Rule[]>): boolean {
  let firstInvalid: string | null = null

  for (const [field, fieldRules] of Object.entries(rules)) {
    const value = (form as unknown as Record<string, unknown>)[field]
    const message = fieldRules.map((rule) => rule(value)).find((result) => result !== null)

    if (message) {
      form.setError(field, message)
      firstInvalid ??= field
    }
  }

  if (firstInvalid && typeof document !== 'undefined') {
    document.querySelector<HTMLElement>(`[data-field="${firstInvalid}"] input, [data-field="${firstInvalid}"] button, [data-field="${firstInvalid}"] textarea`)?.focus()
  }

  return firstInvalid === null
}
