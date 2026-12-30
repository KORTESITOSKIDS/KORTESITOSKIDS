<script setup>
import { nextTick, ref, watch } from 'vue'
import TextField from '@/components/ui/forms/TextField.vue'
import { formatCOP, parseCOP } from '@/lib/format'

// Whole pesos: the model is a number, or null while the text is empty or invalid.
const model = defineModel({ type: Number, default: null })
const display = (value) => (value === null ? '' : formatCOP(value))
const text = ref(display(model.value))
let focused = false

watch(text, (value) => (model.value = parseCOP(value)))
watch(model, (value) => {
  if (!focused && value !== parseCOP(text.value)) text.value = display(value)
})

// Changing the text drops the selection: select it again, so typing replaces the old price.
async function edit({ target }) {
  focused = true
  if (model.value === null) return
  text.value = String(model.value)
  await nextTick()
  target.select()
}

function finish() {
  focused = false
  if (model.value !== null) text.value = display(model.value)
}
</script>

<template>
  <TextField v-model="text" inputmode="numeric" autocomplete="off" @focus="edit" @blur="finish" />
</template>
