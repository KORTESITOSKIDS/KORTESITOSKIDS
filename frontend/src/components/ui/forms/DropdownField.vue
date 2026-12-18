<script setup>
import { PhCaretDown } from '@phosphor-icons/vue'
import { computed, onBeforeUnmount, ref, useTemplateRef, watch } from 'vue'

const model = defineModel({ type: [String, Number, Boolean], default: null })
const props = defineProps({
  id: { type: String, required: true },
  label: { type: String, required: true },
  options: { type: Array, required: true },
  placeholder: { type: String, default: 'Selecciona una opción' },
  error: { type: String, default: '' },
  disabled: Boolean,
})

const root = useTemplateRef('root')
const trigger = useTemplateRef('trigger')
const menu = useTemplateRef('menu')
const open = ref(false)
const activeIndex = ref(-1)
const placement = ref('below')
const availableHeight = ref(0)
const selected = computed(() => props.options.find((option) => option.value === model.value))
const enabledIndices = computed(() => props.options.flatMap((option, index) => option.disabled ? [] : [index]))

function close() {
  open.value = false
}

function updatePlacement() {
  const rect = trigger.value.getBoundingClientRect()
  const viewport = window.visualViewport
  let top = viewport?.offsetTop ?? 0
  let bottom = top + (viewport?.height ?? window.innerHeight)

  for (let ancestor = root.value.parentElement; ancestor; ancestor = ancestor.parentElement) {
    if (!/auto|scroll|hidden|clip/.test(getComputedStyle(ancestor).overflowY)) continue
    const bounds = ancestor.getBoundingClientRect()
    top = Math.max(top, bounds.top + ancestor.clientTop)
    bottom = Math.min(bottom, bounds.top + ancestor.clientTop + ancestor.clientHeight)
  }

  const below = bottom - rect.bottom
  const above = rect.top - top
  const preferredHeight = Math.min(props.options.length, 5) * rect.height
  placement.value = below >= preferredHeight || below >= above ? 'below' : 'above'
  availableHeight.value = Math.max(0, placement.value === 'below' ? below : above)
}

function openMenu(fromEnd = false) {
  if (props.disabled || !enabledIndices.value.length) return
  const selectedIndex = props.options.indexOf(selected.value)
  activeIndex.value = enabledIndices.value.includes(selectedIndex)
    ? selectedIndex
    : enabledIndices.value[fromEnd ? enabledIndices.value.length - 1 : 0]
  updatePlacement()
  open.value = true
}

function toggle() {
  if (open.value) close()
  else openMenu()
}

function choose(index) {
  const option = props.options[index]
  if (!option || option.disabled || props.disabled) return
  model.value = option.value
  close()
  trigger.value?.focus()
}

function moveActive(direction) {
  const indices = enabledIndices.value
  const position = indices.indexOf(activeIndex.value) + direction
  activeIndex.value = indices[Math.max(0, Math.min(indices.length - 1, position))]
}

function onKeydown(event) {
  switch (event.key) {
    case 'ArrowDown':
    case 'ArrowUp':
      event.preventDefault()
      if (open.value) moveActive(event.key === 'ArrowDown' ? 1 : -1)
      else openMenu(event.key === 'ArrowUp')
      break
    case 'Home':
    case 'End':
      if (!open.value) return
      event.preventDefault()
      activeIndex.value = event.key === 'Home' ? enabledIndices.value[0] : enabledIndices.value.at(-1)
      break
    case 'Enter':
    case ' ':
      event.preventDefault()
      if (open.value) choose(activeIndex.value)
      else openMenu()
      break
    case 'Escape':
      if (!open.value) return
      event.preventDefault()
      event.stopPropagation()
      close()
      break
    case 'Tab':
      close()
      break
  }
}

function onOutside(event) {
  if (!root.value?.contains(event.target)) close()
}

function onScroll(event) {
  if (!menu.value?.contains(event.target)) updatePlacement()
}

function removeListeners() {
  document.removeEventListener('pointerdown', onOutside, true)
  document.removeEventListener('focusin', onOutside)
  window.removeEventListener('scroll', onScroll, true)
  window.removeEventListener('resize', updatePlacement)
  window.visualViewport?.removeEventListener('resize', updatePlacement)
}

watch(open, (value) => {
  if (!value) {
    removeListeners()
    return
  }
  document.addEventListener('pointerdown', onOutside, true)
  document.addEventListener('focusin', onOutside)
  window.addEventListener('scroll', onScroll, true)
  window.addEventListener('resize', updatePlacement)
  window.visualViewport?.addEventListener('resize', updatePlacement)
})
watch(() => props.disabled, (disabled) => {
  if (disabled) close()
})
watch(enabledIndices, (indices) => {
  if (!open.value) return
  if (!indices.length) close()
  else if (!indices.includes(activeIndex.value)) activeIndex.value = indices[0]
})

watch([open, activeIndex], () => {
  const panel = menu.value
  const option = panel?.children[activeIndex.value]
  if (!open.value || !option) return
  if (option.offsetTop < panel.scrollTop) panel.scrollTop = option.offsetTop
  else if (option.offsetTop + option.offsetHeight > panel.scrollTop + panel.clientHeight) {
    panel.scrollTop = option.offsetTop + option.offsetHeight - panel.clientHeight
  }
}, { flush: 'post' })

onBeforeUnmount(removeListeners)
</script>

<template>
  <div ref="root" class="min-w-0">
    <label :id="id + '-label'" :for="id" class="field-label">{{ label }}</label>
    <div class="relative">
      <button
        :id="id"
        ref="trigger"
        type="button"
        role="combobox"
        aria-haspopup="listbox"
        :aria-expanded="open"
        :aria-controls="open ? id + '-options' : undefined"
        :aria-activedescendant="open && activeIndex >= 0 ? id + '-option-' + activeIndex : undefined"
        :aria-labelledby="id + '-label ' + id + '-value'"
        :aria-invalid="error ? 'true' : undefined"
        :aria-describedby="error ? id + '-error' : undefined"
        :disabled="disabled || !enabledIndices.length"
        class="field flex min-h-13 items-center justify-between gap-2 disabled:cursor-not-allowed disabled:opacity-60"
        :class="error ? 'border-error' : 'focus:border-primary'"
        @click="toggle"
        @keydown="onKeydown"
      >
        <span :id="id + '-value'" class="min-w-0 truncate text-left" :class="{ 'text-ink-soft': !selected }">{{ selected?.label ?? placeholder }}</span>
        <PhCaretDown :size="20" aria-hidden="true" class="shrink-0 motion-safe:transition-transform motion-safe:duration-200 motion-safe:ease-sheet" :class="{ 'rotate-180': open }" />
      </button>

      <Transition
        enter-active-class="motion-safe:transition motion-safe:duration-200 motion-safe:ease-sheet"
        :enter-from-class="placement === 'below' ? 'motion-safe:opacity-0 motion-safe:-translate-y-1 motion-safe:scale-98' : 'motion-safe:opacity-0 motion-safe:translate-y-1 motion-safe:scale-98'"
        leave-active-class="pointer-events-none motion-safe:transition motion-safe:duration-150 motion-safe:ease-sheet"
        :leave-to-class="placement === 'below' ? 'motion-safe:opacity-0 motion-safe:-translate-y-1 motion-safe:scale-98' : 'motion-safe:opacity-0 motion-safe:translate-y-1 motion-safe:scale-98'"
      >
        <ul
          v-if="open"
          :id="id + '-options'"
          ref="menu"
          role="listbox"
          :aria-labelledby="id + '-label'"
          data-lenis-prevent
          class="absolute inset-x-0 z-40 grid gap-1 overflow-y-auto rounded-sm border border-border bg-surface p-1 shadow-sm shadow-ink/10"
          :class="placement === 'below' ? 'top-full mt-1 origin-top' : 'bottom-full mb-1 origin-bottom'"
          :style="{ maxHeight: 'min(calc(var(--spacing) * 64), calc(' + availableHeight + 'px - var(--spacing) * 2))' }"
        >
          <li
            v-for="(option, index) in options"
            :id="id + '-option-' + index"
            :key="option.value"
            role="option"
            :aria-selected="model === option.value"
            :aria-disabled="option.disabled || undefined"
            class="flex min-h-12 items-center rounded-sm px-3 py-1"
            :class="[
              option.disabled ? 'cursor-not-allowed text-ink-soft opacity-60' : 'cursor-pointer',
              index === activeIndex ? 'bg-primary-soft text-primary-hover' : model === option.value ? 'font-medium text-primary-hover' : 'text-ink',
            ]"
            @pointerenter="!option.disabled && (activeIndex = index)"
            @mousedown.prevent
            @click="choose(index)"
          >
            {{ option.label }}
          </li>
        </ul>
      </Transition>
    </div>
    <span v-if="error" :id="id + '-error'" class="sr-only">{{ error }}</span>
  </div>
</template>
