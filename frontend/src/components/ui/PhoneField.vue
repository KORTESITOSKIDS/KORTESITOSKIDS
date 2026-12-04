<script setup>
import { PhCaretDown, PhGlobe } from '@phosphor-icons/vue'
import { computed } from 'vue'
import AppButton from '@/components/ui/AppButton.vue'
import ErrorMessage from '@/components/ui/ErrorMessage.vue'
import { flagUrl } from '@/lib/flags'
import { digitsHint, onlyDigits } from '@/lib/phone'

const props = defineProps({
  id: { type: String, required: true },
  label: { type: String, default: 'WhatsApp' },
  name: { type: String, default: 'phone' },
  countries: { type: Array, default: () => [] },
  loading: { type: Boolean, default: false },
  loadError: { type: String, default: '' },
  error: { type: String, default: '' },
})

const emit = defineEmits(['retry'])
const countryId = defineModel('countryId', { type: Number, default: null })
const number = defineModel('number', { type: String, default: '' })

const country = computed(() => props.countries.find((item) => item.id === countryId.value) ?? null)
const flag = computed(() => flagUrl(country.value?.iso_code))
const hint = computed(() => digitsHint(country.value))

function updateNumber(event) {
  const digits = onlyDigits(event.target.value).slice(0, country.value?.max_digits)
  event.target.value = digits
  number.value = digits
}
</script>

<template>
  <div>
    <label :for="id" class="field-label">{{ label }}</label>

    <div v-if="loading" role="status" class="min-h-13 rounded-sm bg-primary-soft motion-safe:animate-pulse">
      <span class="sr-only">Cargando países…</span>
    </div>

    <div v-else-if="loadError" class="space-y-3">
      <ErrorMessage :message="loadError" />
      <AppButton variant="secondary" @click="emit('retry')">Reintentar</AppButton>
    </div>

    <p v-else-if="!countries.length" class="rounded-sm bg-surface p-3 text-sm text-ink-soft">
      Por ahora no hay países disponibles.
    </p>

    <template v-else>
      <div class="flex gap-2">
        <div class="relative shrink-0">
          <select
            :id="`${id}-country`"
            v-model="countryId"
            :name="`${name}_country_id`"
            :aria-label="`País del ${label}`"
            class="peer absolute inset-0 z-10 w-full cursor-pointer opacity-0"
          >
            <option v-for="item in countries" :key="item.id" :value="item.id">
              {{ item.name }} ({{ item.dial_code }})
            </option>
          </select>
          <div
            aria-hidden="true"
            class="field flex min-h-13 items-center gap-2 pe-9 peer-focus:border-primary peer-focus-visible:outline-3 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-ink"
          >
            <img v-if="flag" :src="flag" alt="" class="h-4.5 w-6" />
            <PhGlobe v-else :size="20" class="text-ink-soft" />
            <span class="font-medium">{{ country?.dial_code }}</span>
            <PhCaretDown :size="16" class="absolute end-3 top-1/2 -translate-y-1/2 text-ink-soft" />
          </div>
        </div>

        <input
          :id="id"
          :value="number"
          :name="name"
          :aria-invalid="error ? 'true' : undefined"
          :aria-describedby="error ? `${id}-error` : `${id}-hint`"
          class="field min-h-13 min-w-0 flex-1 focus:border-primary"
          type="tel"
          inputmode="numeric"
          autocomplete="tel-national"
          required
          @input="updateNumber"
        />
      </div>

      <p v-if="!error && hint" :id="`${id}-hint`" class="mt-1 text-sm text-ink-soft">{{ hint }}</p>
    </template>
  </div>
</template>
