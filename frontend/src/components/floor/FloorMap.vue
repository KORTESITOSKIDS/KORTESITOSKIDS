<script setup>
// Shop floor seen from above, drawn with Konva (canvas).
// View mode: tap a station to choose that worker. Edit mode: drag stations and zones (snap to 10).
import 'konva/lib/shapes/Circle'
import 'konva/lib/shapes/Line'
import 'konva/lib/shapes/Rect'
import 'konva/lib/shapes/Text'
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import {
  Circle as VCircle,
  Group as VGroup,
  Layer as VLayer,
  Line as VLine,
  Rect as VRect,
  Stage as VStage,
  Text as VText,
} from 'vue-konva/core'
import { initial } from '../../lib/text'

const props = defineProps({
  layout: { type: Object, required: true },
  workers: { type: Array, required: true },
  editing: { type: Boolean, default: false },
  selectedId: { type: Number, default: null },
})
const emit = defineEmits(['select', 'move-station', 'move-zone'])

const STATION = { w: 220, h: 130 }
const MIN_SCALE = 0.6 // below this the text is unreadable: the map scrolls sideways instead
const FONT = 'Fredoka'

const wrapper = ref(null)
const width = ref(0)
const ready = ref(false)
const colors = ref({})
let observer = null

const W = computed(() => props.layout.width)
const H = computed(() => props.layout.height)
const scale = computed(() => Math.max(width.value / W.value, MIN_SCALE))
const stage = computed(() => ({ width: W.value * scale.value, height: H.value * scale.value, scaleX: scale.value, scaleY: scale.value }))

const zoneFill = { pink: '#FFE3F0', aqua: '#D7F5F1', lilac: '#EEE4FF' }
const avatarFill = ['#FFD500', '#19D3C5', '#3DA9FC', '#7ED321', '#FF8A1F', '#B28DFF']

const statusStyle = (kind) =>
  ({
    free: { stroke: colors.value.success, pill: colors.value.success, text: '#ffffff' },
    busy: { stroke: colors.value.primary, pill: colors.value.primary, text: '#ffffff' },
    soon: { stroke: colors.value.orange, pill: colors.value.yellow, text: colors.value.ink },
    off: { stroke: colors.value.fieldBorder, pill: '#E6E0EF', text: colors.value.inkSoft },
  })[kind]

const stations = computed(() =>
  props.layout.stations
    .map((s, i) => ({ ...s, i, worker: props.workers.find((w) => w.id === s.workerId) }))
    .filter((s) => s.worker),
)

const grid = computed(() => {
  const lines = []
  for (let x = 40; x < W.value; x += 40) lines.push([x, 0, x, H.value])
  for (let y = 40; y < H.value; y += 40) lines.push([0, y, W.value, y])
  return lines
})

const snap = (value, max) => Math.min(Math.max(Math.round(value / 10) * 10, 0), max)

function onStationDrag(event, station) {
  const node = event.target
  const x = snap(node.x(), W.value - STATION.w)
  const y = snap(node.y(), H.value - STATION.h)
  node.position({ x, y })
  emit('move-station', { workerId: station.workerId, x, y })
}

function onZoneDrag(event, zone) {
  const node = event.target
  const x = snap(node.x(), W.value - zone.w)
  const y = snap(node.y(), H.value - zone.h)
  node.position({ x, y })
  emit('move-zone', { id: zone.id, x, y })
}

function pick(station) {
  if (!props.editing) emit('select', station.workerId)
}

function cursor(event, value) {
  const container = event.target.getStage()?.container()
  if (container) container.style.cursor = value
}

onMounted(async () => {
  // Canvas can't read CSS variables: take the brand colors from the stylesheet once.
  const css = (name) => getComputedStyle(document.documentElement).getPropertyValue(name).trim()
  colors.value = {
    success: css('--color-success'),
    primary: css('--color-primary'),
    orange: css('--color-orange'),
    yellow: css('--color-yellow'),
    ink: css('--color-ink'),
    inkSoft: css('--color-ink-soft'),
    border: css('--color-border'),
    fieldBorder: css('--color-field-border'),
  }
  observer = new ResizeObserver(([entry]) => (width.value = entry.contentRect.width))
  observer.observe(wrapper.value)
  await document.fonts.load(`600 22px ${FONT}`) // canvas text needs the font before drawing
  ready.value = true
})
onBeforeUnmount(() => observer?.disconnect())
</script>

<template>
  <div ref="wrapper" data-lenis-prevent-horizontal class="overflow-x-auto rounded-lg" aria-hidden="true">
    <VStage v-if="ready && width" :config="stage">
      <VLayer>
        <VRect :config="{ width: W, height: H, fill: '#ffffff', stroke: colors.border, strokeWidth: 3, cornerRadius: 24 }" />
        <VLine v-for="(points, i) in grid" :key="`g${i}`" :config="{ points, stroke: '#F8E6EF', strokeWidth: 1, listening: false }" />

        <VGroup
          v-for="zone in layout.zones"
          :key="zone.id"
          :config="{ x: zone.x, y: zone.y, draggable: editing }"
          @dragend="onZoneDrag($event, zone)"
          @mouseenter="cursor($event, editing ? 'move' : 'default')"
          @mouseleave="cursor($event, 'default')"
        >
          <VRect
            :config="{
              width: zone.w,
              height: zone.h,
              fill: zoneFill[zone.tone] ?? '#F3F0F7',
              cornerRadius: 18,
              stroke: editing ? colors.inkSoft : undefined,
              strokeWidth: 2,
              dash: [10, 8],
            }"
          />
          <VText
            :config="{ width: zone.w, height: zone.h, text: zone.label, align: 'center', verticalAlign: 'middle', fontFamily: FONT, fontSize: 22, fontStyle: '500', fill: colors.inkSoft }"
          />
        </VGroup>

        <VGroup
          v-for="st in stations"
          :key="st.workerId"
          :config="{ x: st.x, y: st.y, draggable: editing }"
          @dragend="onStationDrag($event, st)"
          @click="pick(st)"
          @tap="pick(st)"
          @mouseenter="cursor($event, editing ? 'move' : 'pointer')"
          @mouseleave="cursor($event, 'default')"
        >
          <VRect
            :config="{
              width: STATION.w,
              height: STATION.h,
              fill: '#ffffff',
              stroke: statusStyle(st.worker.status.kind).stroke,
              strokeWidth: selectedId === st.workerId ? 8 : 4,
              cornerRadius: 20,
              shadowColor: colors.ink,
              shadowOpacity: 0.08,
              shadowBlur: 10,
              shadowOffsetY: 4,
            }"
          />
          <VCircle :config="{ x: 40, y: 42, radius: 24, fill: avatarFill[st.i % avatarFill.length] }" />
          <VText
            :config="{ x: 16, y: 18, width: 48, height: 48, text: initial(st.worker.name), align: 'center', verticalAlign: 'middle', fontFamily: FONT, fontSize: 26, fontStyle: '700', fill: colors.ink }"
          />
          <VText
            :config="{ x: 76, y: 20, width: 132, text: st.worker.name, fontFamily: FONT, fontSize: 24, fontStyle: '600', fill: colors.ink, wrap: 'none', ellipsis: true }"
          />
          <VText
            :config="{ x: 76, y: 50, width: 132, text: st.worker.status.detail, fontFamily: FONT, fontSize: 15, fill: colors.inkSoft, wrap: 'none', ellipsis: true }"
          />
          <VRect :config="{ x: 14, y: 84, width: 192, height: 32, cornerRadius: 16, fill: statusStyle(st.worker.status.kind).pill }" />
          <VText
            :config="{
              x: 14,
              y: 84,
              width: 192,
              height: 32,
              text: st.worker.status.label,
              align: 'center',
              verticalAlign: 'middle',
              fontFamily: FONT,
              fontSize: 17,
              fontStyle: '600',
              fill: statusStyle(st.worker.status.kind).text,
            }"
          />
        </VGroup>
      </VLayer>
    </VStage>
  </div>
</template>
