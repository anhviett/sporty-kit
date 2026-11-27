import type { Directive } from 'vue';

/**
 * v-reveal: phần tử hiện dần (mờ + trượt lên) khi cuộn tới.
 * Giá trị là thứ tự để trễ lần lượt: v-reveal="2" trễ 2 × 80ms.
 * Kiểu dáng nằm ở [data-reveal] trong app.css.
 */
const observer =
    typeof window !== 'undefined' && 'IntersectionObserver' in window
        ? new IntersectionObserver(
              (entries) => {
                  for (const entry of entries) {
                      if (entry.isIntersecting) {
                          entry.target.classList.add('is-visible');
                          observer?.unobserve(entry.target);
                      }
                  }
              },
              { rootMargin: '0px 0px -8% 0px', threshold: 0.12 },
          )
        : null;

export const reveal: Directive<HTMLElement, number | undefined> = {
    mounted(el, binding) {
        el.dataset.reveal = '';

        if (binding.value) {
            el.style.setProperty('--i', String(binding.value));
        }

        if (observer) {
            observer.observe(el);
        } else {
            el.classList.add('is-visible');
        }
    },
    unmounted(el) {
        observer?.unobserve(el);
    },
};
