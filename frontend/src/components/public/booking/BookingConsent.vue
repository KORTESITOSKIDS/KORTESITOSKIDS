<script setup>
import { ref } from 'vue'
import AppButton from '@/components/ui/controls/AppButton.vue'
import BottomSheet from '@/components/ui/overlays/BottomSheet.vue'
import PrivacyPolicyContent from '@/components/auth/shared/PrivacyPolicyContent.vue'

defineProps({ error: { type: String, default: '' } })
const accepted = defineModel({ type: Boolean, default: false })
const policyOpen = ref(false)
</script>

<template>
  <div
    class="flex items-start gap-3 rounded-sm border bg-surface px-3 py-3 text-sm text-ink"
    :class="error ? 'border-error' : 'border-transparent'"
  >
    <input
      id="booking-terms"
      v-model="accepted"
      type="checkbox"
      name="terms"
      :aria-invalid="error ? 'true' : undefined"
      :aria-describedby="error ? 'booking-terms-error' : undefined"
      class="mt-0.5 size-5 shrink-0 cursor-pointer accent-primary"
    />
    <label for="booking-terms" class="cursor-pointer">
      Autorizo el tratamiento de mis datos personales según la
      <button type="button" class="font-bold text-primary-hover underline" @click.prevent="policyOpen = true">
        política de tratamiento de datos</button>.
    </label>
    <span v-if="error" id="booking-terms-error" class="sr-only">{{ error }}</span>
  </div>

  <BottomSheet v-model:open="policyOpen" title="Política de tratamiento de datos">
    <PrivacyPolicyContent heading-tag="h3" />
    <template #footer>
      <AppButton block @click="policyOpen = false">Entendido</AppButton>
    </template>
  </BottomSheet>
</template>
