<script setup>
import { computed, useAttrs } from 'vue'
import { Link } from '@inertiajs/vue3'
import Spinner from '@/components/Spinner.vue'
import { cn } from '@/lib/utils'

/**
 * Nút chung của dự án. Có href thì render <Link> của Inertia, không thì <button>.
 * variant:
 *  - 'lime'         nền xanh, chữ đen (nút chính)
 *  - 'ink'          nền đen, chữ xanh
 *  - 'outline'      viền đen (dùng trên nền trắng)
 *  - 'outline-lime' viền xanh, chữ xanh (dùng trên nền đen)
 *  - 'danger'       viền đỏ
 *  - 'red'          nền đỏ, chữ trắng (xác nhận xoá)
 *  - 'ghost'        không nền, chữ trắng, hover xanh (nút icon trên nền đen)
 *  - 'tab'          chọn tab: active nền xanh cắt góc; không active nền trắng viền đen (dark: viền xám chữ trắng)
 *  - 'choice'       ô chọn (size, gói, chất vải): viền đen; active nền xanh đổ bóng
 *  - 'chip'         nút lọc nhỏ trên nền đen: active nền xanh; không active viền xám
 * size: 'sm' 36px | 'md' 44px | 'tab' 46px | 'lg' 54px cắt vát full width | 'icon' vuông 40px.
 * plain: dùng font thường thay vì font tiêu đề (sport-title). Size 'sm' và 'icon' luôn plain.
 * loading: hiện vòng quay và khoá nút.
 */
defineOptions({ inheritAttrs: false })

const props = defineProps({
  variant: { type: String, default: 'lime' },
  size: { type: String, default: 'md' },
  href: { type: String, default: '' },
  type: { type: String, default: 'button' },
  active: { type: Boolean, default: false },
  dark: { type: Boolean, default: false },
  plain: { type: Boolean, default: false },
  loading: { type: Boolean, default: false },
  disabled: { type: Boolean, default: false },
})

const attrs = useAttrs()

const sizes = {
  sm: 'min-h-9 px-3.5 text-[13px] whitespace-nowrap',
  md: 'min-h-11 px-4 text-lg',
  tab: 'min-h-[46px] px-4 text-xl',
  lg: 'cut-r min-h-[54px] w-full text-2xl',
  icon: 'size-10',
}

const variantClass = (variant, active, dark) => {
  switch (variant) {
    case 'ink':
      return 'bg-ink text-lime hover:bg-[#2a2a2a]'
    case 'outline':
      return 'border-2 border-ink hover:bg-paper'
    case 'outline-lime':
      return 'border-2 border-lime text-lime hover:bg-lime/10'
    case 'danger':
      return 'border-2 border-red-600 text-red-700 hover:bg-red-50'
    case 'red':
      return 'bg-red-600 text-white hover:bg-red-700'
    case 'ghost':
      return 'text-white hover:text-lime'
    case 'tab':
      if (active) {
        return 'cut-tab bg-lime text-ink'
      }
      return dark ? 'border-2 border-ash text-white hover:border-white' : 'border-2 border-ink bg-white hover:bg-paper'
    case 'choice':
      return active ? 'border-2 border-ink bg-lime font-bold shadow-[3px_3px_0_0_var(--color-ink)]' : 'border-2 border-ink bg-white hover:bg-paper'
    case 'chip':
      return active ? 'border-[1.5px] border-lime bg-lime font-bold text-ink' : 'border-[1.5px] border-ash text-white hover:border-white'
    default:
      return 'bg-lime text-ink'
  }
}

const classes = computed(() =>
  cn(
    'press inline-flex items-center justify-center gap-3 disabled:opacity-60 cursor-pointer',
    !props.plain && !['sm', 'icon'].includes(props.size) && 'sport-title',
    sizes[props.size] ?? sizes.md,
    variantClass(props.variant, props.active, props.dark),
    attrs.class,
  ),
)

const rest = computed(() => {
  const { class: _class, ...others } = attrs
  return others
})
</script>

<template>
  <Link v-if="href" v-bind="rest" :href="href" :class="classes">
    <slot />
  </Link>
  <button v-else v-bind="rest" :type="type" :disabled="disabled || loading" :class="classes">
    <Spinner v-if="loading" />
    <slot />
  </button>
</template>
