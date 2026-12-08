<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { Image as VImage, Layer as VLayer, Path as VPath, Stage as VStage, Text as VText, Transformer as VTransformer } from 'vue-konva'
import LayerToolbar from '@/components/design/LayerToolbar.vue'
import { inkOn, swatch } from '@/lib/colors'
import { fitInside, useImageLoader } from '@/lib/image-loader'

/**
 * Trình chỉnh sửa áo (vue-konva), sửa trực tiếp trên áo:
 * - bấm chọn chữ / hình để kéo, phóng, xoay; LayerToolbar hiện ngay trên lớp đang chọn (màu chữ, sửa chữ, xoá);
 * - bấm đúp (chạm đúp trên điện thoại) vào chữ để gõ lại ngay trên áo: Enter lưu, Esc huỷ;
 * - phím Delete / Backspace xoá lớp đang chọn.
 * background: ảnh áo khách tải lên (File hoặc URL). Không có thì vẽ áo phẳng theo màu `color`.
 * v-model:items: các lớp đặt lên áo:
 *     { id, type: 'text', text, fill, fontSize, x, y, rotation, scaleX, scaleY }
 *     { id, type: 'image', src: File | URL, x, y, rotation, scaleX, scaleY }
 * Toạ độ tính trên khung 400×400 rồi phóng theo `size`, nên đổi kích thước không lệch vị trí.
 * Gọi qua ref: addText(text, options), addImage(file), exportImage(name) → File PNG.
 */
const props = defineProps({
  background: { type: [File, String], default: null },
  color: { type: String, default: 'green' }, // tên nhóm màu ("green") hoặc mã hex, dùng khi chưa có ảnh áo
  size: { type: Number, default: 360 },
})

const items = defineModel('items', { type: Array, default: () => [] })
const selected = defineModel('selected', { type: String, default: null })

const BOARD = 400 // cạnh khung vẽ gốc
const LOGO_MAX = 100 // logo mới rộng tối đa 1/4 khung
const MIN_LAYER = 16 // không cho thu nhỏ lớp tới mức mất hẳn
const TEXT_WIDTH = 300
const FONT_FAMILY = 'Barlow Condensed, sans-serif'
const JERSEY_PATH = 'M30 10 L10 24 L20 42 L28 38 L28 90 L72 90 L72 38 L80 42 L90 24 L70 10 Q50 24 30 10 Z'

const TRANSFORMER_CONFIG = {
  keepRatio: true,
  enabledAnchors: ['top-left', 'top-right', 'bottom-left', 'bottom-right'],
  anchorFill: '#97FB57',
  anchorStroke: '#121212',
  borderStroke: '#121212',
  borderDash: [4, 4],
  boundBoxFunc: (oldBox, newBox) => (Math.abs(newBox.width) < MIN_LAYER || Math.abs(newBox.height) < MIN_LAYER ? oldBox : newBox),
}

const stage = ref(null)
const transformer = ref(null)
const textarea = ref(null)

const scale = computed(() => props.size / BOARD)
const stageConfig = computed(() => ({ width: props.size, height: props.size, scaleX: scale.value, scaleY: scale.value }))

// --- Ảnh: nền áo (key 'background') và các lớp ảnh (key = id lớp) ---

const { images, load } = useImageLoader()

watch(() => props.background, (source) => load('background', source), { immediate: true })

watch(
  () => items.value.filter((item) => item.type === 'image').map((item) => item.id),
  (ids, oldIds = []) => {
    ids.filter((id) => !oldIds.includes(id)).forEach((id) => load(id, items.value.find((item) => item.id === id).src))
    oldIds.filter((id) => !ids.includes(id)).forEach((id) => load(id, null))
  },
  { immediate: true },
)

/** Ảnh áo vừa khít khung, nằm giữa; chưa có ảnh thì vẽ áo phẳng. */
const backgroundConfig = computed(() => {
  const image = images.background
  if (!image) return null
  const { width, height } = fitInside(image, BOARD)
  return { image, width, height, x: (BOARD - width) / 2, y: (BOARD - height) / 2, listening: false }
})

const jerseyConfig = computed(() => ({ data: JERSEY_PATH, fill: swatch(props.color), scaleX: BOARD / 100, scaleY: BOARD / 100 }))

// --- Các lớp trên áo ---

const editing = ref(null) // chữ đang gõ trên áo: { id, value, style }
const isDragging = ref(false) // đang kéo / chỉnh thì ẩn thanh công cụ

/** Cấu hình Konva cho từng lớp. Lớp ảnh chưa tải xong thì chưa vẽ. */
const layers = computed(() =>
  items.value.flatMap((item) => {
    const base = {
      id: item.id,
      x: item.x,
      y: item.y,
      rotation: item.rotation ?? 0,
      scaleX: item.scaleX ?? 1,
      scaleY: item.scaleY ?? 1,
      draggable: true,
    }

    if (item.type === 'text') {
      const config = {
        ...base,
        text: item.text,
        fill: item.fill,
        fontSize: item.fontSize ?? 48,
        fontFamily: FONT_FAMILY,
        fontStyle: 'italic bold',
        align: 'center',
        width: TEXT_WIDTH,
        offsetX: TEXT_WIDTH / 2,
        visible: editing.value?.id !== item.id,
      }
      return [{ id: item.id, isText: true, component: VText, config }]
    }

    const image = images[item.id]
    if (!image) return []
    const { width, height } = fitInside(image, LOGO_MAX)
    return [{ id: item.id, isText: false, component: VImage, config: { ...base, image, width, height, offsetX: width / 2, offsetY: height / 2 } }]
  }),
)

const selectedItem = computed(() => items.value.find((item) => item.id === selected.value) ?? null)

const updateItem = (id, changes) => {
  items.value = items.value.map((item) => (item.id === id ? { ...item, ...changes } : item))
}

const removeItem = (id) => {
  items.value = items.value.filter((item) => item.id !== id)
  if (selected.value === id) selected.value = null
}

const findNode = (id) => (id ? stage.value?.getNode().findOne(`#${id}`) : null)

// --- Chọn lớp: khung chỉnh + thanh công cụ ---

const toolbarStyle = ref(null)
const TOOLBAR_HALF_WIDTH = 145
const TOOLBAR_HEIGHT = 44

/** Gắn Transformer vào lớp đang chọn và đặt thanh công cụ ngay trên (hoặc dưới nếu sát mép trên). */
const syncSelection = async () => {
  await nextTick()
  const node = editing.value ? null : findNode(selected.value)
  transformer.value?.getNode().nodes(node ? [node] : [])

  if (!node) {
    toolbarStyle.value = null
    return
  }

  const box = node.getClientRect() // toạ độ trên màn hình, đã tính phóng và xoay
  const above = box.y - TOOLBAR_HEIGHT - 4
  const centerX = Math.min(Math.max(box.x + box.width / 2, TOOLBAR_HALF_WIDTH), props.size - TOOLBAR_HALF_WIDTH)
  toolbarStyle.value = {
    left: `${centerX}px`,
    top: `${above >= 0 ? above : Math.min(box.y + box.height + 8, props.size - TOOLBAR_HEIGHT)}px`,
  }
}

watch([selected, layers, () => props.size], syncSelection)

const onStageDown = (event) => {
  if (event.target.getParent()?.className === 'Transformer') return
  const id = event.target.id()
  selected.value = items.value.some((item) => item.id === id) ? id : null
}

/** Ghi lại vị trí sau khi kéo / chỉnh để render lại không nhảy về chỗ cũ. */
const onLayerChanged = (event) => {
  const node = event.target
  isDragging.value = false
  updateItem(node.id(), { x: node.x(), y: node.y(), rotation: node.rotation(), scaleX: node.scaleX(), scaleY: node.scaleY() })
}

// --- Gõ chữ trực tiếp trên áo ---

/** Mở ô gõ đè đúng chỗ, đúng cỡ, đúng góc xoay của chữ trên áo. */
const startEditing = async (id) => {
  const item = items.value.find((i) => i.id === id && i.type === 'text')
  const node = findNode(id)
  if (!item || !node) return

  const box = node.getClientRect()
  editing.value = {
    id,
    value: item.text,
    style: {
      left: `${box.x}px`,
      top: `${box.y}px`,
      width: `${Math.max(box.width, 120)}px`,
      minHeight: `${box.height}px`,
      fontSize: `${(item.fontSize ?? 48) * Math.abs(node.scaleY()) * scale.value}px`,
      lineHeight: 1,
      color: item.fill,
      fontFamily: FONT_FAMILY,
      transform: `rotate(${node.rotation()}deg)`,
      transformOrigin: 'top left',
    },
  }
  selected.value = id
  await nextTick()
  textarea.value?.focus()
  textarea.value?.select()
}

/** Lưu chữ vừa gõ; xoá hết chữ thì bỏ luôn lớp đó. */
const finishEditing = (shouldSave = true) => {
  if (!editing.value) return
  const { id, value } = editing.value
  editing.value = null
  if (!shouldSave) return
  const text = value.trim()
  text ? updateItem(id, { text }) : removeItem(id)
}

const onEditKey = (event) => {
  if (event.key === 'Enter' && !event.shiftKey) {
    event.preventDefault()
    finishEditing()
  } else if (event.key === 'Escape') {
    finishEditing(false)
  }
}

/** Delete / Backspace xoá lớp đang chọn (trừ khi đang gõ trong ô nhập). */
const onKeyDown = (event) => {
  const active = document.activeElement
  const isTyping = ['INPUT', 'TEXTAREA'].includes(active?.tagName) || active?.isContentEditable
  if (!isTyping && selected.value && ['Delete', 'Backspace'].includes(event.key)) {
    event.preventDefault()
    removeItem(selected.value)
  }
}

onMounted(() => window.addEventListener('keydown', onKeyDown))
onBeforeUnmount(() => window.removeEventListener('keydown', onKeyDown))

// --- API cho trang dùng ---

const newId = () => `layer-${Date.now().toString(36)}-${Math.random().toString(36).slice(2, 6)}`

const addItem = (item) => {
  items.value = [...items.value, item]
  selected.value = item.id
}

/** Thêm chữ (tên đội, số áo…) ở giữa ngực rồi mở ô gõ ngay trên áo. */
const addText = async (text, { y = 160, fontSize = 48 } = {}) => {
  const id = newId()
  addItem({ id, type: 'text', text, fill: props.background ? '#121212' : inkOn(props.color), fontSize, x: BOARD / 2, y })
  await nextTick()
  startEditing(id)
}

/** Thêm ảnh (logo, nhà tài trợ…), mặc định ở ngực trái. */
const addImage = (file) => addItem({ id: newId(), type: 'image', src: file, x: BOARD * 0.62, y: BOARD * 0.3 })

/** Xuất áo thành File PNG khoảng 1200px (bỏ khung chỉnh trước khi chụp). */
const exportImage = async (name = 'jersey.png') => {
  finishEditing()
  selected.value = null
  await syncSelection()
  const node = stage.value?.getNode()
  if (!node) return null
  const blob = await node.toBlob({ pixelRatio: 1200 / props.size, mimeType: 'image/png' })
  return blob ? new File([blob], name, { type: 'image/png' }) : null
}

defineExpose({ addText, addImage, exportImage })
</script>

<template>
  <div class="relative border-2 border-ink bg-white" :style="{ width: `${size}px`, height: `${size}px` }">
    <VStage ref="stage" :config="stageConfig" @mousedown="onStageDown" @touchstart="onStageDown">
      <VLayer>
        <VImage v-if="backgroundConfig" :config="backgroundConfig" />
        <VPath v-else :config="jerseyConfig" />

        <component
          :is="layer.component"
          v-for="layer in layers"
          :key="layer.id"
          :config="layer.config"
          @dragstart="isDragging = true"
          @transformstart="isDragging = true"
          @dragend="onLayerChanged"
          @transformend="onLayerChanged"
          @dblclick="layer.isText && startEditing(layer.id)"
          @dbltap="layer.isText && startEditing(layer.id)"
        />

        <VTransformer ref="transformer" :config="TRANSFORMER_CONFIG" />
      </VLayer>
    </VStage>

    <textarea
      v-if="editing"
      ref="textarea"
      v-model="editing.value"
      rows="1"
      maxlength="30"
      aria-label="Sửa chữ trên áo"
      class="absolute z-10 resize-none overflow-hidden border border-dashed border-ink bg-white/70 p-0 text-center font-bold italic outline-none"
      :style="editing.style"
      @keydown="onEditKey"
      @blur="finishEditing()"
    />

    <LayerToolbar
      v-if="selectedItem && toolbarStyle && !editing && !isDragging"
      :layer="selectedItem"
      :style="toolbarStyle"
      @color="updateItem(selectedItem.id, { fill: $event })"
      @edit="startEditing(selectedItem.id)"
      @remove="removeItem(selectedItem.id)"
    />
  </div>
</template>
