<script setup>
import BrandLogo from '@/components/layout/BrandLogo.vue'
import SignInForm from '@/components/auth/SignInForm.vue'
</script>

<template>
  <section class="mx-auto max-w-6xl px-4 py-8 md:px-6 lg:py-12" aria-labelledby="login-title">
    <div class="grid rounded-lg border border-border bg-surface lg:grid-cols-2 lg:p-3">
      <div class="mx-auto w-full max-w-md space-y-8 p-6 md:p-8 lg:my-auto lg:p-12">
        <RouterLink to="/" class="inline-flex">
          <BrandLogo />
        </RouterLink>

        <div class="space-y-2">
          <h1 id="login-title" class="text-3xl text-ink">Inicia sesión</h1>
          <p class="text-ink-soft">Entra a tu cuenta de Kortesitos Kids.</p>
        </div>

        <SignInForm />
      </div>

      <div class="hidden overflow-hidden rounded-md bg-primary-soft lg:block" aria-hidden="true">
        <img src="/categories/first-haircut.svg" alt="" class="h-full w-full object-cover" />
      </div>
    </div>
  </section>
</template>
