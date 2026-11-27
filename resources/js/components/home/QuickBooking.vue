<script setup>
// CHƯA DÙNG: phần "Tìm sân" giữ lại cho giai đoạn sau (đặt sân / bán lẻ), hiện không có trên trang chủ.
import { usePage } from '@inertiajs/vue3'
import { CalendarDays, ChevronDown, Clock, LandPlot, MapPin, Search } from 'lucide-vue-next'
import { reactive, ref } from 'vue'

/**
 * Thanh tìm sân nhanh: địa điểm, ngày, giờ, loại sân.
 * TODO: khi có backend sân bóng, submit GET tới trang danh sách sân với các tham số này.
 * Hiện tại chỉ báo "sắp ra mắt" và mời chat Zalo để giữ sân.
 */
const page = usePage()

const today = new Date().toISOString().slice(0, 10)
const form = reactive({ area: 'Quận 7', date: today, time: '19:00', type: '5' })

const fields = [
  { key: 'area', label: 'Địa điểm', icon: MapPin, options: ['Quận 1', 'Quận 7', 'Bình Thạnh', 'Thủ Đức', 'Gò Vấp', 'Tân Bình'] },
  { key: 'date', label: 'Ngày', icon: CalendarDays, input: 'date' },
  { key: 'time', label: 'Giờ', icon: Clock, options: ['06:00', '08:00', '16:00', '17:30', '19:00', '20:30', '22:00'] },
  { key: 'type', label: 'Loại sân', icon: LandPlot, options: [{ value: '5', label: 'Sân 5 người' }, { value: '7', label: 'Sân 7 người' }, { value: '11', label: 'Sân 11 người' }] },
]

const submitted = ref(false)
</script>

<template>
  <section id="dat-san" class="page-wrap relative z-10 -mt-20 scroll-mt-24">
    <form
      v-reveal
      class="grid gap-1 rounded-2xl bg-surface p-3 shadow-[0_20px_50px_-12px_rgb(17_24_39/0.25)] ring-1 ring-edge sm:grid-cols-2 lg:grid-cols-[repeat(4,1fr)_auto] lg:items-center lg:p-4"
      @submit.prevent="submitted = true"
    >
      <label
        v-for="(f, i) in fields"
        :key="f.key"
        class="group flex items-center gap-3 rounded-xl px-3 py-2.5 hover:bg-canvas lg:rounded-none lg:border-edge lg:py-1.5 lg:hover:bg-transparent"
        :class="{ 'lg:border-l': i > 0 }"
      >
        <component :is="f.icon" class="size-6 flex-none text-dark transition-colors group-focus-within:text-primary" :stroke-width="1.75" />
        <span class="flex min-w-0 flex-1 flex-col">
          <span class="text-xs text-subtle">{{ f.label }}</span>
          <input
            v-if="f.input === 'date'"
            v-model="form[f.key]"
            type="date"
            :min="today"
            class="w-full bg-transparent text-sm font-semibold text-dark outline-none focus:transform-none focus:shadow-none"
          />
          <span v-else class="relative flex items-center">
            <select v-model="form[f.key]" class="w-full cursor-pointer appearance-none bg-transparent pr-5 text-sm font-semibold text-dark outline-none">
              <option v-for="o in f.options" :key="o.value ?? o" :value="o.value ?? o">{{ o.label ?? o }}</option>
            </select>
            <ChevronDown class="pointer-events-none absolute right-0 size-4 text-subtle" />
          </span>
        </span>
      </label>

      <button
        type="submit"
        class="press mt-2 flex h-12 items-center justify-center gap-2 rounded-xl bg-primary px-8 font-semibold text-white shadow-lg shadow-primary/30 hover:bg-primary-hover sm:col-span-2 lg:col-span-1 lg:mt-0 lg:ml-3 lg:rounded-full"
      >
        <Search class="size-5" />
        Tìm sân
      </button>
    </form>

    <Transition name="drop">
      <p v-if="submitted" class="mt-3 rounded-xl bg-dark px-4 py-3 text-sm text-white/90" role="status">
        Đặt sân trực tuyến sắp ra mắt. Cần giữ sân {{ fields[3].options.find((o) => o.value === form.type)?.label.toLowerCase() }} lúc {{ form.time }}?
        <a :href="page.props.zaloUrl" class="font-semibold text-primary underline-offset-4 hover:underline">Nhắn Zalo cho shop →</a>
      </p>
    </Transition>
  </section>
</template>
