<script setup>
import { PhEye, PhEyeSlash } from '@phosphor-icons/vue'
import { ref } from 'vue'

defineProps({
  id: { type: String, required: true },
  autocomplete: { type: String, required: true },
  label: { type: String, default: 'Contraseña' },
  name: { type: String, default: 'password' },
  minlength: { type: Number, default: undefined },
  descriptionId: { type: String, default: undefined },
  error: { type: String, default: '' },
})

const password = defineModel({ type: String, default: '' })
const visible = ref(false)
</script>

<template>
  <div>
    <label :for="id" class="field-label">{{ label }}</label>
    <div class="relative">
      <input
        :id="id"
        v-model="password"
        :type="visible ? 'text' : 'password'"
        :autocomplete="autocomplete"
        :aria-invalid="error ? 'true' : undefined"
        :aria-describedby="error ? id + '-error' : descriptionId"
        :name="name"
        :minlength="minlength"
        class="field min-h-13 pe-14 focus:border-primary"
        required
      />
      <button
        type="button"
        :aria-label="visible ? 'Ocultar contraseña' : 'Mostrar contraseña'"
        :aria-controls="id"
        class="absolute inset-y-1 end-1 grid min-w-11 place-items-center rounded-sm text-ink-soft hover:text-primary-hover"
        @click="visible = !visible"
      >
        <component :is="visible ? PhEyeSlash : PhEye" class="size-5" aria-hidden="true" />
      </button>
    </div>
  </div>
</template>
