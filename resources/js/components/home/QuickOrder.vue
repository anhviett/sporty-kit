<script setup>
import { router } from '@inertiajs/vue3'
import { ArrowRight, Layers, Shirt, Users } from 'lucide-vue-next'
import { computed, reactive, watch } from 'vue'
import SelectInput from '@/components/ui/SelectInput.vue'
import { index as templatesIndex } from '@/routes/templates'

/**
 * Thanh ước tính giá nhanh: chọn môn, gói, số bộ → thấy giá/bộ ngay, rồi sang trang chọn mẫu của môn đó.
 * sports: [{ code, name, bundles: [{value,label}], tiers: { bundle: [{min, price}] } }] từ HomeController.
 */
const props = defineProps({
  sports: { type: Array, default: () => [] },
})

const form = reactive({
  sport: props.sports[0]?.code ?? '',
  bundle: props.sports[0]?.bundles[0]?.value ?? '',
  qty: 15,
})

const sport = computed(() => props.sports.find((s) => s.code === form.sport))
const tiers = computed(() => sport.value?.tiers?.[form.bundle] ?? [])
const minQty = computed(() => tiers.value[0]?.min ?? 10)

const sportOptions = computed(() => props.sports.map((s) => ({ value: s.code, label: s.name })))

// Đổi môn thì chọn lại gói đầu tiên của môn đó.
watch(() => form.sport, () => (form.bundle = sport.value?.bundles[0]?.value ?? ''))

const estimate = computed(() => {
  if (form.qty < minQty.value) {
    return { text: `Tối thiểu ${minQty.value} bộ`, warn: true }
  }
  const tier = [...tiers.value].reverse().find((t) => form.qty >= t.min)
  if (!tier?.price) {
    return { text: 'Báo giá khi chọn mẫu', warn: false }
  }
  return { text: new Intl.NumberFormat('vi-VN').format(tier.price) + 'đ/bộ', warn: false, priced: true }
})

const submit = () => router.visit(templatesIndex.url({ query: { mon: form.sport } }))
</script>

<template>
  <section id="dat-ao" class="page-wrap scroll-mt-28 pt-14 md:pt-20">
    <form
      v-reveal
      class="grid gap-px overflow-hidden border border-rim bg-rim sm:grid-cols-2 lg:grid-cols-[repeat(4,1fr)_auto]"
      @submit.prevent="submit"
    >
      <div class="group flex items-center gap-3 bg-panel px-4 py-3.5">
        <Shirt class="size-6 flex-none text-ash group-focus-within:text-lime" :stroke-width="1.75" />
        <span class="flex min-w-0 flex-1 flex-col">
          <span id="quick-sport" class="text-[11px] tracking-wider text-ash uppercase">Môn</span>
          <SelectInput v-model="form.sport" :options="sportOptions" variant="ghost" aria-labelledby="quick-sport" />
        </span>
      </div>

      <div class="group flex items-center gap-3 bg-panel px-4 py-3.5">
        <Layers class="size-6 flex-none text-ash group-focus-within:text-lime" :stroke-width="1.75" />
        <span class="flex min-w-0 flex-1 flex-col">
          <span id="quick-bundle" class="text-[11px] tracking-wider text-ash uppercase">Gói</span>
          <SelectInput v-model="form.bundle" :options="sport?.bundles ?? []" variant="ghost" aria-labelledby="quick-bundle" />
        </span>
      </div>

      <label class="group flex items-center gap-3 bg-panel px-4 py-3.5">
        <Users class="size-6 flex-none text-ash group-focus-within:text-lime" :stroke-width="1.75" />
        <span class="flex min-w-0 flex-1 flex-col">
          <span class="text-[11px] tracking-wider text-ash uppercase">Số bộ</span>
          <input v-model.number="form.qty" type="number" min="1" max="500" inputmode="numeric" class="w-full bg-transparent text-sm font-semibold text-white outline-none focus:transform-none focus:shadow-none" />
        </span>
      </label>

      <div class="flex flex-col justify-center bg-panel px-4 py-3.5">
        <span class="text-[11px] tracking-wider text-ash uppercase">Ước tính</span>
        <Transition name="swap" mode="out-in">
          <span :key="estimate.text" class="text-sm font-bold" :class="estimate.warn ? 'text-accent' : estimate.priced ? 'text-lime' : 'text-white'">{{ estimate.text }}</span>
        </Transition>
      </div>

      <button
        type="submit"
        class="group press flex h-14 items-center justify-center gap-2 bg-lime px-8 text-sm font-bold tracking-wider text-ink uppercase hover:bg-white sm:col-span-2 lg:col-span-1 lg:h-auto"
      >
        Xem mẫu
        <ArrowRight class="size-4 transition-transform duration-200 group-hover:translate-x-1" />
      </button>
    </form>
  </section>
</template>
