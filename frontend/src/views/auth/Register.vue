<script setup>
import { useRoute } from 'vue-router'
import CustomerSignUpForm from '@/components/auth/CustomerSignUpForm.vue'

const route = useRoute()
</script>

<template>
  <section class="space-y-6" aria-labelledby="register-title">
    <div class="space-y-2">
      <h1 id="register-title" class="text-2xl text-ink lg:text-3xl">Crea tu cuenta</h1>
      <p class="text-ink-soft">Guarda tus datos y reserva más rápido tus próximas citas.</p>
    </div>

    <CustomerSignUpForm />

    <p class="border-t border-border pt-4 text-sm text-ink-soft">
      ¿Ya tienes cuenta?
      <RouterLink
        :to="{ name: 'login', query: route.query }"
        class="inline-flex min-h-12 items-center font-bold text-primary-hover hover:underline"
      >
        Inicia sesión
      </RouterLink>
    </p>
  </section>
</template>
