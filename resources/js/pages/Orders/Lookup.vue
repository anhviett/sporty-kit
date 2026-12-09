<script setup>
import { useForm, usePage } from '@inertiajs/vue3'
import AppShell from '@/components/AppShell.vue'
import PageHeader from '@/components/PageHeader.vue'
import SiteHeader from '@/components/site/SiteHeader.vue'
import StickyBar from '@/components/StickyBar.vue'
import FormField from '@/components/ui/FormField.vue'
import TextInput from '@/components/ui/TextInput.vue'
import Button from '@/components/ui/Button.vue'
import { clearErrorsOnChange, pattern, validate } from '@/lib/form'
import { Hash, MailCheck, Phone } from 'lucide-vue-next'
import { home } from '@/routes'
import { store as lookupStore } from '@/routes/orders/lookup'

// Đội trưởng mất link /q (OrderLookupController): nhập cả hai thì mở ngay trang quản lý,
// chỉ nhập số điện thoại hoặc mã đơn thì shop gửi link về email đã để lại lúc đặt.
defineProps({ sentTo: { type: String, default: null } })

const zaloUrl = usePage().props.zaloUrl

const form = useForm({ phone: '', code: '' })

clearErrorsOnChange(form)

const submit = () => {
  if (!form.phone.trim() && !form.code.trim()) {
    form.setError('phone', 'Nhập số điện thoại hoặc mã đơn, một trong hai là đủ.')
    return
  }

  const ok = validate(form, {
    phone: form.phone.trim() ? [pattern(/^(0|\+84)[0-9 .]{8,12}$/, 'Số điện thoại chưa đúng, ví dụ 0901 234 567.')] : [],
    code: form.code.trim() ? [pattern(/\d/, 'Mã đơn có chữ số, ví dụ DH0012.')] : [],
  })

  if (ok) form.submit(lookupStore())
}
</script>

<template>
  <AppShell>
    <SiteHeader />
    <PageHeader bare title="Tìm lại đơn" :back-href="home.url()" />

    <form class="flex flex-1 flex-col" novalidate @submit.prevent="submit">
      <div class="mx-auto w-full max-w-3xl md:px-8 md:pt-6">
        <p class="stagger mx-5 mt-4 text-sm leading-relaxed text-[#d4d4d4] md:mx-0 md:mt-0">
          Mất link quản lý đơn? Nhập <span class="font-bold text-white">số điện thoại lúc đặt hoặc mã đơn</span>, một trong hai là đủ.
          Nhập cả hai thì mở được trang ngay; chỉ nhập một thì shop gửi link về email bạn để lại lúc đặt.
        </p>

        <div v-if="sentTo" role="status" class="stagger mx-5 mt-4 flex gap-3 border-2 border-lime bg-ink p-4 text-sm leading-relaxed text-white md:mx-0">
          <MailCheck class="size-5 shrink-0 text-lime" aria-hidden="true" />
          <p>
            Đã gửi link quản lý đơn tới <span class="font-bold text-lime">{{ sentTo }}</span>. Mở hộp thư (cả mục Spam/Quảng cáo) trong vài phút tới.
          </p>
        </div>

        <div class="grid gap-4 p-5 md:grid-cols-2 md:gap-x-5 md:px-0 md:py-6">
          <FormField dark label="Số điện thoại lúc đặt" hint="Không nhớ? Bỏ trống, chỉ nhập mã đơn." :error="form.errors.phone" data-field="phone" class="stagger" style="--i: 1">
            <TextInput v-model="form.phone" :icon="Phone" type="tel" inputmode="tel" placeholder="09xx xxx xxx" clearable autocomplete="tel" />
          </FormField>
          <FormField dark label="Mã đơn" hint="Không nhớ? Bỏ trống, chỉ nhập số điện thoại." :error="form.errors.code" data-field="code" class="stagger" style="--i: 2">
            <TextInput v-model="form.code" :icon="Hash" placeholder="Ví dụ: DH0012" maxlength="20" clearable autocapitalize="characters" autocomplete="off" />
          </FormField>
        </div>

        <div class="stagger mx-5 bg-ink p-4 text-[13px] leading-relaxed text-ash md:mx-0" style="--i: 3">
          <span class="font-bold text-white">Mã đơn ở đâu?</span>
          Là nội dung chuyển khoản tiền cọc (bắt đầu bằng DH), có trong lịch sử chuyển khoản của bạn. Lúc đặt không để lại email thì
          cần nhập cả hai, hoặc <a :href="zaloUrl" class="font-bold text-lime underline">nhắn shop qua Zalo</a> để lấy lại link.
        </div>
      </div>

      <div class="md:h-10" />

      <StickyBar>
        <Button type="submit" size="lg" :loading="form.processing" class="text-[22px]">
          {{ form.processing ? 'Đang tìm…' : 'Mở trang quản lý đơn →' }}
        </Button>
      </StickyBar>
    </form>
  </AppShell>
</template>
