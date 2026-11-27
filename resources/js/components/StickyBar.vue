<template>
  <!-- Thanh đen (cùng tông với SiteFooter) dính đáy màn hình, chứa nút chính. Trên tablet/PC nội dung thu gọn ở giữa. -->
  <div class="sticky bottom-0 z-10 mt-auto border-t border-rim bg-black/90 px-5 backdrop-blur-md py-3.5 [view-transition-name:sticky-bar] md:py-4">
    <div class="mx-auto flex w-full max-w-xl flex-col gap-1.5">
      <slot />
    </div>
  </div>
</template>
