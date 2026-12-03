<script setup>
import { ref } from 'vue'
import BrandLogo from '@/components/layout/BrandLogo.vue'
import CustomerSignUpForm from '@/components/auth/CustomerSignUpForm.vue'

const status = ref('')

function showPendingRegistration() {
  status.value = 'El registro aún no está disponible.'
}
</script>

<template>
  <section class="mx-auto max-w-6xl px-4 py-8 md:px-6 lg:py-12" aria-labelledby="register-title">
    <div class="grid rounded-lg border border-border bg-surface lg:grid-cols-2 lg:p-3">
      <div class="mx-auto w-full max-w-lg space-y-6 p-6 md:p-8 lg:p-12">
        <RouterLink :to="{ name: 'home' }" class="inline-flex min-h-12 items-center">
          <BrandLogo />
        </RouterLink>

        <div class="space-y-2">
          <h1 id="register-title" class="text-3xl text-ink">Crea tu cuenta</h1>
          <p class="text-ink-soft">Guarda tus datos para tus próximas citas.</p>
        </div>

        <CustomerSignUpForm @submit="showPendingRegistration" @google="showPendingRegistration" />
        <p v-if="status" role="status" class="rounded-sm bg-bg p-3 text-sm text-ink">{{ status }}</p>

        <p class="border-t border-border pt-4 text-sm text-ink-soft">
          ¿Ya tienes cuenta?
          <RouterLink
            :to="{ name: 'login' }"
            class="inline-flex min-h-12 items-center font-bold text-primary-hover hover:underline"
          >
            Inicia sesión
          </RouterLink>
        </p>
      </div>

      <div class="hidden overflow-hidden rounded-md bg-primary-soft lg:block" aria-hidden="true">
        <img src="/categories/first-haircut.svg" alt="" class="h-full w-full object-cover" />
      </div>
    </div>
  </section>
</template>
