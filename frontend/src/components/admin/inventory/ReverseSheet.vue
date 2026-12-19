<script setup>
import { PhArrowCounterClockwise } from '@phosphor-icons/vue'
import { nextTick, ref, watch } from 'vue'
import AppButton from '@/components/ui/controls/AppButton.vue'
import TextField from '@/components/ui/forms/TextField.vue'
import BottomSheet from '@/components/ui/overlays/BottomSheet.vue'
import { useToast } from '@/composables/useToast'
import { formatDateShort } from '@/lib/dateTime'
import { formatUnits, movementType } from '@/lib/inventory'
import { useInventoryStore } from '@/stores/inventory'

const props = defineProps({ movement: { type: Object, default: null } })
const open = defineModel('open', { type: Boolean, default: false })
const store = useInventoryStore()
const toast = useToast()
const reason = ref('')
const error = ref('')
const busy = ref(false)

watch(open, (isOpen) => {
  if (!isOpen) return
  reason.value = ''
  error.value = ''
})

async function fail(message) {
  error.value = message
  toast.error(message)
  await nextTick()
  document.getElementById('reverse-reason')?.focus()
}

async function confirm() {
  if (busy.value || !props.movement) return
  if (!reason.value.trim()) return fail('Escribe por qué anulas el movimiento.')

  busy.value = true
  let failed = null
  try {
    const { message } = await store.reverseMovement(props.movement.product.sku, props.movement.id, reason.value.trim())
    toast.success(message)
    open.value = false
  } catch (cause) {
    failed = cause
  } finally {
    busy.value = false
  }

  if (failed?.fields?.reason) await fail(failed.message)
  else if (failed) toast.error(failed.message)
}
</script>

<template>
  <BottomSheet v-model:open="open" title="Anular movimiento" :icon="PhArrowCounterClockwise" :dismissible="!busy">
    <form v-if="movement" id="reverse-form" class="space-y-4" novalidate @submit.prevent="confirm">
      <p class="text-center text-ink-soft">
        {{ movementType(movement.type).label }} · {{ movement.product.name }} · {{ formatUnits(Math.abs(movement.quantity)) }} · {{ formatDateShort(movement.moved_on) }}.
        Se registrará el movimiento contrario y el reporte dejará de contarlo. El historial lo conserva.
      </p>
      <TextField id="reverse-reason" v-model="reason" label="Motivo de la anulación" placeholder="Ej. Se registró por error" maxlength="200" :disabled="busy" :error="error" required />
    </form>

    <template #footer>
      <div class="flex flex-col gap-2 lg:flex-row-reverse">
        <AppButton block type="submit" form="reverse-form" :disabled="busy" class="disabled:opacity-60">{{ busy ? 'Anulando…' : 'Anular movimiento' }}</AppButton>
        <AppButton block variant="secondary" :disabled="busy" class="disabled:opacity-60" @click="open = false">Cancelar</AppButton>
      </div>
    </template>
  </BottomSheet>
</template>
