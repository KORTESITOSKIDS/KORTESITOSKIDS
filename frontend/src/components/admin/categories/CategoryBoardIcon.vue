<script setup>
import { PhTag } from '@phosphor-icons/vue'
import { ref, watch } from 'vue'
import FallbackImage from '@/components/ui/display/FallbackImage.vue'

const props = defineProps({
  image: String,
  wide: Boolean,
})
const failed = ref(false)
watch(() => props.image, () => (failed.value = false))
</script>

<template>
  <FallbackImage
    v-if="image && !failed"
    :sources="[image]"
    class="shrink-0 rounded-sm bg-primary-soft object-cover"
    :class="wide ? 'size-12' : 'size-11'"
    @exhausted="failed = true"
  />
  <span v-else class="grid shrink-0 place-items-center rounded-sm bg-primary-soft text-primary-hover" :class="wide ? 'size-12' : 'size-11'" aria-hidden="true">
    <PhTag :size="22" />
  </span>
</template>
