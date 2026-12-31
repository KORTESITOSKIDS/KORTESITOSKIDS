<script setup>
// One picture shown large inside the app's sheet; the footer slot holds its actions.
import { ref, watch } from 'vue'
import BottomSheet from '@/components/ui/overlays/BottomSheet.vue'

const props = defineProps({
  title: { type: String, required: true },
  src: { type: String, required: true },
  alt: { type: String, required: true },
})

const open = defineModel('open', { type: Boolean, default: false })
const failed = ref(false)

watch(() => props.src, () => (failed.value = false))
</script>

<template>
  <BottomSheet v-model:open="open" :title="title">
    <p v-if="failed" class="py-8 text-center text-ink-soft">No pudimos cargar la imagen.</p>
    <img
      v-else
      :src="src"
      :alt="alt"
      referrerpolicy="no-referrer"
      class="mx-auto block max-h-96 max-w-full rounded-md object-contain"
      @error="failed = true"
    />
    <template v-if="$slots.footer" #footer>
      <slot name="footer" />
    </template>
  </BottomSheet>
</template>
