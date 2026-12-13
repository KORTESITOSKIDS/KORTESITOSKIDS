<script setup>
import { PhX } from '@phosphor-icons/vue'
import { computed, nextTick, onBeforeUnmount, ref, useId, watch } from 'vue'
import { lockScroll, unlockScroll } from '@/composables/useLenis'
import { useSheetDrag } from '@/composables/useSheetDrag'

const props = defineProps({
  title: { type: String, required: true },
  dismissible: { type: Boolean, default: true },
  canClose: { type: Boolean, default: true }, // false: closing emits "blocked" (unsaved changes)
  tall: { type: Boolean, default: false }, // fixed 3/4 height on phones
  icon: { type: [Object, Function], default: null }, // centered header with this icon on top (confirmations)
})

const emit = defineEmits(['blocked'])

const open = defineModel('open', { type: Boolean, default: false })
const titleId = useId()
const panel = ref(null)
const keyboardInset = ref(0)
let active = false
let returnFocus = null

const { offset, dragging, handlers, reset } = useSheetDrag(close)

const overlayStyle = computed(() => (dragging.value ? { opacity: 1 - Math.min(offset.value / 500, 0.7) } : undefined))
const wrapperStyle = computed(() => ({
  paddingBottom: `calc(0.5rem + ${keyboardInset.value}px + env(safe-area-inset-bottom))`,
}))

function close() {
  if (!props.dismissible) return
  if (props.canClose) return (open.value = false)

  reset()
  emit('blocked')
}

function onKeydown(event) {
  if (event.key === 'Escape') close()
}

// The on-screen keyboard shrinks the visual viewport: lift the sheet by that much.
function onViewportResize() {
  const viewport = window.visualViewport
  keyboardInset.value = Math.max(0, window.innerHeight - viewport.height - viewport.offsetTop)
}

function setBackgroundInert(value) {
  const app = document.getElementById('app')
  if (app) app.inert = value
}

async function activate() {
  active = true
  returnFocus = document.activeElement
  reset()
  lockScroll()
  setBackgroundInert(true)
  document.addEventListener('keydown', onKeydown)
  window.visualViewport?.addEventListener('resize', onViewportResize)
  await nextTick()
  panel.value?.focus()
}

function deactivate() {
  if (!active) return
  active = false
  unlockScroll()
  setBackgroundInert(false)
  document.removeEventListener('keydown', onKeydown)
  window.visualViewport?.removeEventListener('resize', onViewportResize)
  keyboardInset.value = 0
  returnFocus?.focus?.()
}

watch(open, (value) => (value ? activate() : deactivate()), { immediate: true })
onBeforeUnmount(deactivate)
</script>

<template>
  <Teleport to="body">
    <Transition
      enter-active-class="transition-opacity duration-300 motion-reduce:transition-none"
      enter-from-class="opacity-0"
      leave-active-class="transition-opacity duration-200 motion-reduce:transition-none"
      leave-to-class="opacity-0"
    >
      <div v-if="open" class="fixed inset-0 z-50 bg-ink/40 backdrop-blur-xs" :style="overlayStyle" aria-hidden="true" @click="close" />
    </Transition>

    <Transition
      enter-active-class="transition duration-300 ease-sheet motion-reduce:transition-none"
      enter-from-class="translate-y-full lg:translate-y-0 lg:scale-95 lg:opacity-0"
      leave-active-class="transition duration-200 ease-sheet motion-reduce:transition-none"
      leave-to-class="translate-y-full lg:translate-y-0 lg:scale-95 lg:opacity-0"
    >
      <div
        v-if="open"
        class="pointer-events-none fixed inset-0 z-50 flex items-end px-2 pt-2 lg:items-center lg:justify-center lg:p-6"
        :style="wrapperStyle"
      >
        <section
          ref="panel"
          role="dialog"
          aria-modal="true"
          :aria-labelledby="titleId"
          tabindex="-1"
          class="pointer-events-auto flex max-h-3/4 w-full flex-col rounded-lg bg-surface text-ink outline-none lg:max-w-xl"
          :class="{ 'transition-transform duration-200 ease-sheet': !dragging, 'h-3/4 lg:h-auto': tall }"
          :style="{ transform: `translateY(${offset}px)` }"
        >
          <div
            v-if="dismissible"
            v-bind="handlers"
            class="flex cursor-grab touch-none justify-center py-2.5 lg:hidden"
            aria-hidden="true"
          >
            <span class="h-1.5 w-11 rounded-pill bg-border" />
          </div>
          <div
            class="relative flex gap-3 lg:pt-4"
            :class="[icon ? 'flex-col items-center px-14 text-center' : 'items-center justify-between pr-2 pl-5', { 'pt-4': !dismissible }]"
          >
            <span v-if="icon" class="grid size-16 place-items-center rounded-pill bg-primary-soft text-primary-hover" aria-hidden="true">
              <component :is="icon" :size="32" weight="duotone" />
            </span>
            <h2 :id="titleId" class="text-xl">{{ title }}</h2>
            <button
              v-if="dismissible"
              type="button"
              aria-label="Cerrar"
              class="grid size-11 shrink-0 place-items-center rounded-pill text-ink-soft hover:bg-primary-soft"
              :class="{ 'absolute top-0 right-2 lg:top-3': icon }"
              @click="close"
            >
              <PhX :size="22" aria-hidden="true" />
            </button>
          </div>
          <div class="min-h-0 flex-1 overflow-y-auto overscroll-contain px-5 pt-2 pb-4" data-lenis-prevent>
            <slot />
          </div>
          <div v-if="$slots.footer" class="border-t border-border px-5 pt-3 pb-5">
            <slot name="footer" />
          </div>
        </section>
      </div>
    </Transition>
  </Teleport>
</template>
