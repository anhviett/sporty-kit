import { onBeforeUnmount, reactive } from 'vue';

/**
 * Tải ảnh (File hoặc URL) thành HTMLImageElement để vẽ lên canvas, theo key.
 * images[key] có giá trị khi ảnh tải xong. Đổi ảnh khi ảnh cũ chưa tải xong thì ảnh cũ bị bỏ qua.
 * URL tạm của File được thu hồi khi đổi / bỏ ảnh và khi component bị huỷ.
 */
export function useImageLoader() {
    const images = reactive<Record<string, HTMLImageElement>>({});
    const pending: Record<string, HTMLImageElement> = {};
    const objectUrls: Record<string, string> = {};

    const release = (key: string): void => {
        if (objectUrls[key]) {
            URL.revokeObjectURL(objectUrls[key]);
            delete objectUrls[key];
        }

        delete pending[key];
        delete images[key];
    };

    const load = (key: string, source: File | string | null): void => {
        release(key);

        if (!source) {
            return;
        }

        const image = new window.Image();
        image.crossOrigin = 'anonymous';
        image.onload = () => {
            if (pending[key] === image) {
                images[key] = image;
            }
        };
        pending[key] = image;
        image.src = source instanceof File ? (objectUrls[key] = URL.createObjectURL(source)) : source;
    };

    onBeforeUnmount(() => Object.keys(objectUrls).forEach(release));

    return { images, load };
}

/** Kích thước ảnh thu vừa ô vuông `max`, giữ tỉ lệ. */
export function fitInside(image: HTMLImageElement, max: number): { width: number; height: number } {
    const ratio = Math.min(max / image.width, max / image.height);

    return { width: image.width * ratio, height: image.height * ratio };
}
