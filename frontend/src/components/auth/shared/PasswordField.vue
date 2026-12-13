<script setup>
import { PhEye, PhEyeSlash, PhLockSimple } from '@phosphor-icons/vue'
import { ref } from 'vue'

defineProps({
  id: { type: String, required: true },
  autocomplete: { type: String, required: true },
  label: { type: String, default: 'Contraseña' },
  name: { type: String, default: 'password' },
  minlength: { type: Number, default: undefined },
  hint: { type: String, default: '' },
  placeholder: { type: String, default: undefined },
  enterkeyhint: { type: String, default: undefined },
  error: { type: String, default: '' },
})

const password = defineModel({ type: String, default: '' })
const visible = ref(false)
</script>

<template>
  <div>
    <label :for="id" class="field-label">{{ label }}</label>
    <div class="group relative">
      <PhLockSimple
        :size="20"
        aria-hidden="true"
        class="pointer-events-none absolute start-3.5 top-1/2 -translate-y-1/2 text-ink-soft group-focus-within:text-primary-hover"
      />
      <input
        :id="id"
        v-model="password"
        :type="visible ? 'text' : 'password'"
        :autocomplete="autocomplete"
        :aria-invalid="error ? 'true' : undefined"
        :aria-describedby="[error && `${id}-error`, hint && `${id}-hint`].filter(Boolean).join(' ') || undefined"
        :name="name"
        :minlength="minlength"
        :placeholder="placeholder"
        :enterkeyhint="enterkeyhint"
        class="field min-h-13 ps-11 pe-14 placeholder:text-ink-soft"
        :class="error ? 'border-error' : 'focus:border-primary'"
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
    <p v-if="hint" :id="`${id}-hint`" class="mt-1 text-sm text-ink-soft">{{ hint }}</p>
    <span v-if="error" :id="`${id}-error`" class="sr-only">{{ error }}</span>
  </div>
</template>
