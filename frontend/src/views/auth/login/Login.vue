<script setup>
import { useRoute } from 'vue-router'
import SignInForm from '@/components/auth/login/SignInForm.vue'

const route = useRoute()
</script>

<template>
  <section class="space-y-8" aria-labelledby="login-title">
    <div class="space-y-2">
      <h1 id="login-title" class="text-2xl text-ink lg:text-3xl">Inicia sesión</h1>
      <p class="text-ink-soft">Entra a tu cuenta de Kortesitos Kids.</p>
    </div>

    <SignInForm />

    <p class="border-t border-border pt-4 text-sm text-ink-soft">
      ¿No tienes cuenta?
      <RouterLink
        :to="{ name: 'register', query: route.query }"
        class="inline-flex min-h-12 items-center font-bold text-primary-hover hover:underline"
      >
        Regístrate
      </RouterLink>
    </p>
  </section>
</template>
