<script setup>
// Demo helper: restores the sample data to rehearse the presentation. Not part of the product.
import { ref } from 'vue'
import { resetDemo } from '../../api'

const emit = defineEmits(['reset'])
const confirming = ref(false)

function reset() {
  resetDemo()
  confirming.value = false
  emit('reset')
}
</script>

<template>
  <div class="flex flex-wrap items-center gap-2 text-sm">
    <button v-if="!confirming" type="button" class="min-h-12 px-2 text-ink-soft underline" @click="confirming = true">
      Reiniciar datos de la demo
    </button>
    <template v-else>
      <span class="text-ink-soft">Se borran los cambios de la demo.</span>
      <button type="button" class="min-h-12 rounded-pill bg-error-bg px-4 font-medium text-error" @click="reset">Reiniciar</button>
      <button type="button" class="min-h-12 px-3 text-ink-soft" @click="confirming = false">Cancelar</button>
    </template>
  </div>
</template>
