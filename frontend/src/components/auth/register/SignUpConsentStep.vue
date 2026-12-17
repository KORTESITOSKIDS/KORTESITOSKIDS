<script setup>
import { storeToRefs } from 'pinia'
import { computed, ref } from 'vue'
import { useCountryStore } from '@/stores/country'
import { useSignUpStore } from '@/stores/signUp'
import { useFormErrors } from '@/composables/useFormErrors'
import { useToast } from '@/composables/useToast'
import { hasErrors } from '@/lib/formErrors'
import AppButton from '@/components/ui/controls/AppButton.vue'
import BottomSheet from '@/components/ui/overlays/BottomSheet.vue'
import PrivacyPolicyContent from '@/components/auth/shared/PrivacyPolicyContent.vue'

const emit = defineEmits(['back', 'created', 'fix', 'login'])
const signUp = useSignUpStore()
const { draft, errors, email } = storeToRefs(signUp)
const { countries } = storeToRefs(useCountryStore())
const { reportErrors } = useFormErrors()
const toast = useToast()
const form = ref(null)
const creating = ref(false)
const policyOpen = ref(false)

const summary = computed(() => {
  const country = countries.value.find((item) => item.id === draft.value.phone_country_id)
  return [
    { label: 'Nombre', value: draft.value.name.trim() },
    { label: 'WhatsApp', value: `${country?.dial_code ?? ''} ${draft.value.phone}`.trim() },
    { label: 'Correo', value: email.value },
  ]
})

async function create() {
  if (creating.value) return

  if (!draft.value.terms) {
    const found = { terms: ['Debes aceptar la autorización para crear tu cuenta.'] }
    signUp.addErrors(found)
    return reportErrors(found, form.value)
  }

  creating.value = true
  try {
    const result = await signUp.submit()
    toast.success(result.message)
    emit('created', result.needsVerification)
  } catch (cause) {
    const login = { label: 'Inicia sesión', onClick: () => emit('login') }
    toast.error(cause.message, cause.status === 409 ? { action: login } : undefined)
    if (hasErrors(cause.fields)) emit('fix', signUp.errorStep)
    else if (signUp.reachedStep < 3) emit('fix', signUp.reachedStep)
  } finally {
    creating.value = false
  }
}
</script>

<template>
  <div class="space-y-6">
    <div class="space-y-2">
      <h1 tabindex="-1" class="text-2xl text-ink outline-none lg:text-3xl">Autorización</h1>
      <p class="text-ink-soft">Último paso: revisa tus datos y acepta la política.</p>
    </div>

    <dl class="divide-y divide-border rounded-md bg-surface px-4">
      <div v-for="item in summary" :key="item.label" class="flex items-baseline justify-between gap-4 py-3">
        <dt class="shrink-0 text-sm text-ink-soft">{{ item.label }}</dt>
        <dd class="min-w-0 text-end font-medium break-all text-ink">{{ item.value }}</dd>
      </div>
    </dl>

    <form ref="form" class="space-y-4" :aria-busy="creating" novalidate @submit.prevent="create">
      <div
        class="flex items-start gap-3 rounded-sm border bg-surface px-3 py-3 text-sm text-ink"
        :class="errors.terms ? 'border-error' : 'border-transparent'"
      >
        <input
          id="register-terms"
          v-model="draft.terms"
          type="checkbox"
          name="terms"
          :aria-invalid="errors.terms ? 'true' : undefined"
          :aria-describedby="errors.terms ? 'register-terms-error' : undefined"
          class="mt-0.5 size-5 shrink-0 cursor-pointer accent-primary"
          @change="signUp.clearErrors('terms')"
        />
        <label for="register-terms" class="cursor-pointer">
          Autorizo el tratamiento de mis datos personales según la
          <button
            type="button"
            class="font-bold text-primary-hover underline"
            @click.prevent="policyOpen = true"
          >política de tratamiento de datos</button>.
        </label>
        <span v-if="errors.terms" id="register-terms-error" class="sr-only">{{ errors.terms[0] }}</span>
      </div>

      <div class="grid grid-cols-[auto_1fr] gap-3 pt-2">
        <AppButton variant="secondary" :disabled="creating" class="disabled:opacity-60" @click="emit('back')">
          Atrás
        </AppButton>
        <AppButton type="submit" :disabled="creating" class="disabled:opacity-60">
          {{ creating ? 'Creando tu cuenta…' : 'Crear cuenta' }}
        </AppButton>
      </div>
    </form>

    <BottomSheet v-model:open="policyOpen" title="Política de tratamiento de datos">
      <PrivacyPolicyContent heading-tag="h3" />
      <template #footer>
        <AppButton block @click="policyOpen = false">Entendido</AppButton>
      </template>
    </BottomSheet>
  </div>
</template>
