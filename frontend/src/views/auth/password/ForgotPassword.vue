<script setup>
import ForgotPasswordForm from '@/components/auth/password/ForgotPasswordForm.vue'
</script>

<template>
  <section class="space-y-8" aria-labelledby="forgot-title">
    <div class="space-y-2">
      <h1 id="forgot-title" class="text-2xl text-ink lg:text-3xl">Recupera tu contraseña</h1>
      <p class="text-ink-soft">Escribe tu correo y te enviamos un enlace para crear una contraseña nueva.</p>
    </div>

    <ForgotPasswordForm />

    <p class="border-t border-border pt-4 text-sm text-ink-soft">
      ¿Ya la recordaste?
      <RouterLink
        :to="{ name: 'login' }"
        class="inline-flex min-h-12 items-center font-bold text-primary-hover hover:underline"
      >
        Inicia sesión
      </RouterLink>
    </p>
  </section>
</template>
