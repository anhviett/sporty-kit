<script setup>
import { Link, useForm } from '@inertiajs/vue3'
import AppShell from '@/components/AppShell.vue'
import JerseyIcon from '@/components/JerseyIcon.vue'
import PageHeader from '@/components/PageHeader.vue'
import SiteHeader from '@/components/site/SiteHeader.vue'
import StickyBar from '@/components/StickyBar.vue'
import DatePicker from '@/components/ui/DatePicker.vue'
import FormField from '@/components/ui/FormField.vue'
import TextInput from '@/components/ui/TextInput.vue'
import Button from '@/components/ui/Button.vue'
import { clearErrorsOnChange, pattern, required, validate } from '@/lib/form'
import { Mail, Phone, Shield, User } from 'lucide-vue-next'
import { design } from '@/routes'
import { show as templateShow } from '@/routes/templates'
import { store } from '@/routes/orders'
import { index as templatesIndex } from '@/routes/templates'

// selection: mẫu, gói, vải, số lượng chọn ở trang chi tiết mẫu (OrderController@create).
// null khi vào thẳng /dat-hang mà chưa chọn mẫu.
const props = defineProps({
  selection: {
    type: Object,
    default: () => ({
      id: 1,
      name: 'Mẫu 01 · Sọc dọc',
      detail: 'Áo + quần · 15 bộ · tạm tính [tổng]',
      color: '#97FB57',
      bundle: 'shirt_shorts',
      fabricId: null,
      quantity: 15,
    }),
  },
})

const form = useForm({
  template_id: props.selection?.id ?? null,
  bundle: props.selection?.bundle ?? '',
  fabric_id: props.selection?.fabricId ?? null,
  quantity: props.selection?.quantity ?? 10,
  team: '',
  captain: '',
  phone: '',
  email: '',
  due_date: '',
  logo: null,
})

clearErrorsOnChange(form)

// Kiểm tra nhanh trước khi gửi; StoreOrderRequest vẫn kiểm tra lại đầy đủ.
const rules = {
  team: [required('Nhập tên đội.')],
  captain: [required('Nhập tên đội trưởng.')],
  phone: [required('Nhập số điện thoại để shop liên hệ qua Zalo.'), pattern(/^(0|\+84)[0-9 .]{8,12}$/, 'Số điện thoại chưa đúng, ví dụ 0901 234 567.')],
  email: [pattern(/^[^\s@]+@[^\s@]+\.[^\s@]+$/, 'Email chưa đúng, ví dụ ten@gmail.com.')],
}

// Gửi tới OrderController@store, server chuyển hướng sang orders.roster.
const submit = () => {
  if (validate(form, rules)) form.submit(store(), { forceFormData: true })
}
</script>

<template>
  <AppShell>
    <SiteHeader />
    <PageHeader bare title="Tạo đơn" :back-href="selection ? templateShow.url(selection.id) : templatesIndex.url()" step="Bước 1/3" :progress="1" />

    <form class="flex flex-1 flex-col" novalidate @submit.prevent="submit">
      <div class="mx-auto w-full max-w-3xl md:px-8 md:pt-6">
        <!-- Mẫu đã chọn -->
        <div v-if="selection" class="stagger mx-5 mt-4 flex items-center gap-3 border-2 border-ink bg-white p-3 md:mx-0 md:mt-0 md:p-4">
          <div class="flex size-14 flex-none items-center justify-center bg-ink md:size-16">
            <JerseyIcon :size="40" :color="selection.color" />
          </div>
          <div class="flex-1">
            <div class="sport-title text-xl md:text-2xl">{{ selection.name }}</div>
            <div class="mt-0.5 text-[13px] text-muted">{{ selection.detail }}</div>
          </div>
          <Link :href="templateShow.url(selection.id)" class="flex min-h-11 items-center text-[13px] font-bold underline">Đổi</Link>
        </div>
        <Link v-else :href="templatesIndex.url()" class="lift stagger mx-5 mt-4 flex items-center justify-between gap-3 border-2 border-dashed border-ink bg-white p-4 md:mx-0 md:mt-0">
          <span class="sport-title text-xl">Chưa chọn mẫu áo</span>
          <span class="text-[13px] font-bold underline">Chọn mẫu →</span>
        </Link>
        <p v-if="form.errors.template_id || form.errors.bundle || form.errors.quantity" class="mx-5 mt-2 text-sm font-semibold text-red-400 md:mx-0">
          {{ form.errors.template_id || form.errors.bundle || form.errors.quantity }}
        </p>

        <div class="grid gap-4 p-5 md:grid-cols-2 md:gap-x-5 md:gap-y-5 md:px-0 md:py-6">
          <FormField dark label="Tên đội" :error="form.errors.team" data-field="team" class="stagger" style="--i: 1">
            <TextInput v-model="form.team" :icon="Shield" placeholder="Ví dụ: FC [tên đội]" maxlength="100" clearable autocomplete="organization" />
          </FormField>
          <FormField dark label="Tên đội trưởng" :error="form.errors.captain" data-field="captain" class="stagger" style="--i: 2">
            <TextInput v-model="form.captain" :icon="User" placeholder="Họ tên" maxlength="100" clearable autocomplete="name" />
          </FormField>
          <FormField dark label="Số điện thoại (có Zalo)" :error="form.errors.phone" data-field="phone" class="stagger" style="--i: 3">
            <TextInput v-model="form.phone" :icon="Phone" type="tel" inputmode="tel" placeholder="09xx xxx xxx" clearable autocomplete="tel" />
          </FormField>
          <FormField dark label="Email nhận thông báo" optional hint="Shop gửi email mỗi khi đơn đổi trạng thái: đã cọc, đang may, đang giao…" :error="form.errors.email" data-field="email" class="stagger" style="--i: 4">
            <TextInput v-model="form.email" :icon="Mail" type="email" inputmode="email" placeholder="ten@gmail.com" maxlength="255" clearable autocomplete="email" />
          </FormField>
          <FormField dark label="Cần nhận áo trước ngày" optional :error="form.errors.due_date" data-field="due_date" class="stagger" style="--i: 5">
            <DatePicker v-model="form.due_date" min="today" placeholder="Chọn ngày" :shortcuts="[{ label: '2 tuần nữa', days: 14 }, { label: '1 tháng nữa', days: 30 }]" />
          </FormField>

          <label class="stagger flex cursor-pointer items-center gap-3 border-2 border-dashed border-ink bg-white p-3.5 hover:border-solid hover:bg-lime/20 md:col-span-2 md:p-5" style="--i: 6">
            <svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="#121212" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M12 16V4M7 9l5-5 5 5M4 20h16" />
            </svg>
            <span class="text-sm leading-snug">
              <span class="font-bold">{{ form.logo ? form.logo.name : 'Tải logo đội' }}</span><br />
              <span class="text-muted">Ưu tiên file vector hoặc ảnh lớn, tối đa 10MB</span>
            </span>
            <input type="file" accept="image/*,.svg,.pdf,.ai" class="sr-only" @change="form.logo = $event.target.files[0] ?? null" />
          </label>
          <p v-if="form.errors.logo" class="-mt-2 text-sm font-semibold text-red-400 md:col-span-2">{{ form.errors.logo }}</p>
          <p class="-mt-2 text-[13px] text-ash md:col-span-2">
            Muốn tự chỉnh áo trước khi đặt?
            <Link :href="design.url()" class="font-bold text-lime underline">Tự thiết kế áo →</Link>
          </p>
        </div>
      </div>

      <StickyBar>
        <Button type="submit" size="lg" :loading="form.processing" class="text-[22px]">
          {{ form.processing ? 'Đang tạo đơn…' : 'Tiếp tục: thêm danh sách đội →' }}
        </Button>
        <p class="text-center text-[13px] text-ash">Không cần tạo tài khoản. Bạn nhận một đường link để theo dõi đơn.</p>
      </StickyBar>
    </form>
  </AppShell>
</template>
