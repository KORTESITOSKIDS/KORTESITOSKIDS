<script setup>
import AppButton from '@/components/ui/controls/AppButton.vue'
import BottomSheet from '@/components/ui/overlays/BottomSheet.vue'

defineProps({
  title: { type: String, required: true },
  message: { type: String, default: '' },
  icon: { type: [Object, Function], default: null },
  confirmLabel: { type: String, required: true },
  busyLabel: { type: String, default: '' }, // replaces confirmLabel while busy
  busy: { type: Boolean, default: false }, // the action is running: the sheet can't be closed
})

const emit = defineEmits(['confirm'])
const open = defineModel('open', { type: Boolean, default: false })
</script>

<template>
  <BottomSheet v-model:open="open" :title="title" :icon="icon" :dismissible="!busy">
    <p v-if="message" class="text-center text-ink-soft">{{ message }}</p>

    <template #footer>
      <div class="flex flex-col gap-2 lg:flex-row-reverse">
        <AppButton block :disabled="busy" class="disabled:opacity-60" @click="emit('confirm')">
          {{ busy && busyLabel ? busyLabel : confirmLabel }}
        </AppButton>
        <AppButton block variant="secondary" :disabled="busy" class="disabled:opacity-60" @click="open = false">
          Cancelar
        </AppButton>
      </div>
    </template>
  </BottomSheet>
</template>
