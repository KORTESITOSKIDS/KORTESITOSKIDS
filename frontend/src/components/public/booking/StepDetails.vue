<script setup>
// Guests book with name, WhatsApp and email (no account). Both are used to send the confirmation.
import { ref } from 'vue'
import { useBookingStore } from '@/stores/booking'
import AppButton from '@/components/ui/controls/AppButton.vue'
import ErrorMessage from '@/components/ui/forms/ErrorMessage.vue'

const booking = useBookingStore()
const name = ref('')
const phone = ref('')
const email = ref('')
const error = ref('')
const sending = ref(false)

const EMAIL = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/

function validate() {
  const digits = phone.value.replace(/\D/g, '')
  if (name.value.trim().length < 2) return 'Escribe tu nombre.'
  if (!/^3\d{9}$/.test(digits)) return 'Escribe un número de WhatsApp de 10 dígitos que empiece por 3.'
  if (!EMAIL.test(email.value.trim())) return 'Escribe un correo válido, por ejemplo maria@gmail.com.'
  return ''
}

async function submit() {
  error.value = validate()
  if (error.value) return
  sending.value = true
  try {
    await booking.confirm({
      clientName: name.value.trim(),
      clientPhone: phone.value.replace(/\D/g, ''),
      clientEmail: email.value.trim().toLowerCase(),
    })
  } catch (e) {
    error.value = e.message
  } finally {
    sending.value = false
  }
}
</script>

<template>
  <form class="max-w-lg space-y-4" novalidate @submit.prevent="submit">
    <div>
      <label for="client-name" class="field-label">Nombre</label>
      <input id="client-name" v-model="name" class="field" autocomplete="name" placeholder="María Gómez" @input="error = ''" />
    </div>
    <div>
      <label for="client-phone" class="field-label">WhatsApp</label>
      <input
        id="client-phone"
        v-model="phone"
        class="field"
        type="tel"
        inputmode="numeric"
        autocomplete="tel"
        placeholder="300 123 4567"
        @input="error = ''"
      />
    </div>
    <div>
      <label for="client-email" class="field-label">Correo electrónico</label>
      <input
        id="client-email"
        v-model="email"
        class="field"
        type="email"
        inputmode="email"
        autocomplete="email"
        placeholder="maria@gmail.com"
        @input="error = ''"
      />
    </div>
    <p class="text-sm text-ink-soft">Te enviaremos la confirmación por WhatsApp y por correo.</p>
    <ErrorMessage :message="error" />
    <AppButton type="submit" block :disabled="sending">
      {{ sending ? 'Confirmando…' : 'Confirmar reserva' }}
    </AppButton>
  </form>
</template>
